<?php
// Admin: communication and error log. Every login, change, refused action and server error is here.
require __DIR__ . '/includes/bootstrap.php';
require_permission('manage_users');

$log = new AuditLogModel();
$level = in_array($_GET['level'] ?? '', AuditLogModel::LEVELS, true) ? $_GET['level'] : '';
$search = trim((string) ($_GET['q'] ?? ''));
$rows = $log->latest($level, $search, 300);
$today = $log->countByLevel();

page_start('Logs', 'logs');
?>
<div class="tiles">
    <div class="tile"><span>Info (last 24 h)</span><strong><?= $today['info'] ?></strong></div>
    <div class="tile"><span>Warnings (last 24 h)</span><strong><?= $today['warning'] ?></strong></div>
    <div class="tile <?= $today['error'] ? 'tile-danger' : '' ?>"><span>Errors (last 24 h)</span><strong><?= $today['error'] ?></strong></div>
</div>

<form method="get" class="filters">
    <select name="level">
        <option value="">All levels</option>
        <?php foreach (AuditLogModel::LEVELS as $option): ?>
            <option value="<?= $option ?>" <?= $level === $option ? 'selected' : '' ?>><?= ucfirst($option) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= h($search) ?>" placeholder="Search action, details or email">
    <button type="submit" class="btn">Filter</button>
    <?php if ($level || $search): ?><a href="logs.php">Clear</a><?php endif; ?>
</form>

<table class="log">
    <thead><tr><th>#</th><th>Time</th><th>Level</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
        <tr class="level-<?= h($row['level']) ?>">
            <td><?= h($row['id']) ?></td>
            <td class="nowrap"><?= h(local_time($row['created_at'])) ?></td>
            <td><?= status_badge($row['level']) ?></td>
            <td><?= h($row['user_email'] ?: '—') ?></td>
            <td><code><?= h($row['action']) ?></code></td>
            <td><?= h($row['details']) ?><br><span class="muted"><?= h($row['method'] . ' ' . $row['path']) ?></span></td>
            <td><?= h($row['ip']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">Nothing logged<?= $level || $search ? ' for this filter' : ' yet' ?>.</td></tr><?php endif; ?>
    </tbody>
</table>
<p class="muted">Showing the newest <?= count($rows) ?> entries. Times are Croatian time.</p>
<?php
page_end();
