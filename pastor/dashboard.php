<?php

declare(strict_types=1);

require_once '../includes/init.php';
require_once '../includes/notifications.php';
require_once '../includes/analytics.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (CHURCH PASTOR ONLY - ROLE ID 2)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

if ($_SESSION['role_id'] !== 2) {
    die('Access denied. Church pastors only.');
}

// Store user name in session
$userStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ? LIMIT 1");
$userStmt->execute([$_SESSION['user_id']]);
$userRow = $userStmt->fetch();
$_SESSION['user_name'] = $userRow['full_name'] ?? 'User';

// Log activity
logAudit($pdo, $_SESSION['user_id'], 'VIEW_PASTOR_DASHBOARD', 'Church pastor viewed dashboard');

/*
|--------------------------------------------------------------------------
| GET STATISTICS
|--------------------------------------------------------------------------
*/

$stats = getDashboardStats($pdo);
$notifications = getDashboardNotifications($pdo, $_SESSION['role_id']);

/*
|--------------------------------------------------------------------------
| GET HOMECELLS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT h.*, COUNT(m.id) as member_count
    FROM homecells h
    LEFT JOIN members m ON m.homecell_id = h.id AND m.status = 'Active'
    GROUP BY h.id, h.homecell_name
    ORDER BY h.homecell_name
");

$homecells = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| GET RECENT MEMBERS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT m.member_number, m.full_name, m.status, m.created_at, h.homecell_name
    FROM members m
    LEFT JOIN homecells h ON m.homecell_id = h.id
    WHERE m.status IN ('Active', 'Pending')
    ORDER BY m.created_at DESC
    LIMIT 10
");

$recentMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| GET RECENTLY DISAPPROVED MEMBERS
|--------------------------------------------------------------------------
*/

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

/*
|--------------------------------------------------------------------------
| GET UPCOMING BIRTHDAYS
|--------------------------------------------------------------------------
*/

$upcomingBirthdays = getUpcomingBirthdays($pdo, 30);

/*
|--------------------------------------------------------------------------
| GET MEMBER DISTRIBUTION
|--------------------------------------------------------------------------
*/

$homecellDistribution = getHomecellDistribution($pdo);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <title>Pastor Dashboard | <?= APP_NAME; ?></title>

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

        h3 {
            color: var(--royal-blue);
        }

        .content-wrapper {
            background-color: #f8f9fa;
        }

        .homecell-card {
            border-left: 4px solid var(--royal-blue);
            padding: 15px;
            background: linear-gradient(135deg, rgba(30, 58, 138, 0.05) 0%, rgba(59, 130, 246, 0.05) 100%);
            margin-bottom: 15px;
            border-radius: 6px;
        }

        .homecell-card h5 {
            color: var(--royal-blue);
            margin: 0 0 5px 0;
        }

        .homecell-card .member-count {
            font-size: 24px;
            font-weight: bold;
            color: var(--royal-blue-light);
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
                        <h1 class="m-0"><?= _e('pastor_dashboard'); ?></h1>
                    </div>
                    <div class="col-sm-6 text-right">
                        <small class="text-muted"><?= _e('welcome'); ?>, <?= e($_SESSION['user_name']); ?></small>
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
                                <i class="fas fa-bell"></i> <strong>You have <?= $notifications['total']; ?> notification(s)</strong>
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
                                <h3><?= $stats['total_members'] ?? 0; ?></h3>
                                <p><i class="fas fa-users"></i> <?= _e('total_members'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <a href="../admin/members.php" class="small-box-footer"><?= _e('view_all'); ?> <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #10b981 0%, #6ee7b7 100%); color: white;">
                            <div class="inner">
                                <h3><?= $stats['active_members'] ?? 0; ?></h3>
                                <p><i class="fas fa-check-circle"></i> <?= _e('active'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); color: white;">
                            <div class="inner">
                                <h3><?= $stats['total_homecells'] ?? 0; ?></h3>
                                <p><i class="fas fa-map-marker-alt"></i> <?= _e('homecells'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #64748b 0%, #94a3b8 100%); color: white;">
                            <div class="inner">
                                <h3><?= $stats['disapproved_members'] ?? 0; ?></h3>
                                <p><i class="fas fa-user-times"></i> <?= _e('disapproved'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-times"></i>
                            </div>
                            <a href="../admin/disapproved-members.php" class="small-box-footer"><?= _e('view_all'); ?> <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>

                </div>

                <!-- Main Content Row -->
                <div class="row mt-4">

                    <!-- Homecells Overview -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-map-marker-alt"></i> <?= _e('homecells'); ?> <?= _e('statistics'); ?>
                                </h3>
                            </div>
                            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                <?php if (count($homecells) > 0): ?>
                                    <?php foreach ($homecells as $hc): ?>
                                        <div class="homecell-card">
                                            <h5><?= e($hc['homecell_name']); ?></h5>
                                            <div class="member-count"><?= (int)$hc['member_count']; ?></div>
                                            <small class="text-muted"><?= _e('active_members'); ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted"><?= _e('no_results'); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Birthdays -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-birthday-cake"></i> <?= _e('upcoming_birthdays'); ?> (30 <?= _e('days'); ?>)
                                </h3>
                            </div>
                            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                <?php if (count($upcomingBirthdays) > 0): ?>
                                    <ul class="list-unstyled">
                                        <?php foreach (array_slice($upcomingBirthdays, 0, 10) as $birthday): ?>
                                            <li style="padding: 10px 0; border-bottom: 1px solid #eee;">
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
                                    <p class="text-muted"><?= _e('no_upcoming_birthdays'); ?></p>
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

                <!-- Recent Members -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-users"></i> <?= _e('recent_members'); ?>
                                </h3>
                            </div>
                            <div class="card-body table-responsive">
                                <?php if (count($recentMembers) > 0): ?>
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th><?= _e('member_number'); ?></th>
                                                <th><?= _e('name'); ?></th>
                                                <th><?= _e('homecell'); ?></th>
                                                <th><?= _e('status'); ?></th>
                                                <th><?= _e('date_joined'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentMembers as $member): ?>
                                                <tr>
                                                    <td><span class="badge badge-royal"><?= e($member['member_number']); ?></span></td>
                                                    <td><?= e($member['full_name']); ?></td>
                                                    <td><?= e($member['homecell_name'] ?? 'N/A'); ?></td>
                                                    <td>
                                                        <?php if ($member['status'] === 'Active'): ?>
                                                            <span class="badge badge-success"><?= _e('active'); ?></span>
                                                        <?php else: ?>
                                                            <span class="badge badge badge-warning"><?= e($member['status']); ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><small><?= date('d/m/Y', strtotime($member['created_at'])); ?></small></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <p class="text-muted">No recent members.</p>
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
                                <h3 class="card-title">
                                    <i class="fas fa-bolt"></i> Quick Actions
                                </h3>
                            </div>
                            <div class="card-body">
                                <a href="../admin/members.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-users"></i> Manage Members
                                </a>
                                <a href="../admin/homecells.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-map-marker-alt"></i> Manage Homecells
                                </a>
                                <a href="../admin/export-members.php" class="btn btn-success mr-2 mb-2">
                                    <i class="fas fa-file-export"></i> Export Members
                                </a>
                                <a href="../pastor/reports.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-chart-bar"></i> View Reports
                                </a>
                                <a href="../auth/logout.php" class="btn btn-outline-danger mb-2">
                                    <i class="fas fa-sign-out-alt"></i> Logout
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

<?php require_once '../includes/footer.php'; ?>