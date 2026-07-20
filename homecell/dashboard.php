<?php

declare(strict_types=1);

require_once '../includes/init.php';
require_once '../includes/notifications.php';
require_once '../includes/analytics.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

/*
|--------------------------------------------------------------------------
| ONLY HOME CELL PASTOR
|--------------------------------------------------------------------------
*/

if ($_SESSION['role_id'] !== 3) {
    die('Access denied.');
}

// Store user name in session
$userStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ? LIMIT 1");
$userStmt->execute([$_SESSION['user_id']]);
$userRow = $userStmt->fetch();
$_SESSION['user_name'] = $userRow['full_name'] ?? 'User';

/*
|--------------------------------------------------------------------------
| GET HOME CELL ID FOR THIS PASTOR
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id, homecell_name FROM homecells
    WHERE pastor_id = ?
    LIMIT 1
");

$stmt->execute([$_SESSION['user_id']]);
$homecell = $stmt->fetch();

if (!$homecell) {
    die('No homecell assigned to this pastor.');
}

$homecellId = (int) $homecell['id'];
$homecellName = $homecell['homecell_name'] ?? 'Your Homecell';

// Log activity
logAudit($pdo, $_SESSION['user_id'], 'VIEW_HOMECELL_DASHBOARD', 'Homecell pastor viewed dashboard');

/*
|--------------------------------------------------------------------------
| ACTION HANDLING - APPROVE MEMBER
|--------------------------------------------------------------------------
*/

$message = '';
$messageType = '';

