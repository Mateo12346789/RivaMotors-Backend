<?php
// Admin: staff and customer accounts. Admins can add salesmen, change roles and delete accounts.
require __DIR__ . '/includes/bootstrap.php';
require_permission('manage_users');

const ROLES = ['admin' => 'Admin', 'salesman' => 'Salesman', 'user' => 'Customer', 'guest' => 'Guest'];
$userModel = new UserModel();
$errors = [];
$form = ['first_name' => '', 'last_name' => '', 'email' => '', 'role' => 'salesman'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $form = ['first_name' => trim((string) ($_POST['first_name'] ?? '')), 'last_name' => trim((string) ($_POST['last_name'] ?? '')),
                 'email' => trim((string) ($_POST['email'] ?? '')), 'role' => (string) ($_POST['role'] ?? '')];
        $password = (string) ($_POST['password'] ?? '');
        foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $key => $label) {
            if ($form[$key] === '' || mb_strlen($form[$key]) > 50) {
                $errors[$key] = $label . ' is required, at most 50 characters.';
            }
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 150) {
            $errors['email'] = 'Use a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Use at least 8 characters.';
        }
        if (!isset(ROLES[$form['role']])) {
            $errors['role'] = 'Pick a role.';
        }
        if (!$errors) {
            if ($userModel->register($form['first_name'], $form['last_name'], $form['email'], $password, $form['role'])) {
                log_event('info', 'user.create', 'Created ' . $form['role'] . ' account ' . $form['email']);
                flash('success', 'Account for ' . $form['email'] . ' created.');
                redirect('users.php');
            }
            $errors['email'] = 'This email already has an account.';
        }
    }

    if (in_array($action, ['role', 'delete'], true)) {
        $id = (int) ($_POST['id'] ?? 0);
        $user = $userModel->find($id);
        if (!$user) {
            flash('error', 'That user does not exist.');
        } elseif ($id == $_SESSION['user_id']) { // so an admin can never lock themselves out
            flash('error', 'You cannot change or delete your own account here.');
        } elseif ($action === 'role') {
            $role = (string) ($_POST['role'] ?? '');
            if (!isset(ROLES[$role])) {
                flash('error', 'Pick a valid role.');
            } else {
                $userModel->changeRole($id, $role);
                log_event('info', 'user.role', $user['email'] . ' is now ' . $role);
                flash('success', $user['email'] . ' is now ' . ROLES[$role] . '.');
            }
        } else {
            try {
                $userModel->delete($id);
                log_event('info', 'user.delete', 'Deleted account ' . $user['email']);
                flash('success', 'Account ' . $user['email'] . ' deleted.');
            } catch (PDOException $e) {
                if (!is_conflict($e)) {
                    throw $e;
                }
                log_event('warning', 'user.delete.refused', $user['email'] . ' has sales, the account was kept');
                flash('error', $user['email'] . ' has bought a car, so the account must stay for the sales history. Change the role instead.');
            }
        }
        redirect('users.php');
    }
}

$users = $userModel->all();
page_start('Users', 'users');
?>
<div class="grid two wide-left">
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Since</th><th>Role</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $user): $me = $user['id'] == $_SESSION['user_id']; ?>
            <tr>
                <td><?= h($user['first_name'] . ' ' . $user['last_name']) ?><?= $me ? ' <span class="muted">(you)</span>' : '' ?></td>
                <td><?= h($user['email']) ?></td>
                <td><?= h(substr(local_time($user['created_at']), 0, 10)) ?></td>
                <td>
                    <?php if ($me): ?>
                        <?= status_badge($user['role']) ?>
                    <?php else: ?>
                        <form method="post" class="inline"><?= csrf_field() ?>
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                            <select name="role" onchange="this.form.submit()">
                                <?php foreach (ROLES as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $user['role'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                            <noscript><button type="submit" class="btn btn-small">Save</button></noscript>
                        </form>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!$me): ?>
                    <form method="post" data-confirm="Delete the account <?= h($user['email']) ?>?"><?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <form method="post" class="card-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <h2>New account</h2>
        <?php foreach (['first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email'] as $key => $label): ?>
            <label class="<?= isset($errors[$key]) ? 'has-error' : '' ?>"><?= $label ?> *
                <input type="<?= $key === 'email' ? 'email' : 'text' ?>" name="<?= $key ?>" value="<?= h($form[$key]) ?>" required>
                <?php if (isset($errors[$key])): ?><small class="error-text"><?= h($errors[$key]) ?></small><?php endif; ?>
            </label>
        <?php endforeach; ?>
        <label class="<?= isset($errors['password']) ? 'has-error' : '' ?>">Password * (at least 8 characters)
            <input type="password" name="password" minlength="8" required autocomplete="new-password">
            <?php if (isset($errors['password'])): ?><small class="error-text"><?= h($errors['password']) ?></small><?php endif; ?>
        </label>
        <label>Role
            <select name="role">
                <?php foreach (ROLES as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $form['role'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn btn-primary">Create account</button>
        <p class="muted">Salesmen manage their own cars and sales. Admins manage everything. Customers and guests cannot open the backoffice.</p>
    </form>
</div>
<?php
page_end();
