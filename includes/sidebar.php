<?php
/**
 * Sidebar Component
 * Dynamic sidebar based on user role
 */

declare(strict_types=1);

$roleId = (int) ($_SESSION['role_id'] ?? 0);
$userId = (int) ($_SESSION['user_id'] ?? 0);

// Default display values
$profilePhotoUrl = APP_URL . '/assets/images/default-user.png';
$displayName = trim((string) ($_SESSION['full_name'] ?? $_SESSION['user_name'] ?? ''));
$sessionProfilePhoto = trim((string) ($_SESSION['profile_photo'] ?? ''));
if ($sessionProfilePhoto !== '') {
    $profilePhotoUrl = APP_URL . '/uploads/members/' . ltrim($sessionProfilePhoto, '/');
}

// Try to read user/member profile photo when PDO is available
if ($userId > 0 && isset($pdo) && $pdo instanceof PDO) {
    try {
        // Prefer member profile photo by user_id
        $stmt = $pdo->prepare("SELECT m.profile_photo, COALESCE(u.full_name, m.full_name) AS name FROM members m LEFT JOIN users u ON u.id = m.user_id WHERE m.user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $ro = $stmt->fetch(PDO::FETCH_ASSOC);

        // If not found by user_id, try matching by email (for admin/pastor/homecell accounts without members record)
        if (!$ro) {
            $userEmail = $pdo->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
            $userEmail->execute([$userId]);
            $email = $userEmail->fetchColumn();
            if ($email) {
                $stmt = $pdo->prepare("SELECT profile_photo, full_name AS name FROM members WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $ro = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }

        if ($ro) {
            if (!empty($ro['profile_photo']) && $sessionProfilePhoto === '') {
                $profilePhotoUrl = APP_URL . '/uploads/members/' . $ro['profile_photo'];
            }
            if (!empty($ro['name']) && $displayName === '') {
                $displayName = $ro['name'];
            }
        } else {
            // Fallback to users table (no profile_photo column in users)
            $u = $pdo->prepare("SELECT full_name FROM users WHERE id = ? LIMIT 1");
            $u->execute([$userId]);
            $uro = $u->fetch(PDO::FETCH_ASSOC) ?: [];
            if (!empty($uro['full_name']) && $displayName === '') {
                $displayName = $uro['full_name'];
            }
        }
    } catch (Exception $e) {
        // ignore DB errors and use defaults
    }
}
?>

<!-- Enable AdminLTE sidebar collapse (pushmenu requires the sidebar-mini body class) -->
<script>
    document.body.classList.add('sidebar-mini');
</script>

<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary">
    
    <!-- Brand Logo -->
    <?php
        $dashboardUrl = APP_URL . '/';
        switch ($roleId) {
            case 1:
                $dashboardUrl = APP_URL . '/admin/dashboard.php';
                break;
            case 2:
                $dashboardUrl = APP_URL . '/pastor/dashboard.php';
                break;
            case 3:
                $dashboardUrl = APP_URL . '/homecell/dashboard.php';
                break;
            case 4:
                $dashboardUrl = APP_URL . '/member/dashboard.php';
                break;
        }
    ?>
    <div class="brand-link-wrapper" style="position: relative; background-color: #1e3a8a;">
        <a href="<?= e($dashboardUrl); ?>" class="brand-link" style="color: white; display: inline-flex; align-items: center; width: 100%; padding: 0.75rem 1rem;">
            <i class="fas fa-church" style="color: #93c5fd; margin-right: 0.5rem;"></i>
            <span class="brand-text font-weight-light" style="color: white;">ZAG-CMMS</span>
        </a>
    </div>

    <!-- Sidebar Menu -->
    <div class="sidebar">
        
        <!-- User Panel -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="<?= e($profilePhotoUrl); ?>" class="img-circle elevation-2" alt="User Image" style="border: 2px solid #93c5fd; width:48px; height:48px; object-fit:cover;">
            </div>
            <div class="info">
                <a href="#" class="d-block" style="color: white;">
                    <?= e($displayName ?: 'User'); ?>
                </a>
                <span style="font-size: 11px; color: #93c5fd;">
                    <?php
                    $roles = [1 => 'Admin', 2 => 'Pastor', 3 => 'Homecell Pastor', 4 => 'Member'];
                    echo $roles[$roleId] ?? 'User';
                    ?>
                </span>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                
                <!-- ADMIN MENU (Role ID: 1) -->
                <?php if ($roleId === 1): ?>
                    
                    <li class="nav-item">
                        <a href="../admin/dashboard.php" class="nav-link">
                            <i class="nav-icon fas fa-tachometer-alt" style="color: #93c5fd;"></i>
                            <p><?= _e('dashboard'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/members.php" class="nav-link">
                            <i class="nav-icon fas fa-users" style="color: #93c5fd;"></i>
                            <p><?= _e('members'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/ministries.php" class="nav-link">
                            <i class="nav-icon fas fa-cross" style="color: #93c5fd;"></i>
                            <p><?= _e('ministries'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/positions.php" class="nav-link">
                            <i class="nav-icon fas fa-briefcase" style="color: #93c5fd;"></i>
                            <p><?= _e('positions'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/families.php" class="nav-link">
                            <i class="nav-icon fas fa-users" style="color: #93c5fd;"></i>
                            <p><?= _e('families'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/homecells.php" class="nav-link">
                            <i class="nav-icon fas fa-map-marker-alt" style="color: #93c5fd;"></i>
                            <p><?= _e('homecells'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/audit-log.php" class="nav-link">
                            <i class="nav-icon fas fa-clipboard-list" style="color: #93c5fd;"></i>
                            <p><?= _e('audit_logs'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/online-users.php" class="nav-link">
                            <i class="nav-icon fas fa-user-check" style="color: #10b981;"></i>
                            <p><?= _e('currently_online'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/users.php" class="nav-link">
                            <i class="nav-icon fas fa-user-shield" style="color: #93c5fd;"></i>
                            <p><?= _e('users'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/export-members.php" class="nav-link">
                            <i class="nav-icon fas fa-file-export" style="color: #93c5fd;"></i>
                            <p><?= _e('export_members'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/transfer-member.php" class="nav-link">
                            <i class="nav-icon fas fa-exchange-alt" style="color: #93c5fd;"></i>
                            <p><?= _e('transfer_member'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/disapproved-members.php" class="nav-link">
                            <i class="nav-icon fas fa-ban" style="color: #93c5fd;"></i>
                            <p><?= _e('disapproved_members'); ?></p>
                        </a>
                    </li>

                <!-- PASTOR MENU (Role ID: 2) -->
                <?php elseif ($roleId === 2): ?>
                    
                    <li class="nav-item">
                        <a href="../pastor/dashboard.php" class="nav-link">
                            <i class="nav-icon fas fa-tachometer-alt" style="color: #93c5fd;"></i>
                            <p><?= _e('dashboard'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../pastor/members.php" class="nav-link">
                            <i class="nav-icon fas fa-users" style="color: #93c5fd;"></i>
                            <p><?= _e('members'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../pastor/reports.php" class="nav-link">
                            <i class="nav-icon fas fa-chart-bar" style="color: #93c5fd;"></i>
                            <p><?= _e('reports'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/export-members.php" class="nav-link">
                            <i class="nav-icon fas fa-file-export" style="color: #93c5fd;"></i>
                            <p><?= _e('export_members'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/disapproved-members.php" class="nav-link">
                            <i class="nav-icon fas fa-ban" style="color: #93c5fd;"></i>
                            <p><?= _e('disapproved_members'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/audit-log.php" class="nav-link">
                            <i class="nav-icon fas fa-clipboard-list" style="color: #93c5fd;"></i>
                            <p><?= _e('audit_logs'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/online-users.php" class="nav-link">
                            <i class="nav-icon fas fa-user-check" style="color: #10b981;"></i>
                            <p><?= _e('currently_online'); ?></p>
                        </a>
                    </li>

                <!-- HOMECELL PASTOR MENU (Role ID: 3) -->
                <?php elseif ($roleId === 3): ?>
                    
                    <li class="nav-item">
                        <a href="../homecell/dashboard.php" class="nav-link">
                            <i class="nav-icon fas fa-tachometer-alt" style="color: #93c5fd;"></i>
                            <p><?= _e('dashboard'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../homecell/members.php" class="nav-link">
                            <i class="nav-icon fas fa-users" style="color: #93c5fd;"></i>
                            <p><?= _e('members'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../homecell/approvals.php" class="nav-link">
                            <i class="nav-icon fas fa-check-circle" style="color: #93c5fd;"></i>
                            <p><?= _e('approvals'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/disapproved-members.php" class="nav-link">
                            <i class="nav-icon fas fa-ban" style="color: #93c5fd;"></i>
                            <p><?= _e('disapproved_members'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../homecell/transfers.php" class="nav-link">
                            <i class="nav-icon fas fa-exchange-alt" style="color: #93c5fd;"></i>
                            <p><?= _e('transfers'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../admin/export-members.php" class="nav-link">
                            <i class="nav-icon fas fa-file-export" style="color: #93c5fd;"></i>
                            <p><?= _e('export_members'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../homecell/audit-log.php" class="nav-link">
                            <i class="nav-icon fas fa-clipboard-list" style="color: #93c5fd;"></i>
                            <p><?= _e('audit_logs'); ?></p>
                        </a>
                    </li>

                <!-- MEMBER MENU (Role ID: 4) -->
                <?php elseif ($roleId === 4): ?>
                    
                    <li class="nav-item">
                        <a href="../member/dashboard.php" class="nav-link">
                            <i class="nav-icon fas fa-tachometer-alt" style="color: #93c5fd;"></i>
                            <p><?= _e('dashboard'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../member/profile.php" class="nav-link">
                            <i class="nav-icon fas fa-user" style="color: #93c5fd;"></i>
                            <p><?= _e('profile'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../member/membership-status.php" class="nav-link">
                            <i class="nav-icon fas fa-id-card" style="color: #93c5fd;"></i>
                            <p><?= _e('membership_status'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../member/families.php" class="nav-link">
                            <i class="nav-icon fas fa-users" style="color: #93c5fd;"></i>
                            <p><?= _e('my_families'); ?></p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../member/audit-log.php" class="nav-link">
                            <i class="nav-icon fas fa-history" style="color: #93c5fd;"></i>
                            <p><?= _e('my_activity_log'); ?></p>
                        </a>
                    </li>

                <?php endif; ?>

                <!-- COMMON MENU ITEMS -->
                <li class="nav-divider mt-2"></li>
                
                <li class="nav-item">
                    <a href="../member/dashboard.php" class="nav-link" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; border-radius: 5px; margin-top: 10px;">
                        <i class="nav-icon fas fa-user-circle" style="color: #ffffff;"></i>
                        <p><?= _e('my_member_dashboard'); ?></p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= APP_URL; ?>/auth/logout.php" class="nav-link text-danger" style="border-radius: 5px; margin-top: 10px;">
                        <i class="nav-icon fas fa-sign-out-alt" style="color: #93c5fd;"></i>
                        <p><?= _e('logout'); ?></p>
                    </a>
                </li>

            </ul>
        </nav>

    </div>

</aside>

<style>
/* Custom sidebar colors - using AdminLTE skin classes for compatibility */
.sidebar-dark-primary {
    background-color: #1e3a8a;
}

.sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link {
    color: #e5e7eb;
}

.sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link:hover {
    background-color: #1e40af;
    color: #93c5fd;
}

.sidebar-dark-primary .nav-sidebar > .nav-item.menu-open > .nav-link,
.sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active {
    background-color: #1e40af;
    color: #93c5fd;
}

.brand-link {
    background-color: #1e3a8a !important;
}

.user-panel .info a {
    color: #e5e7eb;
}

/* Mobile sidebar adjustments - compatible with AdminLTE pushmenu */
@media (max-width: 767.98px) {
    .main-sidebar {
        width: 250px;
    }

    .brand-link {
        text-align: left;
        padding-right: 3rem;
    }

    .sidebar .user-panel {
        flex-wrap: wrap;
        gap: 0.5rem;
        align-items: center;
    }

    .sidebar .user-panel .image {
        flex: 0 0 auto;
    }

    .sidebar .user-panel .image img {
        width: 40px;
        height: 40px;
    }

    .sidebar .user-panel .info {
        min-width: 0;
        width: calc(100% - 56px);
    }

    .sidebar-dark-primary .nav-sidebar .nav-link {
        white-space: normal;
        padding-left: 0.9rem;
        padding-right: 0.9rem;
    }

    .sidebar-dark-primary .nav-sidebar .nav-link .nav-icon {
        min-width: 35px;
        text-align: center;
    }
}
</style>