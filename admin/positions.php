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
| CREATE / UPDATE POSITION
|--------------------------------------------------------------------------
*/

$errors = [];
$editingPosition = null;
$editPositionId = (int) ($_GET['edit'] ?? 0);
if ($editPositionId > 0) {
    $stmt = $pdo->prepare("SELECT id, position_name, description FROM positions WHERE id = ? LIMIT 1");
    $stmt->execute([$editPositionId]);
    $editingPosition = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request');
    }

    $positionId  = (int) ($_POST['position_id'] ?? 0);
    $name        = trim($_POST['position_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        $errors[] = "Position name is required.";
    }

    if (empty($errors)) {
        if ($positionId > 0) {
            $stmt = $pdo->prepare("UPDATE positions SET position_name = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $description ?: null, $positionId]);
            setFlashMessage('success', 'Position updated successfully.');
            redirect('positions.php');
        }

        $stmt = $pdo->prepare("INSERT INTO positions (position_name, description) VALUES (?, ?)");
        $stmt->execute([$name, $description ?: null]);

        setFlashMessage('success', 'Position created successfully.');
        redirect('positions.php');
    }
}

/*
|--------------------------------------------------------------------------
| DELETE POSITION (SAFE CHECK)
|--------------------------------------------------------------------------
*/

if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    /*
    |--------------------------------------------------------------------------
    | Prevent deletion if assigned to members
    |--------------------------------------------------------------------------
    */

    $check = $pdo->prepare("
        SELECT COUNT(*) 
        FROM member_positions 
        WHERE position_id = ?
    ");

    $check->execute([$id]);

    if ($check->fetchColumn() > 0) {
        die("Cannot delete position assigned to members.");
    }

    $stmt = $pdo->prepare("DELETE FROM positions WHERE id = ?");
    $stmt->execute([$id]);

    setFlashMessage('warning', 'Position deleted.');
    redirect('positions.php');
}

/*
|--------------------------------------------------------------------------
| LOAD POSITIONS WITH MEMBER COUNT
|--------------------------------------------------------------------------
*/

$positions = $pdo->query("
    SELECT p.*,
           (SELECT COUNT(*) 
            FROM member_positions mp 
            WHERE mp.position_id = p.id) AS member_count
    FROM positions p
    ORDER BY p.position_name ASC
")->fetchAll();

$flash = getFlashMessage();
$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Positions | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <!-- CONTENT -->
    <div class="content-wrapper p-4">

        <h3>Leadership Positions</h3>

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
                    <input type="hidden" name="position_id" value="<?= (int) ($editingPosition['id'] ?? 0); ?>">

                    <div class="form-group">
                        <label><?= _e('position_name'); ?></label>
                        <input type="text" name="position_name" class="form-control" value="<?= e($editingPosition['position_name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><?= _e('description'); ?></label>
                        <textarea name="description" class="form-control" rows="3"><?= e($editingPosition['description'] ?? ''); ?></textarea>
                    </div>

                    <button class="btn btn-primary">
                        <?= empty($editingPosition) ? _e('create') . ' ' . _e('position_name') : _e('update') . ' ' . _e('position_name'); ?>
                    </button>
                    <?php if (!empty($editingPosition)): ?>
                        <a href="positions.php" class="btn btn-secondary"><?= _e('cancel'); ?></a>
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
                            <th><?= _e('position_name'); ?></th>
                            <th><?= _e('description'); ?></th>
                            <th><?= _e('members_assigned'); ?></th>
                            <th><?= _e('action'); ?></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($positions as $p): ?>

                            <tr>

                                <td><?= e($p['position_name']); ?></td>

                                <td><?= e($p['description']); ?></td>

                                <td>
                                    <span class="badge badge-info">
                                        <?= $p['member_count']; ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="positions.php?edit=<?= (int) $p['id']; ?>" class="btn btn-outline-primary btn-sm"><?= _e('edit'); ?></a>
                                    <a href="positions.php?delete=<?= $p['id']; ?>"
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