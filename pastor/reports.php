<?php

declare(strict_types=1);

require_once '../includes/init.php';
require_once '../includes/notifications.php';
require_once '../includes/analytics.php';

if (!isset($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

if ((int) $_SESSION['role_id'] !== 2) {
    die('Access denied. Church pastors only.');
}

$userStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ? LIMIT 1");
$userStmt->execute([$_SESSION['user_id']]);
$userRow = $userStmt->fetch();
$_SESSION['user_name'] = $userRow['full_name'] ?? 'User';

logAudit($pdo, $_SESSION['user_id'], 'VIEW_PASTOR_REPORTS', 'Viewed pastor reports page');

$stats = getDashboardStats($pdo);
$recentlyApproved = getRecentlyApprovedMembers($pdo, 5);
$upcomingBirthdays = getUpcomingBirthdays($pdo, 30);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pastor Reports | <?= APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>
<body class="hold-transition">
<div class="wrapper">
    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Pastor Reports</h1>
                    </div>
                </div>
            </div>
        </div>
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?= (int) ($stats['total_members'] ?? 0); ?></h3>
                                <p>Total Members</p>
                            </div>
                            <div class="icon"><i class="fas fa-users"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?= (int) ($stats['active_members'] ?? 0); ?></h3>
                                <p>Active Members</p>
                            </div>
                            <div class="icon"><i class="fas fa-user-check"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?= (int) ($stats['pending_members'] ?? 0); ?></h3>
                                <p>Pending Members</p>
                            </div>
                            <div class="icon"><i class="fas fa-user-clock"></i></div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Recently Approved Members</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Member #</th>
                                            <th>Name</th>
                                            <th>Date Joined</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recentlyApproved)): ?>
                                            <tr><td colspan="3" class="text-center">No recent approvals.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($recentlyApproved as $member): ?>
                                                <tr>
                                                    <td><?= e($member['member_number']); ?></td>
                                                    <td><?= e($member['fullname'] ?? $member['full_name'] ?? '-'); ?></td>
                                                    <td><?= date('d M Y', strtotime($member['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Upcoming Birthdays</h3>
                            </div>
                            <div class="card-body">
                                <?php if (empty($upcomingBirthdays)): ?>
                                    <p class="text-muted">No birthdays in the next 30 days.</p>
                                <?php else: ?>
                                    <ul class="list-group">
                                        <?php foreach ($upcomingBirthdays as $birthday): ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                <?= e($birthday['fullname'] ?? $birthday['full_name'] ?? '-'); ?>
                                                <span><?= date('d M', strtotime($birthday['date_of_birth'])); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
