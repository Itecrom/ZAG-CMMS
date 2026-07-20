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

$roleNames = [1 => 'Super Admin', 2 => 'Church Pastor', 3 => 'Homecell Pastor', 4 => 'Member'];

// Get online users (active within last 15 minutes)
$onlineUsers = getOnlineUsers($pdo, 15);

// Get total online count
$onlineCount = count($onlineUsers);

// Get total users count
$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Active'")->fetchColumn();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Users | ZAG-CMMS</title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
    <style>
        :root {
            --royal-blue: #1e3a8a;
            --royal-blue-light: #3b82f6;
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
        .online-indicator {
            width: 10px;
            height: 10px;
            background-color: #10b981;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        .user-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .user-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body class="hold-transition">
<div class="wrapper">
    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">
        <h3><i class="fas fa-users"></i> Who's Online</h3>
        <p class="text-muted">Users currently active in the system (last 15 minutes)</p>

        <!-- Stats -->
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="info-box bg-success">
                    <span class="info-box-icon"><i class="fas fa-user-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text"><?= _e('currently_online'); ?></span>
                        <span class="info-box-number"><?= $onlineCount; ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-info">
                    <span class="info-box-icon"><i class="fas fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text"><?= _e('total_active_users'); ?></span>
                        <span class="info-box-number"><?= $totalUsers; ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-royal">
                    <span class="info-box-icon"><i class="fas fa-chart-line"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text"><?= _e('online_rate'); ?></span>
                        <span class="info-box-number"><?= $totalUsers > 0 ? round(($onlineCount / $totalUsers) * 100) : 0; ?>%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Online Users List -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><?= _e('active_users'); ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($onlineUsers)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <?= _e('no_users_online'); ?>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($onlineUsers as $user): ?>
                            <div class="col-md-4 col-sm-6 mb-3">
                                <div class="card user-card">
                                    <div class="card-body text-center">
                                        <?php
                                            $photo = !empty($user['profile_photo']) && file_exists(__DIR__ . '/../uploads/members/' . $user['profile_photo'])
                                                ? APP_URL . '/uploads/members/' . $user['profile_photo']
                                                : APP_URL . '/assets/images/default-user.png';
                                        ?>
                                        <img src="<?= e($photo); ?>" 
                                             class="img-circle elevation-2 mb-2" 
                                             style="width: 60px; height: 60px; object-fit: cover; border: 3px solid #10b981;"
                                             alt="Profile">
                                        <h6 class="mt-2"><?= e($user['full_name']); ?></h6>
                                        <p class="text-muted mb-1">
                                            <span class="online-indicator"></span>
                                            <small><?= _e('currently_online'); ?></small>
                                        </p>
                                        <span class="badge badge-info"><?= e($roleNames[$user['role_id']] ?? 'User'); ?></span>
                                        <?php if (!empty($user['member_number'])): ?>
                                            <br><small class="text-muted"><?= e($user['member_number']); ?></small>
                                        <?php endif; ?>
                                        <br><small class="text-muted">
                                            <?= _e('last_active'); ?>: <?= date('H:i', strtotime($user['last_activity'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</div>
</body>
</html>
