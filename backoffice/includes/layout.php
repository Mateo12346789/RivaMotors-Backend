<?php
// Shared page frame: <head>, the left menu and the flash messages.
// page_start('Cars', 'cars') ... page content ... page_end()

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

function page_start($title, $active = ''){
    $user = current_user();
    // menu item => [label, permission needed]
    $menu = [
        'dashboard' => ['index.php', 'Dashboard', 'manage_cars'],
        'cars'      => ['cars.php', 'Cars', 'manage_cars'],
        'sales'     => ['sales.php', 'Sales', 'manage_cars'],
        'additions' => ['additions.php', 'Additions', 'manage_additions'],
        'users'     => ['users.php', 'Users', 'manage_users'],
        'logs'      => ['logs.php', 'Logs', 'manage_users'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> · Riva Motors Backoffice</title>
    <link rel="stylesheet" href="assets/backoffice.css">
</head>
<body>
<div class="layout<?= $user ? '' : ' layout-guest' ?>">
    <?php if ($user): ?>
    <aside class="sidebar">
        <div class="brand">Riva Motors<span>Backoffice</span></div>
        <nav>
            <?php foreach ($menu as $key => $item): ?>
                <?php if (can($item[2])): ?>
                    <a href="<?= h($item[0]) ?>" class="<?= $key === $active ? 'active' : '' ?>"><?= h($item[1]) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
            <a href="api-docs.php" target="_blank" rel="noopener">API docs ↗</a>
        </nav>
        <div class="who">
            <strong><?= h($user['first_name']) ?></strong>
            <span class="badge badge-role"><?= h($user['role']) ?></span>
            <form method="post" action="logout.php">
                <?= csrf_field() ?>
                <button type="submit" class="link">Log out</button>
            </form>
        </div>
    </aside>
    <?php endif; ?>
    <main class="content">
        <h1><?= h($title) ?></h1>
        <?php foreach (take_flashes() as $flash): ?>
            <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
        <?php endforeach; ?>
    <?php
}

function page_end(){
    ?>
    </main>
</div>
<script>
// every form with data-confirm asks before it is sent (used for delete buttons)
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!confirm(form.getAttribute('data-confirm'))) {
            event.preventDefault();
        }
    });
});
</script>
</body>
</html>
    <?php
}

function status_badge($status){
    return '<span class="badge badge-' . h($status) . '">' . h($status) . '</span>';
}
