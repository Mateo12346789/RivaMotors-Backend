<?php
// Admin: the catalogue of extras (GPS, radio ...) buyers can add to a car.
// Additions are never deleted, only hidden (inactive), because old sales still point to them.
require __DIR__ . '/includes/bootstrap.php';
require_permission('manage_additions');

$additionModel = new AdditionModel();
$errors = [];
$editing = isset($_GET['edit']) ? $additionModel->find((int) $_GET['edit']) : null;
$form = $editing ?: ['name' => '', 'description' => '', 'price' => '', 'is_active' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $existing = $id ? $additionModel->find($id) : null;
    if ($id && !$existing) {
        flash('error', 'That addition does not exist.');
        redirect('additions.php');
    }

    if (($_POST['action'] ?? '') === 'toggle' && $existing) {
        $existing['is_active'] = $existing['is_active'] ? 0 : 1;
        $additionModel->update($id, ['name' => $existing['name'], 'description' => $existing['description'],
                                     'price' => $existing['price'], 'is_active' => $existing['is_active']]);
        log_event('info', 'addition.' . ($existing['is_active'] ? 'activate' : 'deactivate'), 'Addition #' . $id . ' ' . $existing['name']);
        flash('success', $existing['name'] . ($existing['is_active'] ? ' is visible to buyers again.' : ' is now hidden from buyers.'));
        redirect('additions.php');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $price = str_replace(',', '.', trim((string) ($_POST['price'] ?? '')));
    if ($name === '' || mb_strlen($name) > 100) {
        $errors['name'] = 'Name is required, at most 100 characters.';
    }
    if (!is_numeric($price) || $price < 0 || $price > 99999999) {
        $errors['price'] = 'Price must be a number, 0 or higher.';
    }
    $values = ['name' => $name, 'description' => $description === '' ? null : $description,
               'price' => $price, 'is_active' => empty($_POST['is_active']) ? 0 : 1];
    if ($errors) {
        $form = $values;
        $editing = $existing;
    } elseif ($existing) {
        $additionModel->update($id, $values);
        log_event('info', 'addition.update', 'Addition #' . $id . ' ' . $name . ' (price: ' . $existing['price'] . ' → ' . $price . ')');
        flash('success', 'Addition saved.');
        redirect('additions.php');
    } else {
        $newId = $additionModel->create($values);
        log_event('info', 'addition.create', 'Addition #' . $newId . ' ' . $name . ' for ' . $price);
        flash('success', 'Addition added. Tick it on a car (Cars → Edit) so buyers can pick it.');
        redirect('additions.php');
    }
}

$additions = $additionModel->all(false);
page_start('Additions', 'additions');
?>
<div class="grid two wide-left">
    <div>
        <table>
            <thead><tr><th>Name</th><th class="num">Price</th><th>Visible</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($additions as $addition): ?>
                <tr class="<?= $addition['is_active'] ? '' : 'inactive' ?>">
                    <td><strong><?= h($addition['name']) ?></strong><br><span class="muted"><?= h($addition['description']) ?></span></td>
                    <td class="num"><?= money($addition['price']) ?></td>
                    <td><?= $addition['is_active'] ? status_badge('active') : status_badge('hidden') ?></td>
                    <td class="row-actions">
                        <a class="btn btn-small" href="additions.php?edit=<?= h($addition['id']) ?>">Edit</a>
                        <form method="post"><?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= h($addition['id']) ?>">
                            <button type="submit" class="btn btn-small"><?= $addition['is_active'] ? 'Hide' : 'Show' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$additions): ?><tr><td colspan="4" class="muted">No additions yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <form method="post" class="card-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>">
        <h2><?= $editing ? 'Edit ' . h($editing['name']) : 'New addition' ?></h2>
        <label class="<?= isset($errors['name']) ? 'has-error' : '' ?>">Name *
            <input type="text" name="name" maxlength="100" value="<?= h($form['name']) ?>" required>
            <?php if (isset($errors['name'])): ?><small class="error-text"><?= h($errors['name']) ?></small><?php endif; ?>
        </label>
        <label>Description <textarea name="description" rows="3"><?= h($form['description']) ?></textarea></label>
        <label class="<?= isset($errors['price']) ? 'has-error' : '' ?>">Price in € *
            <input type="number" name="price" min="0" step="0.01" value="<?= h($form['price']) ?>" required>
            <?php if (isset($errors['price'])): ?><small class="error-text"><?= h($errors['price']) ?></small><?php endif; ?>
        </label>
        <label class="check"><input type="checkbox" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>> Visible to buyers</label>
        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save' : 'Add' ?></button>
            <?php if ($editing): ?><a class="btn" href="additions.php">Cancel</a><?php endif; ?>
        </div>
        <p class="muted">Changing a price does not change old sales: each sale keeps the price it was bought for.</p>
    </form>
</div>
<?php
page_end();
