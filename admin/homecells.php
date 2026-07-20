<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (ADMIN + PASTOR ONLY)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

if (!in_array($_SESSION['role_id'], [1, 2], true)) {
    die('Access denied');
}

/*
|--------------------------------------------------------------------------
| CREATE / UPDATE HOMECELL
|--------------------------------------------------------------------------
*/

$errors = [];
$editingHomecell = null;
$editHomecellId = (int) ($_GET['edit'] ?? 0);
// Detect if the `location` column exists in `homecells` table
$locationEnabled = columnExists($pdo, 'homecells', 'location');
if ($editHomecellId > 0) {
    $selectCols = 'id, homecell_name, pastor_id';
    if ($locationEnabled) {
        $selectCols .= ', location';
    }
    $stmt = $pdo->prepare("SELECT {$selectCols} FROM homecells WHERE id = ? LIMIT 1");
    $stmt->execute([$editHomecellId]);
    $editingHomecell = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request');
    }

    $homecellId = (int) ($_POST['homecell_id'] ?? 0);
    $name     = trim($_POST['homecell_name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $pastorId = (int) ($_POST['pastor_id'] ?? 0);

    if ($name === '') {
        $errors[] = "Homecell name is required.";
    }

    if (empty($errors)) {
        if ($homecellId > 0) {
            if ($locationEnabled) {
                $stmt = $pdo->prepare("UPDATE homecells SET homecell_name = ?, location = ?, pastor_id = ? WHERE id = ?");
                $stmt->execute([$name, $location ?: null, $pastorId ?: null, $homecellId]);
            } else {
                $stmt = $pdo->prepare("UPDATE homecells SET homecell_name = ?, pastor_id = ? WHERE id = ?");
                $stmt->execute([$name, $pastorId ?: null, $homecellId]);
            }

            setFlashMessage('success', 'Homecell updated successfully.');
            redirect('homecells.php');
        }

        if ($locationEnabled) {
            $stmt = $pdo->prepare("INSERT INTO homecells (homecell_name, location, pastor_id) VALUES (?, ?, ?)");
            $stmt->execute([$name, $location ?: null, $pastorId ?: null]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO homecells (homecell_name, pastor_id) VALUES (?, ?)");
            $stmt->execute([$name, $pastorId ?: null]);
        }

        setFlashMessage('success', 'Homecell created successfully.');
        redirect('homecells.php');
    }
}

/*
|--------------------------------------------------------------------------
| DELETE HOMECELL (OPTIONAL SAFETY HOOK)
|--------------------------------------------------------------------------
*/

if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    $stmt = $pdo->prepare("DELETE FROM homecells WHERE id = ?");
    $stmt->execute([$id]);

    setFlashMessage('warning', 'Homecell deleted.');
    redirect('homecells.php');
}

/*
|--------------------------------------------------------------------------
| LOAD DATA
|--------------------------------------------------------------------------
*/

$homecells = $pdo->query("
    SELECT h.*,
           (SELECT COUNT(*) FROM members m WHERE m.homecell_id = h.id) AS member_count
    FROM homecells h
    ORDER BY h.homecell_name ASC
")->fetchAll();

/*
|--------------------------------------------------------------------------
| LOAD PASTORS (FOR DROPDOWN)
|--------------------------------------------------------------------------
*/

$pastors = $pdo->query("
    SELECT u.id, u.email
    FROM users u
    WHERE u.role_id = 3
")->fetchAll();

$flash = getFlashMessage();
$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Homecells | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <!-- CONTENT -->
    <div class="content-wrapper p-4">

        <h3>Church Homecells</h3>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <!-- CREATE FORM -->
        <div class="card mb-4">

            <div class="card-body">

                <form method="POST">

                    <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                    <input type="hidden" name="homecell_id" value="<?= (int) ($editingHomecell['id'] ?? 0); ?>">

                    <div class="form-group">
                        <label><?= _e('homecell_name'); ?></label>
                        <input type="text" name="homecell_name" class="form-control" value="<?= e($editingHomecell['homecell_name'] ?? ''); ?>" required>
                    </div>

                    <?php if ($locationEnabled): ?>
                    <div class="form-group">
                        <label><?= _e('location'); ?></label>
                        <input type="text" name="location" class="form-control" value="<?= e($editingHomecell['location'] ?? ''); ?>">
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label><?= _e('assign_pastor'); ?></label>
                        <select name="pastor_id" class="form-control">
                            <option value=""><?= _e('none'); ?></option>
                            <?php foreach ($pastors as $p): ?>
                                <option value="<?= $p['id']; ?>" <?= (($editingHomecell['pastor_id'] ?? '') == $p['id']) ? 'selected' : ''; ?>>
                                    <?= e($p['email']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button class="btn btn-primary">
                        <?= empty($editingHomecell) ? _e('create') . ' ' . _e('homecell_name') : _e('update') . ' ' . _e('homecell_name'); ?>
                    </button>
                    <?php if (!empty($editingHomecell)): ?>
                        <a href="homecells.php" class="btn btn-secondary"><?= _e('cancel'); ?></a>
                    <?php endif; ?>

                </form>

            </div>

        </div>

        <!-- LIST -->
        <div class="card">

            <div class="card-body table-responsive">

                <table class="table table-bordered">

                    <thead>
                        <tr>
                            <th><?= _e('name'); ?></th>
                            <?php if ($locationEnabled): ?>
                            <th><?= _e('location'); ?></th>
                            <?php endif; ?>
                            <th><?= _e('members'); ?></th>
                            <th><?= _e('action'); ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($homecells as $h): ?>

                            <tr>

                                <td><?= e($h['homecell_name']); ?></td>

                                <?php if ($locationEnabled): ?>
                                <td><?= e($h['location'] ?? '-'); ?></td>
                                <?php endif; ?>

                                <td>
                                    <span class="badge badge-info">
                                        <?= $h['member_count']; ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="homecells.php?edit=<?= (int) $h['id']; ?>" class="btn btn-outline-primary btn-sm"><?= _e('edit'); ?></a>
                                    <a href="homecells.php?delete=<?= $h['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('<?= _e('confirm_delete'); ?>')">
                                        <?= _e('delete'); ?>
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    <?php require_once '../includes/footer.php'; ?>

    </div>
    
</div>

</body>
</html>