if (isset($_GET['approve']) && !empty($_GET['approve'])) {

    $memberId = (int) $_GET['approve'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Log the approval
        logAudit($pdo, $_SESSION['user_id'], 'MEMBER_APPROVED', "Approved member ID: $memberId");

        $memberStmt = $pdo->prepare("SELECT id, user_id, email, phone, password_hash, full_name FROM members WHERE id = ? AND homecell_id = ? LIMIT 1");
        $memberStmt->execute([$memberId, $homecellId]);
        $memberData = $memberStmt->fetch(PDO::FETCH_ASSOC);

        if ($memberData) {
            $userId = (int) ($memberData['user_id'] ?? 0);

            if ($userId > 0) {
                $exists = $pdo->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
                $exists->execute([$userId]);
                if (!$exists->fetch()) {
                    $userId = 0;
                }
            }

            if ($userId === 0 && !empty($memberData['email']) && !empty($memberData['phone']) && !empty($memberData['password_hash'])) {
                $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR phone = ? LIMIT 1");
                $check->execute([$memberData['email'], $memberData['phone']]);
                $existingUser = $check->fetch(PDO::FETCH_ASSOC);

                if ($existingUser && !empty($existingUser['id'])) {
                    $userId = (int) $existingUser['id'];
                } else {
                    $ins = $pdo->prepare("INSERT INTO users (role_id, full_name, email, phone, password, email_verified, failed_attempts, locked_until, status) VALUES (?, ?, ?, ?, ?, 0, 0, NULL, 'Active')");
                    $ins->execute([4, $memberData['full_name'] ?? '', $memberData['email'], $memberData['phone'], $memberData['password_hash']]);
                    $userId = (int) $pdo->lastInsertId();
                }
            }

            if ($userId > 0) {
                $pdo->prepare("UPDATE members SET user_id = ? WHERE id = ?")->execute([$userId, $memberId]);
            }
        }

        $stmt = $pdo->prepare("
            UPDATE members
            SET status = 'Active',
                approved_by = ?,
                approved_at = NOW()
            WHERE id = ? AND homecell_id = ?
        ");

        if ($stmt->execute([$_SESSION['user_id'], $memberId, $homecellId])) {
            $message = 'Member approved successfully!';
            $messageType = 'success';
        } else {
            $message = 'Failed to approve member.';
            $messageType = 'danger';
        }
    }
}

/*
|--------------------------------------------------------------------------
| ACTION HANDLING - MARK DECEASED
|--------------------------------------------------------------------------
*/

if (isset($_GET['deceased']) && !empty($_GET['deceased'])) {

    $memberId = (int) $_GET['deceased'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Log the update
        logAudit($pdo, $_SESSION['user_id'], 'MEMBER_DECEASED', "Marked member ID: $memberId as deceased");

        $stmt = $pdo->prepare("
            UPDATE members
            SET status = 'Deceased'
            WHERE id = ? AND homecell_id = ?
        ");

        if ($stmt->execute([$memberId, $homecellId])) {
            $message = 'Member marked as deceased.';
            $messageType = 'warning';
        }
    }
}

/*
|--------------------------------------------------------------------------
| ACTION HANDLING - DISAPPROVE MEMBER
|--------------------------------------------------------------------------
*/

if (isset($_GET['disapprove']) && !empty($_GET['disapprove'])) {

    $memberId = (int) $_GET['disapprove'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Log the disapproval
        logAudit($pdo, $_SESSION['user_id'], 'MEMBER_DISAPPROVED', "Disapproved member ID: $memberId");

        $stmt = $pdo->prepare("
            UPDATE members
            SET status = 'Disapproved',
                disapproved_by = ?,
                disapproved_at = NOW()
            WHERE id = ? AND homecell_id = ?
        ");

        if ($stmt->execute([$_SESSION['user_id'], $memberId, $homecellId])) {
            $message = 'Member disapproved successfully.';
            $messageType = 'warning';
        } else {
            $message = 'Failed to disapprove member.';
            $messageType = 'danger';
        }
    }
}

/*
|--------------------------------------------------------------------------
| FETCH STATISTICS
|--------------------------------------------------------------------------
*/

$stats = [];

// Total members in homecell
$stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE homecell_id = ?");
$stmt->execute([$homecellId]);
$stats['total'] = (int) $stmt->fetchColumn();

// Active members
$stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE homecell_id = ? AND status = 'Active'");
$stmt->execute([$homecellId]);
$stats['active'] = (int) $stmt->fetchColumn();

// Pending members
$stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE homecell_id = ? AND status = 'Pending'");
$stmt->execute([$homecellId]);
$stats['pending'] = (int) $stmt->fetchColumn();

// Disapproved members
$stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE homecell_id = ? AND status = 'Disapproved'");
$stmt->execute([$homecellId]);
$stats['disapproved'] = (int) $stmt->fetchColumn();

// Get notifications
$notifications = getDashboardNotifications($pdo, $_SESSION['role_id'], $homecellId);

/*
|--------------------------------------------------------------------------
| FETCH MEMBERS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT *
    FROM members
    WHERE homecell_id = ?
    ORDER BY created_at DESC
");

$stmt->execute([$homecellId]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming birthdays
$upcomingBirthdays = getUpcomingBirthdays($pdo, 30, $homecellId);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <title>Homecell Dashboard | <?= APP_NAME; ?></title>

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

        .btn-approve {
            background-color: #10b981;
            border-color: #10b981;
            color: white;
        }

        .btn-approve:hover {
            background-color: #059669;
        }

        .alert-success {
            background-color: #d1fae5;
            border: 1px solid #6ee7b7;
            color: #065f46;
        }

        .alert-warning {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            color: #92400e;
        }

        .alert-danger {
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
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
                        <h1 class="m-0"><?= _e('homecell_pastor_dashboard'); ?></h1>
                    </div>
                    <div class="col-sm-6 text-right">
                        <h4 style="color: var(--royal-blue); margin: 0; display: inline-block;">
                            <i class="fas fa-map-marker-alt"></i> <?= e($homecellName); ?>
                        </h4>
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

                <!-- Messages -->
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $messageType; ?> alert-dismissible fade show" role="alert">
                        <?php if ($messageType === 'success'): ?>
                            <i class="fas fa-check-circle"></i>
                        <?php elseif ($messageType === 'warning'): ?>
                            <i class="fas fa-exclamation-circle"></i>
                        <?php else: ?>
                            <i class="fas fa-times-circle"></i>
                        <?php endif; ?>
                        <?= $message; ?>
                        <button type="button" class="close" data-dismiss="alert">×</button>
                    </div>
                <?php endif; ?>

                <!-- Notifications Alert -->
                <?php if (!empty($notifications['total'])): ?>
                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="alert alert-info alert-dismissible fade show" style="border-left: 5px solid var(--royal-blue);">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <i class="fas fa-bell"></i> <strong><?= _e('notifications'); ?>:</strong>
                                <ul class="mt-2 mb-0">
                                    <?php if ($notifications['pending_approvals'] ?? 0): ?>
                                        <li><?= $notifications['pending_approvals']; ?> <?= _e('member'); ?>(s) <?= _e('pending_approval'); ?></li>
                                    <?php endif; ?>
                                    <?php if ($notifications['birthdays_this_month'] ?? 0): ?>
                                        <li><?= $notifications['birthdays_this_month']; ?> <?= _e('birthday_celebrations'); ?>(s) <?= _e('this_month'); ?></li>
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
                                <h3><?= $stats['total']; ?></h3>
                                <p><i class="fas fa-users"></i> <?= _e('total_members'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #10b981 0%, #6ee7b7 100%); color: white;">
                            <div class="inner">
                                <h3><?= $stats['active']; ?></h3>
                                <p><i class="fas fa-check-circle"></i> <?= _e('active'); ?></p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #ef4444 0%, #fca5a5 100%); color: white;">
                            <div class="inner">
                                <h3><?= $stats['pending']; ?></h3>
                                <p><i class="fas fa-hourglass-half"></i> Pending</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box" style="background: linear-gradient(135deg, #64748b 0%, #94a3b8 100%); color: white;">
                            <div class="inner">
                                <h3><?= $stats['disapproved']; ?></h3>
                                <p><i class="fas fa-user-times"></i> Disapproved</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-times"></i>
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

                <!-- Disapproved Members -->
                <?php
                $disapprovedMembers = [];
                try {
                    $disapprovedStmt = $pdo->prepare("
                        SELECT m.member_number, m.full_name, m.disapproved_at, m.disapproval_reason, u.full_name as disapproved_by_name
                        FROM members m
                        LEFT JOIN users u ON u.id = m.disapproved_by
                        WHERE m.homecell_id = ? AND m.status = 'Disapproved'
                        ORDER BY m.disapproved_at DESC
                        LIMIT 5
                    ");
                    $disapprovedStmt->execute([$homecellId]);
                    $disapprovedMembers = $disapprovedStmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    $disapprovedMembers = [];
                }
                ?>
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-user-times"></i> Disapproved Members
                                </h3>
                            </div>
                            <div class="card-body table-responsive" style="max-height: 400px; overflow-y: auto;">
                                <?php if (count($disapprovedMembers) > 0): ?>
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th>Member #</th>
                                                <th>Name</th>
                                                <th>Reason</th>
                                                <th>Disapproved By</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($disapprovedMembers as $member): ?>
                                                <tr>
                                                    <td><span class="badge badge-royal"><?= e($member['member_number']); ?></span></td>
                                                    <td><?= e($member['full_name'] ?? '-'); ?></td>
                                                    <td><?= e($member['disapproval_reason'] ?? '-'); ?></td>
                                                    <td><?= e($member['disapproved_by_name'] ?? 'System'); ?></td>
                                                    <td><small><?= date('d/m/Y', strtotime($member['disapproved_at'])); ?></small></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <p class="text-muted">No disapproved members in this homecell.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Families in Homecell -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-users"></i> Families in <?= e($homecellName); ?>
                                </h3>
                            </div>
                            <div class="card-body table-responsive">
                                <?php
                                $familiesStmt = $pdo->prepare("
                                    SELECT f.id, f.family_name, f.created_at,
                                           u.full_name as creator_name,
                                           COUNT(fm.id) as member_count
                                    FROM families f
                                    LEFT JOIN users u ON u.id = f.created_by
                                    LEFT JOIN family_members fm ON fm.family_id = f.id
                                    WHERE f.homecell_id = ?
                                    GROUP BY f.id
                                    ORDER BY f.created_at DESC
                                ");
                                $familiesStmt->execute([$homecellId]);
                                $homecellFamilies = $familiesStmt->fetchAll(PDO::FETCH_ASSOC);
                                ?>
                                <?php if (empty($homecellFamilies)): ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> No families in this homecell yet.
                                    </div>
                                <?php else: ?>
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Family Name</th>
                                                <th>Created By</th>
                                                <th>Members</th>
                                                <th>Created</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($homecellFamilies as $family): ?>
                                                <tr>
                                                    <td><strong><?= e($family['family_name']); ?></strong></td>
                                                    <td><?= e($family['creator_name'] ?? 'Unknown'); ?></td>
                                                    <td>
                                                        <span class="badge badge-info">
                                                            <?= (int) $family['member_count']; ?> members
                                                        </span>
                                                    </td>
                                                    <td><?= date('d M Y', strtotime($family['created_at'])); ?></td>
                                                    <td>
                                                        <a href="../member/families.php" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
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
                                    <i class="fas fa-file-export"></i> Export Members
                                </h3>
                            </div>
                            <div class="card-body">
                                <a href="../admin/export-members.php?type=excel&homecell_id=<?= $homecellId; ?>" class="btn btn-info mr-2">
                                    <i class="fas fa-file-excel"></i> Export Members
                                </a>
                                <a href="../admin/export-members.php?type=pdf&homecell_id=<?= $homecellId; ?>" class="btn btn-success">
                                    <i class="fas fa-file-pdf"></i> Export PDF
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Members Table -->
                <div class="row mt-4">
                    <div class="col-12">

                        <div class="card">

                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-users"></i> Homecell Members
                                </h3>
                            </div>

                            <div class="card-body table-responsive">

                                <?php if (empty($members)): ?>

                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> No members in this homecell yet.
                                    </div>

                                <?php else: ?>

                                    <table class="table table-hover">

                                        <thead>
                                            <tr>
                                                <th>Member #</th>
                                                <th>Full Name</th>
                                                <th>Phone</th>
                                                <th>Status</th>
                                                <th>Date Joined</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($members as $m): ?>

                                                <tr>

                                                    <td>
                                                        <span class="badge badge-royal">
                                                            <?= e($m['member_number']); ?>
                                                        </span>
                                                    </td>

                                                    <td><?= e($m['full_name']); ?></td>

                                                    <td><?= e($m['phone'] ?? 'N/A'); ?></td>

                                                    <td>
                                                        <?php if ($m['status'] === 'Pending'): ?>
                                                            <span class="badge badge-warning">
                                                                <i class="fas fa-hourglass-half"></i> Pending
                                                            </span>
                                                        <?php elseif ($m['status'] === 'Active'): ?>
                                                            <span class="badge badge-success">
                                                                <i class="fas fa-check-circle"></i> Active
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge badge-secondary">
                                                                <?= e($m['status']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>

                                                    <td><?= date('d/m/Y', strtotime($m['created_at'])); ?></td>

                                                    <td>

                                                        <?php if ($m['status'] === 'Pending'): ?>

                                                            <a href="?approve=<?= $m['id']; ?>"
                                                               class="btn btn-approve btn-sm"
                                                               onclick="return confirm('Approve this member?')">
                                                                 <i class="fas fa-check"></i> Approve
                                                            </a>

                                                            <a href="?disapprove=<?= $m['id']; ?>"
                                                               class="btn btn-danger btn-sm"
                                                               onclick="return confirm('Disapprove this member?')">
                                                                 <i class="fas fa-times"></i> Disapprove
                                                            </a>

                                                        <?php else: ?>

                                                            <a href="?deceased=<?= $m['id']; ?>"
                                                               class="btn btn-danger btn-sm"
                                                               onclick="return confirm('Mark as deceased?')">
                                                                 <i class="fas fa-times"></i> Deceased
                                                             </a>

                                                        <?php endif; ?>

                                                    </td>

                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>
                </div>

                <!-- Upcoming Birthdays -->
                <?php if (count($upcomingBirthdays) > 0): ?>
                    <div class="row mt-4">
                        <div class="col-md-6">

                            <div class="card">

                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-birthday-cake"></i> Upcoming Birthdays
                                    </h3>
                                </div>

                                <div class="card-body" style="max-height: 400px; overflow-y: auto;">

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

                                </div>

                            </div>

                        </div>
                    </div>
                <?php endif; ?>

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
                                <a href="members.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-users"></i> Manage Members
                                </a>
                                <a href="../admin/homecells.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-map-marker-alt"></i> Manage Homecells
                                </a>
                                <a href="../admin/export-members.php?type=pdf&homecell_id=<?= $homecellId; ?>" class="btn btn-success mr-2 mb-2">
                                    <i class="fas fa-file-pdf"></i> Export PDF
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

<!-- Scripts -->
<script src="../assets/adminlte/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="../assets/adminlte/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>

</body>

</html>