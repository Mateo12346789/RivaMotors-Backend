<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $log = new AuditLogModel();

    if ($log->recentFailedLogins(client_ip(), $email, LOGIN_LOCK_MINUTES) >= LOGIN_MAX_FAILURES) {
        log_event('warning', 'login.blocked', 'Too many failed logins for this email', $email);
        $error = 'Too many failed attempts. Try again in ' . LOGIN_LOCK_MINUTES . ' minutes.';
    } elseif ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $user = (new UserModel())->login($email, $password);
        if (!$user) {
            log_event('warning', 'login.failed', 'Wrong email or password', $email);
            $error = 'Wrong email or password.';
        } elseif (!(new UserModel())->hasPermission($user['role'], 'manage_cars')) {
            log_event('warning', 'login.denied', $email . ' (' . $user['role'] . ') tried to open the backoffice');
            $error = 'This account is a customer account and cannot use the backoffice.';
        } else {
            session_regenerate_id(true); // new session id after login (stops session fixation)
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $user['role'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            log_event('info', 'login', 'Logged in as ' . $user['role']);
            redirect('index.php');
        }
    }
}

page_start('Backoffice login');
?>
<div class="login-card">
    <p class="muted">Staff only. Salesmen and admins log in here.</p>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" action="login.php" class="stack">
        <?= csrf_field() ?>
        <label>Email <input type="email" name="email" value="<?= h($email) ?>" required autofocus></label>
        <label>Password <input type="password" name="password" required></label>
        <button type="submit" class="btn btn-primary">Log in</button>
    </form>
</div>
<?php
page_end();
