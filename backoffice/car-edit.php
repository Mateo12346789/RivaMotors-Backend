<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/car_helpers.php';
require_permission('manage_cars');

$carModel = new BackofficeCarModel();
$car = isset($_GET['id']) ? owned_car($_GET['id']) : null; // null = adding a new car
$errors = [];
$form = $car ?: ['is_used' => '1', 'transmission' => 'manual', 'car_category' => 'hatchback', 'engine_type' => 'petrol'];
$activeAdditions = (new AdditionModel())->all(true);
$checked = $car ? $carModel->linkedAdditionIds($car['id']) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---------- save the car details + its additions ----------
    if ($action === 'save') {
        list($values, $errors) = validate_car($_POST);
        $picked = array_map('intval', (array) ($_POST['additions'] ?? []));
        $activeIds = array_map('intval', array_column($activeAdditions, 'id'));
        $picked = array_values(array_intersect($picked, $activeIds));

        if ($errors) {
            $form = $_POST;
            $checked = $picked;
        } else {
            try {
                if ($car) {
                    $carModel->update($car['id'], $values);
                    $id = $car['id'];
                } else {
                    $id = $carModel->create($values, $_SESSION['user_id']);
                }
            } catch (PDOException $e) {
                if (!is_conflict($e)) {
                    throw $e;
                }
                $errors['vin'] = 'Another car already has this VIN.';
                $form = $_POST;
                $checked = $picked;
            }
            if (!$errors) {
                // keep links to inactive additions, they are just hidden from buyers right now
                $inactiveLinks = $car ? array_diff($carModel->linkedAdditionIds($car['id']), $activeIds) : [];
                $carModel->setAdditions($id, array_merge($picked, $inactiveLinks));
                $changes = $car ? changed_fields($car, $values) : '';
                log_event('info', $car ? 'car.update' : 'car.create',
                          ($car ? 'Updated' : 'Created') . ' car #' . $id . ' ' . $values['brand'] . ' ' . $values['model'] . $changes);
                flash('success', $car ? 'Car saved.' : 'Car added. You can add photos below.');
                redirect('car-edit.php?id=' . $id);
            }
        }
    }

    // ---------- images (only for a saved car) ----------
    if ($car && $action === 'add_image_url') {
        $url = trim((string) ($_POST['image_url'] ?? ''));
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url) || strlen($url) > 500) {
            flash('error', 'Use a full image URL starting with http:// or https://');
        } else {
            $carModel->addImage($car['id'], $url, !empty($_POST['is_primary']) || !$carModel->images($car['id']));
            log_event('info', 'car.image.add', 'Car #' . $car['id'] . ': added image URL ' . $url);
            flash('success', 'Image added.');
        }
        redirect('car-edit.php?id=' . $car['id'] . '#images');
    }

    if ($car && $action === 'upload_image') {
        $file = $_FILES['image'] ?? null;
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Choose an image file first (max 5 MB).');
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            flash('error', 'The image must be smaller than 5 MB.');
        } elseif (!isset($types[mime_content_type($file['tmp_name'])])) { // checks the real content, not the file name
            flash('error', 'The image must be a JPG, PNG or WEBP.');
        } else {
            $path = 'public/uploads/' . bin2hex(random_bytes(8)) . '.' . $types[mime_content_type($file['tmp_name'])];
            if (!move_uploaded_file($file['tmp_name'], ROOT . '/' . $path)) {
                throw new RuntimeException('Could not move the uploaded image to ' . $path);
            }
            $carModel->addImage($car['id'], $path, !empty($_POST['is_primary']) || !$carModel->images($car['id']));
            log_event('info', 'car.image.upload', 'Car #' . $car['id'] . ': uploaded ' . $path);
            flash('success', 'Image uploaded.');
        }
        redirect('car-edit.php?id=' . $car['id'] . '#images');
    }

    if ($car && in_array($action, ['delete_image', 'primary_image'], true)) {
        $image = $carModel->findImage((int) ($_POST['image_id'] ?? 0));
        if (!$image || $image['car_id'] != $car['id']) {
            flash('error', 'That image does not belong to this car.');
        } elseif ($action === 'primary_image') {
            $carModel->setPrimaryImage($car['id'], $image['id']);
            log_event('info', 'car.image.primary', 'Car #' . $car['id'] . ': image #' . $image['id'] . ' is now the main photo');
            flash('success', 'Main photo changed.');
        } else {
            $carModel->deleteImage($image['id']);
            $carModel->ensurePrimaryImage($car['id']);
            if (strpos($image['image_url'], 'public/uploads/') === 0) {
                @unlink(ROOT . '/' . $image['image_url']);
            }
            log_event('info', 'car.image.delete', 'Car #' . $car['id'] . ': deleted image ' . $image['image_url']);
            flash('success', 'Image deleted.');
        }
        redirect('car-edit.php?id=' . $car['id'] . '#images');
    }
}

