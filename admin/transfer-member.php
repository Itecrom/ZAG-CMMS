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
| LOAD MEMBERS + HOMECELLS
|--------------------------------------------------------------------------
*/

$members = $pdo->query("
    SELECT id, full_name, member_number, homecell_id
    FROM members
    WHERE status != 'Deceased'
    ORDER BY full_name ASC
")->fetchAll();

$homecells = $pdo->query("
    SELECT id, homecell_name
    FROM homecells
    ORDER BY homecell_name ASC
")->fetchAll();

/*
|--------------------------------------------------------------------------
| HANDLE TRANSFER
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $memberId     = (int) $_POST['member_id'];
    $toHomecell   = (int) $_POST['to_homecell_id'];
    $reason       = trim($_POST['reason'] ?? '');

    /*
    |--------------------------------------------------------------------------
    | GET CURRENT HOMECELL
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT homecell_id FROM members WHERE id = ?
    ");
    $stmt->execute([$memberId]);
    $fromHomecell = $stmt->fetchColumn();

    if ($fromHomecell == $toHomecell) {
        die("Member is already in this homecell.");
    }

    /*
    |--------------------------------------------------------------------------
    | START TRANSACTION
    |--------------------------------------------------------------------------
    */

    try {

        $pdo->beginTransaction();

        /*
        |--------------------------------------------------------------------------
        | UPDATE MEMBER HOMECELL
        |--------------------------------------------------------------------------
        */

        $update = $pdo->prepare("
            UPDATE members
            SET homecell_id = ?,
                status = 'Transferred'
            WHERE id = ?
        ");

        $update->execute([$toHomecell, $memberId]);

        /*
        |--------------------------------------------------------------------------
        | INSERT TRANSFER HISTORY
        |--------------------------------------------------------------------------
        */

        $insert = $pdo->prepare("
            INSERT INTO member_transfers
            (member_id, from_homecell_id, to_homecell_id, reason, transferred_by)
            VALUES (?, ?, ?, ?, ?)
        ");

        $insert->execute([
            $memberId,
            $fromHomecell,
            $toHomecell,
            $reason,
            $_SESSION['user_id']
        ]);

        /*
        |--------------------------------------------------------------------------
        | AUDIT LOG
        |--------------------------------------------------------------------------
        */

        $log = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, details)
            VALUES (?, ?, ?)
        ");

        $log->execute([
            $_SESSION['user_id'],
            'Member Transfer',
            "Member ID $memberId transferred from Homecell $fromHomecell to $toHomecell"
        ]);

        $pdo->commit();

        setFlashMessage('success', 'Transfer completed successfully.');
        redirect('transfer-member.php');

    } catch (Exception $e) {

        $pdo->rollBack();

        error_log($e->getMessage());

        die("Transfer failed. Please try again.");
    }
}

$flash = getFlashMessage();
$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Transfer Members | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">

        <h3><?= _e('transfer_member_between_homecells'); ?></h3>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <div class="card">

            <div class="card-body">

                <form method="POST">

                    <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">

                    <!-- MEMBER -->
                    <div class="form-group">
                        <label><?= _e('select_member'); ?></label>
                        <select name="member_id" class="form-control" required>
                            <option value=""><?= _e('choose_member'); ?></option>
                            <?php foreach ($members as $m): ?>
                                <option value="<?= $m['id']; ?>">
                                    <?= e($m['full_name']); ?> (<?= e($m['member_number']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- HOME CELL -->
                    <div class="form-group">
                        <label><?= _e('transfer_to_homecell'); ?></label>
                        <select name="to_homecell_id" class="form-control" required>
                            <option value=""><?= _e('select_homecell'); ?></option>
                            <?php foreach ($homecells as $h): ?>
                                <option value="<?= $h['id']; ?>">
                                    <?= e($h['homecell_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- REASON -->
                    <div class="form-group">
                        <label><?= _e('description'); ?> (<?= _e('optional'); ?>)</label>
                        <textarea name="reason" class="form-control" rows="3"></textarea>
                    </div>

                    <button class="btn btn-primary">
                        <?= _e('transfer_member'); ?>
                    </button>

                </form>

            </div>

        </div>

    <?php require_once '../includes/footer.php'; ?>

</div>

</body>
</html>