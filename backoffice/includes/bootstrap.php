<?php
// Loaded at the top of every backoffice page. It:
//  - loads the existing models from app/model (the team's code is used as-is, nothing in it is changed)
//  - starts a hardened session (separate from the old login, so they never clash)
//  - checks the CSRF token on every POST
//  - logs every error to the AuditLog table and shows a friendly error page
//  - gives small helper functions to the pages (h(), require_permission(), log_event() ...)

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { // nobody may open this file directly
    http_response_code(404);
    exit;
}

define('ROOT', dirname(__DIR__, 2)); // project root, the folder that has index.php

require_once ROOT . '/app/model/Model.php';
require_once ROOT . '/app/model/UserModel.php';
require_once ROOT . '/app/model/CarModel.php';
require_once ROOT . '/app/model/AdditionModel.php';
require_once ROOT . '/app/model/SaleModel.php';
require_once ROOT . '/app/model/BackofficeCarModel.php';
require_once ROOT . '/app/model/AuditLogModel.php';
require_once ROOT . '/app/model/StatsModel.php';
require_once __DIR__ . '/layout.php';

date_default_timezone_set('UTC'); // the database stores UTC, the pages show local time (see local_time())

const SESSION_IDLE_MINUTES = 30;
const LOGIN_MAX_FAILURES = 5;      // failed logins for one email from one IP ...
const LOGIN_LOCK_MINUTES = 15;     // ... within this many minutes lock that email on that IP

// ---------- session ----------
session_name('RIVA_BACKOFFICE');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,      // JavaScript can't read the cookie
    'samesite' => 'Lax',     // other sites can't send our cookie with their forms
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

if (isset($_SESSION['user_id'], $_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > SESSION_IDLE_MINUTES * 60) {
    log_event('info', 'logout.timeout', 'Session expired after ' . SESSION_IDLE_MINUTES . ' minutes without activity');
    $_SESSION = [];
    session_regenerate_id(true);
    flash('info', 'You were logged out after ' . SESSION_IDLE_MINUTES . ' minutes without activity.');
}
$_SESSION['last_seen'] = time();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// ---------- errors ----------
set_exception_handler(function ($e) {
    $reference = null;
    try {
        $reference = log_event('error', 'server.error', get_class($e) . ': ' . $e->getMessage() . ' in ' .
                               basename($e->getFile()) . ':' . $e->getLine());
    } catch (Throwable $ignored) {
        error_log($e); // the database itself is down, fall back to the PHP error log
    }
    http_response_code(500);
    page_start('Something went wrong');
    echo '<div class="alert alert-error">Something went wrong on the server. Nothing was changed.';
    if ($reference) {
        echo ' Error reference: <strong>#' . h($reference) . '</strong> (an admin can find it under Logs).';
    }
    echo '</div><p><a class="btn" href="index.php">Back to the dashboard</a></p>';
    page_end();
    exit;
});

// ---------- CSRF: every form that changes data must send the token ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        log_event('warning', 'security.csrf', 'POST without a valid CSRF token');
        http_response_code(400);
        page_start('Form expired');
        echo '<div class="alert alert-error">This form expired or did not come from the backoffice. Please go back, reload the page and try again.</div>';
        page_end();
        exit;
    }
}

// ---------- helpers used by the pages ----------

// escape text before printing it into HTML (stops XSS)
function h($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_field(){
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function redirect($url){
    header('Location: ' . $url);
    exit;
}

function flash($type, $message){
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(){
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function client_ip(){
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// writes one line to the AuditLog table and returns its id
// $email: who the event is about when nobody is logged in yet (failed logins)
function log_event($level, $action, $details = null, $email = null){
    return (new AuditLogModel())->add($level, $action, $details, $_SESSION['user_id'] ?? null, $email ?? $_SESSION['email'] ?? null,
                                      client_ip(), $_SERVER['REQUEST_METHOD'] ?? null, $_SERVER['REQUEST_URI'] ?? null);
}

function current_user(){
    return isset($_SESSION['user_id']) ? $_SESSION : null;
}

function can($permission){
    return isset($_SESSION['role']) && (new UserModel())->hasPermission($_SESSION['role'], $permission);
}

// admins see everything, salesmen only their own cars and sales
function is_admin(){
    return can('manage_all_cars');
}

function require_permission($permission){
    if (!isset($_SESSION['user_id'])) {
        redirect('login.php');
    }
    if (!can($permission)) {
        log_event('warning', 'access.denied', 'Needed permission: ' . $permission);
        http_response_code(403);
        page_start('Not allowed');
        echo '<div class="alert alert-error">Your account (' . h($_SESSION['role']) . ') is not allowed to open this page.</div>';
        echo '<p><a class="btn" href="index.php">Back to the dashboard</a></p>';
        page_end();
        exit;
    }
}

function money($amount){
    return '€' . number_format((float) $amount, 2, ',', '.');
}

function local_time($utc){
    if (!$utc) {
        return '';
    }
    $date = new DateTime($utc, new DateTimeZone('UTC'));
    $date->setTimezone(new DateTimeZone('Europe/Zagreb'));
    return $date->format('d.m.Y H:i');
}

// image paths can be full URLs or files uploaded to public/uploads
function image_src($path){
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return '../' . ltrim($path, '/');
}

// true when a database error is "row is still used by another table" or "duplicate value"
function is_conflict(Throwable $e){
    return $e instanceof PDOException && $e->getCode() == '23000';
}