// lists which fields changed, e.g. " (price: 24900.00 → 23900)", so the log shows price changes
function changed_fields($old, $new){
    $changes = [];
    foreach ($new as $field => $value) {
        $before = $old[$field] ?? null;
        $same = is_numeric($before) && is_numeric($value) ? (float) $before == (float) $value : (string) $before === (string) $value;
        if (!$same) {
            $changes[] = $field === 'description' || $field === 'equipment' ? $field : $field . ': ' . $before . ' → ' . $value;
        }
    }
    return $changes ? ' (' . implode('; ', $changes) . ')' : ' (no changes)';
}

function field($name, $label, $form, $errors, $type = 'text', $extra = ''){
    $value = $name === 'equipment' ? null : ($form[$name] ?? '');
    echo '<label class="' . (isset($errors[$name]) ? 'has-error' : '') . '">' . h($label);
    echo '<input type="' . $type . '" name="' . $name . '" value="' . h($value) . '" ' . $extra . '>';
    if (isset($errors[$name])) {
        echo '<small class="error-text">' . h($errors[$name]) . '</small>';
    }
    echo '</label>';
}

function choice($name, $label, $options, $form, $errors){
    echo '<label class="' . (isset($errors[$name]) ? 'has-error' : '') . '">' . h($label) . '<select name="' . $name . '">';
    foreach ($options as $value => $text) {
        $selected = (string) ($form[$name] ?? '') === (string) $value ? ' selected' : '';
        echo '<option value="' . h($value) . '"' . $selected . '>' . h($text) . '</option>';
    }
    echo '</select>';
    if (isset($errors[$name])) {
        echo '<small class="error-text">' . h($errors[$name]) . '</small>';
    }
    echo '</label>';
}

$title = $car ? 'Edit ' . $car['brand'] . ' ' . $car['model'] : 'Add a car';
page_start($title, 'cars');
?>
<p><a href="cars.php">← All cars</a>
<?php if ($car): ?>
    · Status: <?= status_badge($car['status']) ?>
    · Public link: <code>/api/v1/cars/<?= h($car['slug']) ?>.json</code>
<?php endif; ?></p>

<?php if ($errors): ?>
    <div class="alert alert-error">Please fix the fields marked in red. Nothing was saved yet.</div>
<?php endif; ?>

