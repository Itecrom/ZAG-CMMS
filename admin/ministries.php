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
| CREATE / UPDATE MINISTRY
|--------------------------------------------------------------------------
*/

$errors = [];
$editingMinistry = null;
$editMinistryId = (int) ($_GET['edit'] ?? 0);
if ($editMinistryId > 0) {
    $stmt = $pdo->prepare("SELECT id, ministry_name, description, ministry_type FROM ministries WHERE id = ? LIMIT 1");
    $stmt->execute([$editMinistryId]);
    $editingMinistry = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request');
    }

    $ministryId  = (int) ($_POST['ministry_id'] ?? 0);
    $name        = trim($_POST['ministry_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $ministryType = trim($_POST['ministry_type'] ?? 'other');

    if ($name === '') {
        $errors[] = "Ministry name is required.";
    }

    if (!in_array($ministryType, ['core', 'other'], true)) {
        $ministryType = 'other';
    }

    if (empty($errors)) {
        if ($ministryId > 0) {
            $stmt = $pdo->prepare("UPDATE ministries SET ministry_name = ?, description = ?, ministry_type = ? WHERE id = ?");
            $stmt->execute([$name, $description ?: null, $ministryType, $ministryId]);
            setFlashMessage('success', 'Ministry updated successfully.');
            redirect('ministries.php');
        }

        $stmt = $pdo->prepare("INSERT INTO ministries (ministry_name, description, ministry_type) VALUES (?, ?, ?)");
        $stmt->execute([$name, $description ?: null, $ministryType]);

        setFlashMessage('success', 'Ministry created successfully.');
        redirect('ministries.php');
    }
}

/*
|--------------------------------------------------------------------------
| DELETE MINISTRY (SAFE HOOK)
|--------------------------------------------------------------------------
*/

if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    /*
    |--------------------------------------------------------------------------
    | OPTIONAL SAFETY CHECK:
    | Prevent delete if members are assigned
    |--------------------------------------------------------------------------
    */

    $check = $pdo->prepare("
        SELECT COUNT(*) FROM member_ministries WHERE ministry_id = ?
    ");
    $check->execute([$id]);

    if ($check->fetchColumn() > 0) {
        die("Cannot delete ministry with assigned members.");
    }

    $stmt = $pdo->prepare("DELETE FROM ministries WHERE id = ?");
    $stmt->execute([$id]);

    setFlashMessage('warning', 'Ministry deleted.');
    redirect('ministries.php');
}

/*
|--------------------------------------------------------------------------
| LOAD MINISTRIES WITH MEMBER COUNT
|--------------------------------------------------------------------------
*/

$ministries = $pdo->query("
    SELECT m.*,
           (SELECT COUNT(*) 
            FROM member_ministries mm 
            WHERE mm.ministry_id = m.id) AS member_count
    FROM ministries m
    ORDER BY m.ministry_name ASC
")->fetchAll();

$flash = getFlashMessage();
$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ministries | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <!-- CONTENT -->
    <div class="content-wrapper p-4">

        <h3>Church Ministries</h3>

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
                    <input type="hidden" name="ministry_id" value="<?= (int) ($editingMinistry['id'] ?? 0); ?>">

                    <div class="form-group">
                        <label><?= _e('ministry_name'); ?></label>
                        <input type="text" name="ministry_name" class="form-control" value="<?= e($editingMinistry['ministry_name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><?= _e('description'); ?></label>
                        <textarea name="description" class="form-control" rows="3"><?= e($editingMinistry['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label><?= _e('ministry_type'); ?></label>
                        <select name="ministry_type" class="form-control">
                            <option value="core" <?= (($editingMinistry['ministry_type'] ?? 'other') === 'core') ? 'selected' : ''; ?>><?= _e('core_ministry'); ?></option>
                            <option value="other" <?= (($editingMinistry['ministry_type'] ?? 'other') === 'other') ? 'selected' : ''; ?>><?= _e('other_ministry'); ?></option>
                        </select>
                        <small class="form-text text-muted">
                            <?= _e('core'); ?>: <?= _e('mens_ministry'); ?>, <?= _e('omc_ministry'); ?>, <?= _e('youth_ministry'); ?>, <?= _e('children_ministry'); ?>. <?= _e('other'); ?>: <?= _e('young_adults_ministry'); ?>, <?= _e('royal_rangers_ministry'); ?>, <?= _e('young_couples_ministry'); ?>, etc.
                        </small>
                    </div>

                    <button class="btn btn-primary">
                        <?= empty($editingMinistry) ? _e('create') . ' ' . _e('ministry_name') : _e('update') . ' ' . _e('ministry_name'); ?>
                    </button>
                    <?php if (!empty($editingMinistry)): ?>
                        <a href="ministries.php" class="btn btn-secondary"><?= _e('cancel'); ?></a>
                    <?php endif; ?>

                </form>

            </div>

        </div>

        <!-- LIST -->
        <div class="card">

            <div class="card-body table-responsive">

                <table class="table table-bordered table-hover">

                    <thead>
                        <tr>
                            <th><?= _e('ministry_name'); ?></th>
                            <th><?= _e('ministry_type'); ?></th>
                            <th><?= _e('description'); ?></th>
                            <th><?= _e('members'); ?></th>
                            <th><?= _e('action'); ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($ministries as $m): ?>

                            <tr>

                                <td><?= e($m['ministry_name']); ?></td>

                                <td>
                                    <span class="badge <?= ($m['ministry_type'] ?? 'other') === 'core' ? 'badge-danger' : 'badge-info'; ?>">
                                        <?= ($m['ministry_type'] ?? 'other') === 'core' ? _e('core') : _e('other'); ?>
                                    </span>
                                </td>

                                <td><?= e($m['description']); ?></td>

                                <td>
                                    <span class="badge badge-info">
                                        <?= $m['member_count']; ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="ministries.php?edit=<?= (int) $m['id']; ?>" class="btn btn-outline-primary btn-sm"><?= _e('edit'); ?></a>
                                    <a href="ministries.php?delete=<?= $m['id']; ?>"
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
        
    </div>
    
    <?php require_once '../includes/footer.php'; ?>

</div>

</body>
</html>