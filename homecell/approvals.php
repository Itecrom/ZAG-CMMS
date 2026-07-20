<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK
|--------------------------------------------------------------------------
| Only Homecell Pastors (role_id = 3)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

if ((int)$_SESSION['role_id'] !== 3) {
    die('Access denied. Homecell Pastors only.');
}

/*
|--------------------------------------------------------------------------
| GET LOGGED IN PASTOR
|--------------------------------------------------------------------------
*/

$pastorId = (int) $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| GET HOMECELL ASSIGNED TO THIS PASTOR
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id FROM homecells WHERE pastor_id = ?
");
$stmt->execute([$pastorId]);
$homecell = $stmt->fetch();

if (!$homecell) {
    die("No homecell assigned to you.");
}

$homecellId = (int) $homecell['id'];

/*
|--------------------------------------------------------------------------
| HANDLE APPROVAL ACTIONS
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| HANDLE APPROVE (GET) - simple approval of a pending member
|--------------------------------------------------------------------------
*/
if (isset($_GET['action'], $_GET['member_id']) && $_GET['action'] === 'approve') {

    $memberId = (int) $_GET['member_id'];

    /*
    |--------------------------------------------------------------------------
    | VERIFY MEMBER BELONGS TO THIS HOMECELL
    |--------------------------------------------------------------------------
    */

    $check = $pdo->prepare("
        SELECT id FROM members
        WHERE id = ? AND homecell_id = ?
    ");
    $check->execute([$memberId, $homecellId]);

    if (!$check->fetch()) {
        die("Unauthorized action.");
    }

    $result = approveMemberAndNotify($pdo, $memberId, $pastorId);

    $log = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
    $log->execute([
        $pastorId,
        "Homecell Member approve",
        "Member ID $memberId approved in Homecell $homecellId"
    ]);

    setFlashMessage(
        $result['success'] ? 'success' : 'danger',
        $result['success'] ? 'Member approved successfully and login credentials emailed.' : $result['message']
    );
    redirect('approvals.php');
}

/*
|--------------------------------------------------------------------------
| HANDLE DISAPPROVE (POST) - requires a reason
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'disapprove') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $memberId = (int) ($_POST['member_id'] ?? 0);
    $reason    = trim((string) ($_POST['reason'] ?? ''));

    $check = $pdo->prepare("
        SELECT id FROM members
        WHERE id = ? AND homecell_id = ?
    ");
    $check->execute([$memberId, $homecellId]);

    if (!$check->fetch()) {
        die("Unauthorized action.");
    }

    if (disapproveMember($pdo, $memberId, $reason, $pastorId)) {
        $log = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
        $log->execute([
            $pastorId,
            "Homecell Member disapprove",
            "Member ID $memberId disapproved in Homecell $homecellId"
        ]);
        setFlashMessage('warning', 'Member disapproved and moved to the disapproved list.');
    } else {
        setFlashMessage('danger', 'A reason is required to disapprove a member.');
    }

    redirect('approvals.php');
}

$flash = getFlashMessage();

/*
|--------------------------------------------------------------------------
| LOAD PENDING MEMBERS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT m.id, m.full_name, m.member_number, u.phone, m.created_at
    FROM members m
    LEFT JOIN users u ON u.id = m.user_id
    WHERE m.homecell_id = ?
      AND m.status = 'Pending'
    ORDER BY m.created_at DESC
");

$stmt->execute([$homecellId]);

$members = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Homecell Approvals | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">

        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Pending Member Approvals</h1>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">

            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= e($flash['type']); ?>">
                    <?= e($flash['message']); ?>
                </div>
            <?php endif; ?>

        <div class="card">

            <div class="card-body table-responsive">

                <table class="table table-bordered table-hover">

                    <thead>
                        <tr>
                            <th>Member #</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Date Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($members)): ?>
                            <tr>
                                <td colspan="5" class="text-center">
                                    No pending approvals
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($members as $m): ?>

                            <tr>

                                <td><?= e($m['member_number']); ?></td>
                                <td><?= e($m['full_name']); ?></td>
                                <td><?= e($m['phone']); ?></td>
                                <td><?= e($m['created_at']); ?></td>

                                <td>

                                    <a href="approvals.php?action=approve&member_id=<?= $m['id']; ?>"
                                       class="btn btn-success btn-sm">
                                        Approve
                                    </a>

                                    <button type="button"
                                            class="btn btn-danger btn-sm"
                                            onclick="openDisapproveModal(<?= $m['id']; ?>)">
                                        <i class="fas fa-ban"></i> Disapprove
                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <?php require_once '../includes/footer.php'; ?>

    <?php require_once '../includes/disapprove-modal.php'; ?>

</div>

</body>
</html>