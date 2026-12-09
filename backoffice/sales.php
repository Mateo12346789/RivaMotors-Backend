<?php
// sales.php            = list of sales (admin: all, salesman: sales of their own cars)
// sales.php?id=7       = one sale, with buttons to complete or cancel it
require __DIR__ . '/includes/bootstrap.php';
require_permission('manage_cars');

$saleModel = new SaleModel();

// the sale, if this user may see it. Same rule as SaleController::allowedSale().
function allowed_sale($id){
    $sale = (new SaleModel())->find((int) $id);
    if (!$sale) {
        flash('error', 'That sale does not exist.');
        redirect('sales.php');
    }
    if ($sale['salesman_id'] != $_SESSION['user_id'] && !is_admin()) {
        log_event('warning', 'access.denied', 'Tried to open sale #' . $sale['id'] . ' of another salesman');
        flash('error', 'You can only open sales of your own cars.');
        redirect('sales.php');
    }
    return $sale;
}

// ---------- complete / cancel ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sale = allowed_sale($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($sale['status'] !== 'pending') {
        flash('error', 'Only pending sales can be changed. This one is ' . $sale['status'] . '.');
    } elseif ($action === 'complete') {
        $saleModel->complete($sale); // sale = completed + paid, car = sold
        log_event('info', 'sale.complete', 'Sale #' . $sale['id'] . ' completed, car #' . $sale['car_id'] . ' is now sold');
        flash('success', 'Sale #' . $sale['id'] . ' completed. The car is marked as sold.');
    } elseif ($action === 'cancel') {
        $saleModel->cancel($sale); // sale = cancelled, car = available again
        log_event('info', 'sale.cancel', 'Sale #' . $sale['id'] . ' cancelled, car #' . $sale['car_id'] . ' is available again');
        flash('success', 'Sale #' . $sale['id'] . ' cancelled. The car is for sale again.');
    }
    redirect('sales.php?id=' . $sale['id']);
}

// ---------- one sale ----------
if (isset($_GET['id'])) {
    $sale = allowed_sale($_GET['id']);
    $additions = $saleModel->additions($sale['id']);
    page_start('Sale #' . $sale['id'], 'sales');
    ?>
    <p><a href="sales.php">← All sales</a></p>
    <div class="grid two">
        <div class="card-form">
            <h2>Order</h2>
            <dl>
                <dt>Status</dt><dd><?= status_badge($sale['status']) ?></dd>
                <dt>Payment</dt><dd><?= status_badge($sale['payment_status']) ?> <?= h($sale['payment_reference']) ?></dd>
                <dt>Requested</dt><dd><?= h(local_time($sale['requested_at'])) ?></dd>
                <dt>Completed</dt><dd><?= h(local_time($sale['completed_at'])) ?: '—' ?></dd>
                <dt>Car</dt><dd><a href="car-edit.php?id=<?= h($sale['car_id']) ?>"><?= h($sale['brand'] . ' ' . $sale['model']) ?></a></dd>
            </dl>
        </div>
        <div class="card-form">
            <h2>Buyer</h2>
            <dl>
                <dt>Name</dt><dd><?= h($sale['buyer_first_name'] . ' ' . $sale['buyer_last_name']) ?></dd>
                <dt>Email</dt><dd><a href="mailto:<?= h($sale['buyer_email']) ?>"><?= h($sale['buyer_email']) ?></a></dd>
            </dl>
        </div>
    </div>

    <h2>Price</h2>
    <table>
        <tbody>
            <tr><td>Car</td><td class="num"><?= money($sale['base_car_price']) ?></td></tr>
            <?php foreach ($additions as $addition): ?>
                <tr><td>+ <?= h($addition['name']) ?></td><td class="num"><?= money($addition['price_at_purchase']) ?></td></tr>
            <?php endforeach; ?>
            <tr class="total"><td>Total (VAT included)</td><td class="num"><?= money($sale['total_price']) ?></td></tr>
        </tbody>
    </table>

    <?php if ($sale['status'] === 'pending'): ?>
    <div class="actions">
        <form method="post" data-confirm="Complete sale #<?= h($sale['id']) ?>? The car will be marked as sold.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= h($sale['id']) ?>">
            <input type="hidden" name="action" value="complete">
            <button type="submit" class="btn btn-primary">Complete sale</button>
        </form>
        <form method="post" data-confirm="Cancel sale #<?= h($sale['id']) ?>? The car goes back on sale.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= h($sale['id']) ?>">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="btn btn-danger">Cancel sale</button>
        </form>
    </div>
    <?php endif; ?>
    <?php
    page_end();
    exit;
}

// ---------- list ----------
$status = in_array($_GET['status'] ?? '', ['pending', 'completed', 'cancelled'], true) ? $_GET['status'] : '';
$sales = is_admin() ? $saleModel->all() : $saleModel->all('salesman_id', $_SESSION['user_id']);
if ($status) {
    $sales = array_values(array_filter($sales, function ($sale) use ($status) { return $sale['status'] === $status; }));
}
$total = array_sum(array_column(array_filter($sales, function ($sale) { return $sale['status'] === 'completed'; }), 'total_price'));

page_start('Sales', 'sales');
?>
<div class="toolbar">
    <div class="tabs">
        <?php foreach (['' => 'All', 'pending' => 'Pending', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label): ?>
            <a href="sales.php<?= $value ? '?status=' . $value : '' ?>" class="<?= $status === $value ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <a class="btn" href="export-sales.php<?= $status ? '?status=' . $status : '' ?>">Download CSV</a>
</div>

<?php if (!$sales): ?>
    <p class="muted">No sales<?= $status ? ' with status ' . h($status) : '' ?> yet.</p>
<?php else: ?>
<table>
    <thead><tr><th>#</th><th>Date</th><th>Car</th><th>Buyer</th><th class="num">Total</th><th>Status</th><th>Payment</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($sales as $sale): ?>
        <tr>
            <td><?= h($sale['id']) ?></td>
            <td><?= h(local_time($sale['requested_at'])) ?></td>
            <td><?= h($sale['brand'] . ' ' . $sale['model']) ?></td>
            <td><?= h($sale['buyer_first_name'] . ' ' . $sale['buyer_last_name']) ?><br><span class="muted"><?= h($sale['buyer_email']) ?></span></td>
            <td class="num"><?= money($sale['total_price']) ?></td>
            <td><?= status_badge($sale['status']) ?></td>
            <td><?= status_badge($sale['payment_status']) ?></td>
            <td><a class="btn btn-small" href="sales.php?id=<?= h($sale['id']) ?>">Open</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="muted"><?= count($sales) ?> sale(s) · completed revenue in this list: <?= money($total) ?></p>
<?php endif; ?>
<?php
page_end();
