<?php
require __DIR__ . '/includes/bootstrap.php';
require_permission('manage_cars');

$mine = is_admin() ? null : $_SESSION['user_id']; // salesmen only see their own numbers
$stats = new StatsModel();
$cars = $stats->carsByStatus($mine);
$sales = $stats->salesSummary($mine);
$saleModel = new SaleModel();
$recent = array_slice($mine ? $saleModel->all('salesman_id', $mine) : $saleModel->all(), 0, 5);

page_start('Dashboard', 'dashboard');
?>
<p class="muted">Hello <?= h($_SESSION['first_name']) ?>. <?= $mine ? 'These numbers are for your own cars.' : 'These numbers are for the whole dealership.' ?></p>

<div class="tiles">
    <div class="tile"><span>Cars for sale</span><strong><?= $cars['available'] ?></strong></div>
    <div class="tile"><span>Reserved cars</span><strong><?= $cars['reserved'] ?></strong></div>
    <div class="tile"><span>Sold cars</span><strong><?= $cars['sold'] ?></strong></div>
    <div class="tile tile-accent"><span>Sales waiting for you</span><strong><?= $sales['pending']['total'] ?></strong></div>
    <div class="tile"><span>Revenue (completed sales)</span><strong><?= money($sales['completed']['revenue']) ?></strong></div>
</div>

<div class="actions">
    <a class="btn btn-primary" href="car-edit.php">+ Add a car</a>
    <a class="btn" href="sales.php?status=pending">Handle pending sales</a>
</div>

<h2>Latest sales</h2>
<?php if (!$recent): ?>
    <p class="muted">No sales yet.</p>
<?php else: ?>
<table>
    <thead><tr><th>#</th><th>Date</th><th>Car</th><th>Buyer</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($recent as $sale): ?>
        <tr>
            <td><?= h($sale['id']) ?></td>
            <td><?= h(local_time($sale['requested_at'])) ?></td>
            <td><?= h($sale['brand'] . ' ' . $sale['model']) ?></td>
            <td><?= h($sale['buyer_first_name'] . ' ' . $sale['buyer_last_name']) ?></td>
            <td><?= money($sale['total_price']) ?></td>
            <td><?= status_badge($sale['status']) ?></td>
            <td><a href="sales.php?id=<?= h($sale['id']) ?>">Open</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php if (!$mine): $top = $stats->topSalesmen(); ?>
<h2>Top salesmen</h2>
<?php if (!$top): ?>
    <p class="muted">No completed sales yet.</p>
<?php else: ?>
<table>
    <thead><tr><th>Salesman</th><th>Completed sales</th><th>Revenue</th></tr></thead>
    <tbody>
    <?php foreach ($top as $row): ?>
        <tr><td><?= h($row['first_name'] . ' ' . $row['last_name']) ?></td><td><?= h($row['sales']) ?></td><td><?= money($row['revenue']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; endif; ?>
<?php
page_end();
