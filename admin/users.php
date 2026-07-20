<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

/*
|--------------------------------------------------------------------------
| SUPER ADMIN ONLY
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

if ((int)$_SESSION['role_id'] !== 1) {
    die('Access denied. Super Admin only.');
}

/*
|--------------------------------------------------------------------------
| CREATE / UPDATE USER
|--------------------------------------------------------------------------
*/

$editingUser = null;
$editUserId = (int) ($_GET['edit'] ?? 0);
if ($editUserId > 0) {
    $stmt = $pdo->prepare("SELECT id, role_id, email, phone, status FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$editUserId]);
    $editingUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request');
    }

    $userId   = (int) ($_POST['user_id'] ?? 0);
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $role_id  = (int) ($_POST['role_id'] ?? 4);
    $status   = trim($_POST['status'] ?? 'Active');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $phone === '') {
        die("Email and phone are required.");
    }

    $check = $pdo->prepare("SELECT id FROM users WHERE (email = ? OR phone = ?) AND id != ?");
    $check->execute([$email, $phone, $userId]);

    if ($check->fetch()) {
        die("User with email or phone already exists.");
    }

    if ($userId > 0) {
        $fields = ["role_id = ?", "email = ?", "phone = ?", "status = ?"];
        $values = [$role_id, $email, $phone, $status, $userId];
        if ($password !== '') {
            $fields[] = "password = ?";
            $values = array_merge([$role_id, $email, $phone, $status, password_hash($password, PASSWORD_BCRYPT), $userId]);
        }
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        setFlashMessage('success', 'User updated successfully.');
        redirect('users.php');
    }

    if ($password === '') {
        die("Password is required when creating a user.");
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("INSERT INTO users (role_id, email, phone, password, email_verified, failed_attempts, locked_until, status) VALUES (?, ?, ?, ?, 0, 0, NULL, 'Active')");
    $stmt->execute([$role_id, $email, $phone, $hash]);

    setFlashMessage('success', 'User created successfully.');
    redirect('users.php');
}

/*
|--------------------------------------------------------------------------
| DELETE USER
|--------------------------------------------------------------------------
*/

if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    if ($id === (int)$_SESSION['user_id']) {
        die("You cannot delete your own account.");
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    setFlashMessage('warning', 'User deleted.');
    redirect('users.php');
}

if (isset($_GET['delevate'])) {

    $id = (int) $_GET['delevate'];

    if ($id === (int)$_SESSION['user_id']) {
        die("You cannot de-elevate your own account.");
    }

    $stmt = $pdo->prepare("SELECT role_id FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("User not found.");
    }

    if (!in_array((int)$user['role_id'], [2, 3], true)) {
        die("Only elevated users can be de-elevated.");
    }

    $stmt = $pdo->prepare("UPDATE users SET role_id = 4 WHERE id = ?");
    $stmt->execute([$id]);

    setFlashMessage('success', 'User has been de-elevated to Member.');
    redirect('users.php');
}

/*
|--------------------------------------------------------------------------
| LOAD USERS
|--------------------------------------------------------------------------
*/

