<?php

declare(strict_types=1);

require_once '../includes/init.php';
require_once '../includes/analytics.php';
require_once '../includes/notifications.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (ADMIN OR CHURCH PASTOR ONLY)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

if (!in_array($_SESSION['role_id'], [1, 2], true)) {
    die('Access denied.');
}

// Store user name in session
$userStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ? LIMIT 1");
$userStmt->execute([$_SESSION['user_id']]);
$userRow = $userStmt->fetch();
$_SESSION['user_name'] = $userRow['full_name'] ?? 'User';

// Log activity
logAudit($pdo, $_SESSION['user_id'], 'VIEW_DASHBOARD', 'Viewed admin dashboard');

/*
|--------------------------------------------------------------------------
| STATISTICS
|--------------------------------------------------------------------------
*/

$stats = getDashboardStats($pdo);
$notifications = getDashboardNotifications($pdo, $_SESSION['role_id']);
$recentlyApproved = getRecentlyApprovedMembers($pdo, 5);
$recentlyTransferred = getRecentlyTransferredMembers($pdo, 5);
$upcomingBirthdays = getUpcomingBirthdays($pdo, 30);

// Recently disapproved members
$recentlyDisapproved = [];
try {
    $disapprovedStmt = $pdo->prepare("
        SELECT m.member_number, m.full_name, m.disapproved_at, u.full_name as disapproved_by_name
        FROM members m
        LEFT JOIN users u ON u.id = m.disapproved_by
        WHERE m.status = 'Disapproved'
        ORDER BY m.disapproved_at DESC
        LIMIT 5
    ");
    $disapprovedStmt->execute();
    $recentlyDisapproved = $disapprovedStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $recentlyDisapproved = [];
}

// For faster queries, get counts directly
$totalMembers = $stats['total_members'] ?? 0;
$pendingMembers = $stats['pending_members'] ?? 0;
$activeMembers = $stats['active_members'] ?? 0;
$transferred = $stats['transferred_members'] ?? 0;
$deceased = $stats['deceased_members'] ?? 0;
$disapproved = $stats['disapproved_members'] ?? 0;
$totalHomecells = $stats['total_homecells'] ?? 0;
$totalFamilies = $stats['total_families'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <title>Admin Dashboard | <?= APP_NAME; ?></title>

    <!-- AdminLTE -->
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">

    <style>
        /* Royal Blue Theme */
        :root {
            --royal-blue: #1e3a8a;
            --royal-blue-light: #3b82f6;
            --royal-blue-lighter: #93c5fd;
        }

        body {
            background-color: #f8f9fa;
        }

        .sidebar-dark-primary {
            background-color: var(--royal-blue) !important;
        }

        .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link {
            color: #e5e7eb;
        }

        .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link:hover {
            background-color: var(--royal-blue-light);
            color: white;
        }

        .sidebar-dark-primary .nav-sidebar > .nav-item.menu-open > .nav-link,
        .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active {
            background-color: var(--royal-blue-light);
            color: white;
        }

        .small-box {
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .small-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .bg-royal {
            background: linear-gradient(135deg, var(--royal-blue) 0%, var(--royal-blue-light) 100%) !important;
            color: white !important;
        }

        .card {
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .card-header {
            background: linear-gradient(135deg, var(--royal-blue) 0%, var(--royal-blue-light) 100%);
            color: white;
            border: none;
            border-radius: 8px 8px 0 0;
        }

        .card-title {
            color: white;
            margin: 0;
        }

        .table thead th {
            background-color: var(--royal-blue);
            color: white;
            border: none;
        }

        .badge-royal {
            background-color: var(--royal-blue);
        }

        .content-wrapper {
            background-color: #f8f9fa;
        }

        .notification-item {
            padding: 10px;
            border-left: 4px solid var(--royal-blue);
            background-color: #f0f4ff;
            margin-bottom: 10px;
            border-radius: 4px;
        }

        .stat-icon {
            color: var(--royal-blue-light);
            font-size: 32px;
            margin-right: 10px;
        }

        h3 {
            color: var(--royal-blue);
        }
    </style>

</head>

<body class="hold-transition">

<div class="wrapper">

    <!-- Navbar Component -->
    <?php require_once '../includes/navbar.php'; ?>

        <!-- Sidebar Component -->
    <?php require_once '../includes/sidebar.php'; ?>

    <!-- Content Wrapper -->
    <div class="content-wrapper">

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><?= _e('dashboard'); ?></h1>
                    </div>
                    <div class="col-sm-6 text-right">
                        <small class="text-muted"><?= _e('last_login'); ?>: <?= date('d/m/Y H:i'); ?></small>
                        <span style="margin-left: 15px;">
                            <?php require_once __DIR__ . '/../includes/language-switcher.php'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <section class="content">
            <div class="container-fluid">

                <!-- Notifications Alert -->
                <?php if (!empty($notifications['total'])): ?>
                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="alert alert-info alert-dismissible fade show" style="border-left: 5px solid var(--royal-blue);">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fas fa-bell"></i> <strong>You have <?= $notifications['total']; ?> notification(s):</strong>
                                <ul class="mt-2 mb-0">
                                    <?php if ($notifications['pending_approvals'] ?? 0): ?>
                                        <li><?= $notifications['pending_approvals']; ?> pending member approval(s)</li>
                                    <?php endif; ?>
                                    <?php if ($notifications['pending_transfers'] ?? 0): ?>
                                        <li><?= $notifications['pending_transfers']; ?> pending transfer(s)</li>
                                    <?php endif; ?>
                                    <?php if ($notifications['birthdays_this_month'] ?? 0): ?>
                                        <li><?= $notifications['birthdays_this_month']; ?> birthday celebration(s) this month</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row">

                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-royal">
                            <div class="inner">
                                <h3><?= $totalMembers; ?></h3>
                                <p><i class="fas fa-users"></i> <?= _e('total_members'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <a href="members.php" class="small-box-footer"><?= _e('view_all'); ?> <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); color: white;">
                            <div class="inner">
                                <h3><?= $activeMembers; ?></h3>
                                <p><i class="fas fa-check-circle"></i> <?= _e('active_members'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <a href="members.php?status=Active" class="small-box-footer"><?= _e('view_more'); ?> <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #ef4444 0%, #fca5a5 100%); color: white;">
                            <div class="inner">
                                <h3><?= $pendingMembers; ?></h3>
                                <p><i class="fas fa-hourglass-half"></i> <?= _e('pending'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                            <a href="members.php?status=Pending" class="small-box-footer"><?= _e('review'); ?> <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #8b5cf6 0%, #d8b4fe 100%); color: white;">
                            <div class="inner">
                                <h3><?= $totalHomecells; ?></h3>
                                <p><i class="fas fa-map-marker-alt"></i> <?= _e('homecells'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <a href="homecells.php" class="small-box-footer"><?= _e('manage'); ?> <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #64748b 0%, #94a3b8 100%); color: white;">
                            <div class="inner">
                                <h3><?= $disapproved; ?></h3>
                                <p><i class="fas fa-user-times"></i> <?= _e('disapproved'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-times"></i>
                            </div>
                            <a href="disapproved-members.php" class="small-box-footer"><?= _e('view_all'); ?> <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #f97316 0%, #fdba74 100%); color: white;">
                            <div class="inner">
                                <h3><?= $totalFamilies; ?></h3>
                                <p><i class="fas fa-users"></i> <?= _e('families'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <a href="families.php" class="small-box-footer"><?= _e('manage'); ?> <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>

                </div>

                <!-- More Stats Row -->
                <div class="row mt-3">

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #10b981 0%, #6ee7b7 100%); color: white;">
                            <div class="inner">
                                <h3><?= $transferred; ?></h3>
                                <p><i class="fas fa-exchange-alt"></i> <?= _e('transferred'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-exchange-alt"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #6b7280 0%, #d1d5db 100%); color: white;">
                            <div class="inner">
                                <h3><?= $deceased; ?></h3>
                                <p><i class="fas fa-cross"></i> <?= _e('deceased'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-cross"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #ec4899 0%, #f472b6 100%); color: white;">
                            <div class="inner">
                                <h3><?= $stats['new_members_this_month'] ?? 0; ?></h3>
                                <p><i class="fas fa-user-plus"></i> This Month</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #06b6d4 0%, #67e8f9 100%); color: white;">
                            <div class="inner">
                                <h3><?= count($upcomingBirthdays); ?></h3>
                                <p><i class="fas fa-birthday-cake"></i> Birthdays</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-birthday-cake"></i>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Main Content Row -->
                <div class="row mt-4">

                    <!-- Recently Approved Members -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-check-circle"></i> Recently Approved Members
                                </h3>
                            </div>
                            <div class="card-body table-responsive" style="max-height: 400px; overflow-y: auto;">
                                <?php if (count($recentlyApproved) > 0): ?>
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th>Member #</th>
                                                <th>Name</th>
                                                <th>Date Joined</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentlyApproved as $member): ?>
                                                <tr>
                                                    <td><span class="badge badge-royal"><?= e($member['member_number']); ?></span></td>
                                                    <td><?= e($member['full_name'] ?? $member['fullname'] ?? '-'); ?></td>
                                                    <td><small><?= date('d/m/Y', strtotime($member['created_at'])); ?></small></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <p class="text-muted">No recent approvals.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Birthdays -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-birthday-cake"></i> Upcoming Birthdays
                                </h3>
                            </div>
                            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                <?php if (count($upcomingBirthdays) > 0): ?>
                                    <ul class="list-unstyled">
                                        <?php foreach (array_slice($upcomingBirthdays, 0, 10) as $birthday): ?>
                                            <li class="notification-item">
                                                <strong><?= e($birthday['full_name'] ?? $birthday['fullname'] ?? '-'); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar"></i>
                                                    <?= date('d M', strtotime($birthday['date_of_birth'])); ?>
                                                </small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-muted">No upcoming birthdays this month.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recently Disapproved Members -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-user-times"></i> Recently Disapproved Members
                                </h3>
                            </div>
                            <div class="card-body table-responsive" style="max-height: 400px; overflow-y: auto;">
                                <?php if (count($recentlyDisapproved) > 0): ?>
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th>Member #</th>
                                                <th>Name</th>
                                                <th>Disapproved By</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentlyDisapproved as $member): ?>
                                                <tr>
                                                    <td><span class="badge badge-royal"><?= e($member['member_number']); ?></span></td>
                                                    <td><?= e($member['full_name'] ?? '-'); ?></td>
                                                    <td><?= e($member['disapproved_by_name'] ?? 'System'); ?></td>
                                                    <td><small><?= date('d/m/Y', strtotime($member['disapproved_at'])); ?></small></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <p class="text-muted">No disapproved members.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-bolt"></i> Quick Actions</h3>
                            </div>
                            <div class="card-body">
                                <a href="members.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-users"></i> Manage Members
                                </a>
                                <a href="homecells.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-map-marker-alt"></i> Manage Homecells
                                </a>
                                <a href="users.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-user-shield"></i> Manage Users
                                </a>
                                <a href="export-members.php" class="btn btn-outline-success mr-2 mb-2">
                                    <i class="fas fa-file-export"></i> Export Members
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>

    </div>

    <!-- Footer Component -->
    <?php require_once '../includes/footer.php'; ?>

</div>

<!-- Scripts (jQuery, Bootstrap and AdminLTE are already loaded by includes/footer.php) -->
<script src="../assets/adminlte/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="../assets/adminlte/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>

</body>

</html>