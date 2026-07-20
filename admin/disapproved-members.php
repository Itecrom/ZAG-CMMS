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
| Accessible to: Admin (1), Church Pastor (2) and Homecell Pastor (3).
| Homecell Pastors only see disapproved members in their own homecell.
*/
if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

$roleId = (int) ($_SESSION['role_id'] ?? 0);

if (!in_array($roleId, [1, 2, 3], true)) {
    die('Access denied.');
}

ensureDisapprovalColumns($pdo);

/*
|--------------------------------------------------------------------------
| HANDLE APPROVE (re-approve) ACTION
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $mid = (int) ($_POST['member_id'] ?? 0);

    // Authorization: Homecell Pastor may only act on their own homecell
    if ($roleId === 3) {
        $hc = $pdo->prepare("SELECT id FROM homecells WHERE pastor_id = ?");
        $hc->execute([(int) $_SESSION['user_id']]);
        $homecell = $hc->fetch();
        if (!$homecell) {
            die('No homecell assigned to you.');
        }
        $chk = $pdo->prepare("
            SELECT id FROM members
            WHERE id = ? AND homecell_id = ? AND status IN ('Disapproved', 'Rejected')
        ");
        $chk->execute([$mid, (int) $homecell['id']]);
        if (!$chk->fetch()) {
            die('Unauthorized action.');
        }
    } else {
        $chk = $pdo->prepare("
            SELECT id FROM members
            WHERE id = ? AND status IN ('Disapproved', 'Rejected')
        ");
        $chk->execute([$mid]);
        if (!$chk->fetch()) {
            die('Unauthorized action.');
        }
    }

    $result = approveMemberAndNotify($pdo, $mid, (int) $_SESSION['user_id']);

    setFlashMessage(
        $result['success'] ? 'success' : 'danger',
        $result['message']
    );

    redirect('disapproved-members.php');
}

$flash = getFlashMessage();

/*
|--------------------------------------------------------------------------
| LOAD DISAPPROVED MEMBERS
|--------------------------------------------------------------------------
*/
$params = [];

$sql = "
    SELECT
        m.id,
        m.member_number,
        m.full_name,
        m.email,
        m.phone,
        m.disapproved_at,
        m.disapproval_reason,
        h.homecell_name,
        COALESCE(pu.full_name, 'Unknown Pastor') AS disapproved_by_name
    FROM members m
    LEFT JOIN homecells h ON h.id = m.homecell_id
    LEFT JOIN users pu ON pu.id = m.disapproved_by
    WHERE m.status IN ('Disapproved', 'Rejected')
";

if ($roleId === 3) {
    $hc = $pdo->prepare("SELECT id FROM homecells WHERE pastor_id = ?");
    $hc->execute([(int) $_SESSION['user_id']]);
    $homecell = $hc->fetch();
    $homecellId = $homecell ? (int) $homecell['id'] : 0;
    $sql .= " AND m.homecell_id = ?";
    $params[] = $homecellId;
}

$sql .= " ORDER BY m.disapproved_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$disapproved = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Disapproved Members | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <!-- CONTENT -->
    <div class="content-wrapper p-4">

        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-8">
                        <h1><?= _e('disapproved_members'); ?></h1>
                        <p class="text-muted">
                            <?= _e('member_details'); ?> <?= _e('reason_for_disapproval'); ?>. <?= _e('approved'); ?>.
                        </p>
                    </div>
                    <div class="col-sm-4 text-right">
                        <a href="members.php" class="btn btn-outline-secondary mt-2">
                            <i class="fas fa-users"></i> <?= _e('back_to_members'); ?>
                        </a>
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

                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-ban mr-1"></i>
                        <?= _e('disapproved_members'); ?> (<?= count($disapproved); ?>)
                    </h3>
                </div>

                <div class="card-body table-responsive">

                    <table class="table table-bordered table-hover">

                        <thead>
                            <tr>
                                <th><?= _e('homecell'); ?></th>
                                <th><?= _e('disapproved_by'); ?></th>
                                <th><?= _e('member_number'); ?></th>
                                <th><?= _e('member_details'); ?></th>
                                <th><?= _e('reason_for_disapproval'); ?></th>
                                <th><?= _e('date'); ?></th>
                                <th><?= _e('action'); ?></th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($disapproved)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <?= _e('no_results'); ?>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($disapproved as $d): ?>

                                <tr>

                                    <td><?= e($d['homecell_name'] ?? '—'); ?></td>

                                    <td><?= e($d['disapproved_by_name']); ?></td>

                                    <td><?= e($d['member_number']); ?></td>

                                    <td>
                                        <strong><?= e($d['full_name']); ?></strong><br>
                                        <small class="text-muted">
                                            <?= e($d['email']); ?><br>
                                            <?= e($d['phone']); ?>
                                        </small>
                                    </td>

                                    <td><?= e($d['disapproval_reason'] ?? '—'); ?></td>

                                    <td><?= e($d['disapproved_at'] ?? '—'); ?></td>

                                    <td>
                                        <form method="POST" style="display:inline-block;">
                                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()); ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="member_id" value="<?= (int) $d['id']; ?>">
                                            <button class="btn btn-sm btn-success" title="<?= _e('approve_member'); ?>">
                                                <i class="fas fa-check"></i> <?= _e('approve'); ?>
                                            </button>
                                        </form>

                                        <?php if ($roleId !== 3): ?>
                                        <a class="btn btn-sm btn-outline-primary"
                                           href="member-profile.php?id=<?= (int) $d['id']; ?>">
                                            <i class="fas fa-eye"></i> <?= _e('view'); ?>
                                        </a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </div>

    <?php require_once '../includes/footer.php'; ?>

</div>

</body>
</html>
