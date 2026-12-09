<?php
require __DIR__ . '/includes/bootstrap.php'; // a POST here already passed the CSRF check

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { // logging out changes state, so only POST (from the menu button)
    redirect('index.php');
}
if (current_user()) {
    log_event('info', 'logout', 'Logged out');
}
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You are logged out.');
redirect('login.php');
