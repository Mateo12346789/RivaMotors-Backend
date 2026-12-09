<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/car_helpers.php';
require_permission('manage_cars');

$carModel = new CarModel();

// ---------- delete ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $car = owned_car($_POST['id'] ?? 0);
    $images = $carModel->images($car['id']);
    try {
        $carModel->delete($car['id']);
    } catch (PDOException $e) {
        if (!is_conflict($e)) {
            throw $e;
        }
        log_event('warning', 'car.delete.refused', 'Car #' . $car['id'] . ' has sales, it was not deleted');
        flash('error', 'This car has sales, so it cannot be deleted. The sales history has to stay complete.');
        redirect('cars.php');
    }
    foreach ($images as $image) { // remove uploaded files from disk, URLs are just forgotten
        if (strpos($image['image_url'], 'public/uploads/') === 0) {
            @unlink(ROOT . '/' . $image['image_url']);
        }
    }
    log_event('info', 'car.delete', 'Deleted car #' . $car['id'] . ' ' . $car['brand'] . ' ' . $car['model']);
    flash('success', 'Car deleted.');
    redirect('cars.php');
}

// ---------- list ----------
$status = in_array($_GET['status'] ?? '', ['available', 'reserved', 'sold'], true) ? $_GET['status'] : '';
$brand = trim((string) ($_GET['brand'] ?? ''));
$filters = ['status' => $status, 'brand' => $brand];
if (!is_admin()) {
    $filters['salesman_id'] = $_SESSION['user_id'];
}
$cars = $carModel->all($filters);
$brands = array_unique(array_column($carModel->all(is_admin() ? [] : ['salesman_id' => $_SESSION['user_id']]), 'brand'));
sort($brands);

page_start('Cars', 'cars');
?>
<div class="toolbar">
    <form method="get" class="filters">
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['available', 'reserved', 'sold'] as $option): ?>
                <option value="<?= $option ?>" <?= $status === $option ? 'selected' : '' ?>><?= ucfirst($option) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="brand">
            <option value="">All brands</option>
            <?php foreach ($brands as $option): ?>
                <option value="<?= h($option) ?>" <?= $brand === $option ? 'selected' : '' ?>><?= h($option) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filter</button>
        <?php if ($status || $brand): ?><a href="cars.php">Clear</a><?php endif; ?>
    </form>
    <a class="btn btn-primary" href="car-edit.php">+ Add a car</a>
</div>

<?php if (!$cars): ?>
    <p class="muted">No cars found.</p>
<?php else: ?>
<table>
    <thead><tr><th></th><th>Car</th><th>Year</th><th>Mileage</th><th>Fuel</th><th>Price</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($cars as $car): ?>
        <tr>
            <td class="thumb">
                <?php if ($car['primary_image']): ?>
                    <img src="<?= h(image_src($car['primary_image'])) ?>" alt="" onerror="this.style.visibility='hidden'">
                <?php endif; ?>
            </td>
            <td><strong><?= h($car['brand'] . ' ' . $car['model']) ?></strong><br><span class="muted"><?= h($car['variant']) ?></span></td>
            <td><?= h($car['production_year']) ?></td>
            <td><?= number_format($car['mileage'], 0, ',', '.') ?> km</td>
            <td><?= h(ENGINE_TYPES[$car['engine_type']] ?? $car['engine_type']) ?></td>
            <td><?= money($car['price']) ?></td>
            <td><?= status_badge($car['status']) ?></td>
            <td class="row-actions">
                <a class="btn btn-small" href="car-edit.php?id=<?= h($car['id']) ?>">Edit</a>
                <form method="post" data-confirm="Delete <?= h($car['brand'] . ' ' . $car['model']) ?>? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= h($car['id']) ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="muted"><?= count($cars) ?> car(s)</p>
<?php endif; ?>
<?php
page_end();