$users = $pdo->query("
    SELECT id, role_id, email, phone, email_verified,
           failed_attempts, locked_until, last_login,
           status, created_at
    FROM users
    WHERE role_id IN (1, 2, 3)
    ORDER BY created_at DESC
")->fetchAll();

$flash = getFlashMessage();
$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">

        <h3>System Users</h3>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <!-- CREATE USER -->
        <div class="card mb-4">

            <div class="card-body">

                <form method="POST">

                    <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                    <input type="hidden" name="user_id" value="<?= (int) ($editingUser['id'] ?? 0); ?>">

                    <div class="form-group">
                        <label><?= _e('email'); ?></label>
                        <input type="email" name="email" class="form-control" value="<?= e($editingUser['email'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><?= _e('phone'); ?></label>
                        <input type="text" name="phone" class="form-control" value="<?= e($editingUser['phone'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><?= _e('role'); ?></label>
                        <select name="role_id" class="form-control" required>
                            <option value="1" <?= (($editingUser['role_id'] ?? 4) == 1) ? 'selected' : ''; ?>><?= _e('super_admin'); ?></option>
                            <option value="2" <?= (($editingUser['role_id'] ?? 4) == 2) ? 'selected' : ''; ?>><?= _e('church_pastor'); ?></option>
                            <option value="3" <?= (($editingUser['role_id'] ?? 4) == 3) ? 'selected' : ''; ?>><?= _e('homecell_pastor'); ?></option>
                            <option value="4" <?= (($editingUser['role_id'] ?? 4) == 4) ? 'selected' : ''; ?>><?= _e('member'); ?></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><?= _e('status'); ?></label>
                        <select name="status" class="form-control">
                            <option value="Active" <?= (($editingUser['status'] ?? 'Active') === 'Active') ? 'selected' : ''; ?>><?= _e('active'); ?></option>
                            <option value="Inactive" <?= (($editingUser['status'] ?? 'Active') === 'Inactive') ? 'selected' : ''; ?>><?= _e('inactive'); ?></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><?= _e('password'); ?></label>
                        <input type="password" name="password" class="form-control" <?= empty($editingUser) ? 'required' : ''; ?>>
                        <?php if (!empty($editingUser)): ?><small class="text-muted"><?= _e('leave_blank_password'); ?></small><?php endif; ?>
                    </div>

                    <button class="btn btn-primary">
                        <?= empty($editingUser) ? _e('create') . ' ' . _e('user_management') : _e('update') . ' ' . _e('user_management'); ?>
                    </button>
                    <?php if (!empty($editingUser)): ?>
                        <a href="users.php" class="btn btn-secondary"><?= _e('cancel'); ?></a>
                    <?php endif; ?>

                </form>

            </div>

        </div>

        <!-- USERS TABLE -->
        <div class="card">

            <div class="card-body table-responsive">

                <table class="table table-bordered table-hover">

                    <thead>
                        <tr>
                            <th><?= _e('email'); ?></th>
                            <th><?= _e('phone'); ?></th>
                            <th><?= _e('role'); ?></th>
                            <th><?= _e('verified'); ?></th>
                            <th><?= _e('status'); ?></th>
                            <th><?= _e('locked_until'); ?></th>
                            <th><?= _e('last_login'); ?></th>
                            <th><?= _e('created'); ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($users as $u): ?>

                            <tr>

                                <td><?= e($u['email']); ?></td>
                                <td><?= e($u['phone']); ?></td>

                                <td>
                                    <?php
                                        echo match((int)$u['role_id']) {
                                            1 => _e('super_admin'),
                                            2 => _e('church_pastor'),
                                            3 => _e('homecell_pastor'),
                                            4 => _e('member'),
                                            default => 'Unknown'
                                        };
                                    ?>
                                </td>

                                <td>
                                    <?= $u['email_verified'] ? _e('yes') : _e('no'); ?>
                                </td>

                                <td>
                                    <span class="badge badge-<?= $u['status'] === 'Active' ? 'success' : 'danger'; ?>">
                                        <?= e($u['status']); ?>
                                    </span>
                                </td>

                                <td><?= e($u['locked_until']); ?></td>
                                <td><?= e($u['last_login']); ?></td>
                                <td><?= e($u['created_at']); ?></td>
                                <td>
                                    <a href="users.php?edit=<?= (int) $u['id']; ?>" class="btn btn-sm btn-outline-primary"><?= _e('edit'); ?></a>
                                    <a href="users.php?delete=<?= (int) $u['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('<?= _e('delete_user_confirm'); ?>')"><?= _e('delete'); ?></a>
                                    <?php if (in_array((int)$u['role_id'], [2, 3], true)): ?>
                                        <a href="users.php?delevate=<?= (int) $u['id']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('<?= _e('de_elevate_confirm'); ?>')"><?= _e('de_elevate'); ?></a>
                                    <?php endif; ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <?php require_once '../includes/footer.php'; ?>

</div>

</body>
</html>