<form method="post" class="card-form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">

    <h2>Basics</h2>
    <div class="grid">
        <?php
        field('brand', 'Brand *', $form, $errors, 'text', 'maxlength="50" required');
        field('model', 'Model *', $form, $errors, 'text', 'maxlength="50" required');
        field('variant', 'Variant (e.g. 1.5 TSI Life)', $form, $errors, 'text', 'maxlength="100"');
        field('production_year', 'Year *', $form, $errors, 'number', 'min="1950" max="' . ((int) date('Y') + 1) . '" required');
        field('price', 'Price in € (VAT included) *', $form, $errors, 'number', 'min="1" step="0.01" required');
        choice('is_used', 'Condition *', ['1' => 'Used', '0' => 'New'], $form, $errors);
        field('mileage', 'Mileage (km) *', $form, $errors, 'number', 'min="0" required');
        field('previous_owners', 'Previous owners', $form, $errors, 'number', 'min="0"');
        field('colour', 'Colour', $form, $errors, 'text', 'maxlength="100"');
        ?>
    </div>

    <h2>Technical</h2>
    <div class="grid">
        <?php
        choice('car_category', 'Body type *', CAR_CATEGORIES, $form, $errors);
        choice('engine_type', 'Fuel *', ENGINE_TYPES, $form, $errors);
        choice('transmission', 'Gearbox *', TRANSMISSIONS, $form, $errors);
        field('engine', 'Engine (e.g. 2.0 TDI)', $form, $errors, 'text', 'maxlength="100"');
        field('horsepower', 'Horsepower', $form, $errors, 'number', 'min="0"');
        field('number_of_gears', 'Number of gears', $form, $errors, 'number', 'min="0"');
        field('drivetrain', 'Drivetrain', $form, $errors, 'text', 'maxlength="100"');
        field('consumption', 'Consumption (e.g. 5.6 l/100 km)', $form, $errors, 'text', 'maxlength="100"');
        field('vin', 'VIN (17 characters)', $form, $errors, 'text', 'maxlength="17"');
        ?>
    </div>

    <h2>For the website</h2>
    <label class="<?= isset($errors['description']) ? 'has-error' : '' ?>">Description *
        <textarea name="description" rows="5" required><?= h($form['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])): ?><small class="error-text"><?= h($errors['description']) ?></small><?php endif; ?>
    </label>
    <label>Equipment (one item per line)
        <textarea name="equipment" rows="5"><?= h(isset($form['equipment']) && $form['equipment'] !== '' && $form['equipment'][0] === '[' ? equipment_lines($form['equipment']) : ($form['equipment'] ?? '')) ?></textarea>
    </label>
    <?php field('cutout_url', 'Cut-out image URL (car without background, optional)', $form, $errors, 'url', 'maxlength="500"'); ?>

    <h2>Additions buyers can pick for this car</h2>
    <?php if (!$activeAdditions): ?>
        <p class="muted">There are no active additions. An admin can add them under Additions.</p>
    <?php else: ?>
    <div class="checks">
        <?php foreach ($activeAdditions as $addition): ?>
            <label class="check">
                <input type="checkbox" name="additions[]" value="<?= h($addition['id']) ?>" <?= in_array((int) $addition['id'], $checked, true) ? 'checked' : '' ?>>
                <?= h($addition['name']) ?> <span class="muted">(<?= money($addition['price']) ?>)</span>
            </label>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="actions">
        <button type="submit" class="btn btn-primary"><?= $car ? 'Save changes' : 'Add car' ?></button>
        <a class="btn" href="cars.php">Cancel</a>
    </div>
</form>

<?php if ($car): $images = $carModel->images($car['id']); ?>
<h2 id="images">Photos</h2>
<?php if (!$images): ?>
    <p class="muted">No photos yet. The first photo you add becomes the main photo.</p>
<?php else: ?>
<div class="gallery">
    <?php foreach ($images as $image): ?>
        <figure class="<?= $image['is_primary'] ? 'primary' : '' ?>">
            <img src="<?= h(image_src($image['image_url'])) ?>" alt="" onerror="this.style.visibility='hidden'">
            <figcaption>
                <?php if ($image['is_primary']): ?>
                    <span class="badge badge-available">main photo</span>
                <?php else: ?>
                    <form method="post"><?= csrf_field() ?>
                        <input type="hidden" name="action" value="primary_image">
                        <input type="hidden" name="image_id" value="<?= h($image['id']) ?>">
                        <button class="btn btn-small" type="submit">Make main</button>
                    </form>
                <?php endif; ?>
                <form method="post" data-confirm="Delete this photo?"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_image">
                    <input type="hidden" name="image_id" value="<?= h($image['id']) ?>">
                    <button class="btn btn-small btn-danger" type="submit">Delete</button>
                </form>
            </figcaption>
        </figure>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="grid two">
    <form method="post" class="card-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_image_url">
        <h3>Add a photo by URL</h3>
        <label>Image URL <input type="url" name="image_url" placeholder="https://..." required></label>
        <label class="check"><input type="checkbox" name="is_primary" value="1"> Make it the main photo</label>
        <button type="submit" class="btn">Add photo</button>
    </form>
    <form method="post" enctype="multipart/form-data" class="card-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload_image">
        <h3>Upload a photo</h3>
        <label>JPG, PNG or WEBP, max 5 MB <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
        <label class="check"><input type="checkbox" name="is_primary" value="1"> Make it the main photo</label>
        <button type="submit" class="btn">Upload</button>
    </form>
</div>
<?php endif; ?>
<?php
page_end();
