<?php
/**
 * Navbar Component
 * Display top navigation bar with user info, notifications, and logout
 */

declare(strict_types=1);

require_once __DIR__ . '/notifications.php';

$notificationCount = 0;
$notificationItems = [];
$homecellId = null;
$role = (int) ($_SESSION['role_id'] ?? 0);
$userProfilePhoto = DEFAULT_PROFILE_PHOTO;

if ($role > 0) {
    if ($role === 3) {
        $h = $pdo->prepare("SELECT id FROM homecells WHERE pastor_id = ? LIMIT 1");
        $h->execute([$_SESSION['user_id'] ?? 0]);
        $homecellId = $h->fetchColumn() ?: null;
    }

    if (function_exists('getDashboardNotifications')) {
        $notifications = getDashboardNotifications($pdo, $role, $homecellId);
        $notificationCount = (int) ($notifications['total'] ?? 0);
    }

    // Fetch user profile photo
    try {
        $photoStmt = $pdo->prepare("SELECT profile_photo FROM members WHERE user_id = ? LIMIT 1");
        $photoStmt->execute([$_SESSION['user_id'] ?? 0]);
        $userProfilePhoto = $photoStmt->fetchColumn() ?: DEFAULT_PROFILE_PHOTO;
    } catch (Throwable $e) {
        $userProfilePhoto = DEFAULT_PROFILE_PHOTO;
    }
}

// For members show announcements; for admins/pastors show notifications table when available
if ($role > 0) {

    if ($role === 4) {
        try {
            $stmt = $pdo->prepare("SELECT id, title, published_at FROM announcements WHERE status = 'Published' AND audience IN ('All','Members') ORDER BY published_at DESC LIMIT 5");
            $stmt->execute();
            $notificationItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $notificationItems = [];
        }
    } else {
        // admins and pastors: use notifications table if exists
        try {
            $tableExists = false;
            $chk = $pdo->query("SHOW TABLES LIKE 'notifications'");
            if ($chk && $chk->fetchColumn()) {
                $tableExists = true;
            }

            if ($tableExists) {
                if ($role === 3) {
                    // homecell pastor: find homecell id for this user
                    $homecellId = null;
                    $h = $pdo->prepare("SELECT id FROM homecells WHERE pastor_id = ? LIMIT 1");
                    $h->execute([$_SESSION['user_id'] ?? 0]);
                    $homecellId = $h->fetchColumn();

                    $stmt = $pdo->prepare("SELECT id, title, message, created_at FROM notifications WHERE (role_id = 3 AND (homecell_id IS NULL OR homecell_id = ?)) OR role_id = 1 ORDER BY created_at DESC LIMIT 5");
                    $stmt->execute([$homecellId]);
                } else {
                    // Admins and others see role-specific and global notifications
                    $stmt = $pdo->prepare("SELECT id, title, message, created_at FROM notifications WHERE role_id = ? OR role_id IS NULL ORDER BY created_at DESC LIMIT 5");
                    $stmt->execute([$role]);
                }

                $notificationItems = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                // update unread count from notifications table
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE is_read = 0 AND ((role_id = ? OR role_id IS NULL) OR homecell_id = ?) ");
                $countStmt->execute([$role, $homecellId]);
                $notificationCount = (int) $countStmt->fetchColumn();
            }
        } catch (Throwable $e) {
            // fall back to dashboard counts
        }
    }
}

// All roles link to their own member profile
$profileLink = APP_URL . '/member/profile.php';
$profileLinkLabel = 'My Profile';
?>

<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light" style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 50%, #3b82f6 100%); box-shadow: 0 4px 20px rgba(30, 58, 138, 0.4); border-bottom: none;">

    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" title="Toggle sidebar" style="color: #ffffff;">
                <i class="fas fa-bars" style="color: #ffffff; font-size: 18px;"></i>
            </a>
        </li>
    </ul>

    <!-- Center brand/title -->
    <div class="navbar-text mx-auto">
        <strong style="color: #ffffff; font-size: 18px; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.2); letter-spacing: 0.5px;"><?= APP_NAME; ?></strong>
    </div>

    <ul class="navbar-nav ml-auto">
        
        <!-- Fullscreen Toggle -->
        <li class="nav-item">
            <a class="nav-link" href="#" id="fullscreen-toggle" title="Toggle Fullscreen" style="color: #ffffff; cursor: pointer;">
                <i class="fas fa-expand" style="color: #ffffff; font-size: 18px;"></i>
            </a>
        </li>

        <!-- Language Switcher -->
        <li class="nav-item">
            <div style="display: inline-block; padding: 0.5rem;">
                <?php require_once __DIR__ . '/language-switcher.php'; ?>
            </div>
        </li>

        <!-- Notifications Dropdown -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#" title="<?php _e('notifications'); ?>" style="color: #ffffff;">
                <i class="far fa-bell" style="color: #ffffff; font-size: 18px;"></i>
                <span class="badge badge-warning navbar-badge" id="notification-count" style="background-color: #f59e0b; color: #000; font-weight: 700;"><?= $notificationCount; ?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-right" style="min-width: 300px; width: auto; max-width: 100%; word-wrap: break-word; border: none; box-shadow: 0 10px 40px rgba(0,0,0,0.2); border-radius: 8px; margin-top: 8px;">
                <div style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%); padding: 12px 16px; border-radius: 8px 8px 0 0;">
                    <span class="dropdown-header" style="color: #ffffff; font-weight: 600; font-size: 14px;"><?php _e('notifications'); ?></span>
                </div>
                <div class="dropdown-divider" style="margin: 0;"></div>
                <div id="notifications-list" style="max-height: 300px; overflow-y: auto;">
                    <?php if (!empty($notificationItems)): ?>
                        <?php foreach ($notificationItems as $item): ?>
                            <?php
                                $hasPublishedAt = isset($item['published_at']) && $item['published_at'];
                                $link = $item['link'] ?? ($hasPublishedAt ? '#' : '#');
                                $title = $item['title'] ?? ($item['message'] ?? 'Notification');
                                $created = $item['created_at'] ?? $item['published_at'] ?? date('Y-m-d H:i:s');
                            ?>
                            <a href="<?= e((string)$link); ?>" class="dropdown-item notify-link" data-id="<?= e((string)($item['id'] ?? '')); ?>" style="padding: 10px 16px; border-bottom: 1px solid #f0f0f0;">
                                <i class="fas fa-bullhorn text-info" style="margin-right: 8px;"></i>
                                <span style="color: #1e3a8a; font-weight: 500;"><?= e($title); ?></span>
                                <span class="float-right text-muted" style="font-size: 11px;"><?= date('d/m/Y', strtotime($created)); ?></span>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <a href="#" class="dropdown-item" style="padding: 12px 16px;">
                            <i class="fas fa-check-circle text-success" style="margin-right: 8px;"></i> <?php _e('no_notifications'); ?>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="dropdown-divider" style="margin: 0;"></div>
                <a href="#" class="dropdown-item dropdown-footer" style="padding: 10px 16px; text-align: center; color: #1e3a8a; font-weight: 600;"><?php _e('view'); ?> <?php _e('notifications'); ?></a>
            </div>
        </li>

        <!-- User Account Dropdown -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false" title="<?php _e('profile'); ?>" style="color: #ffffff;">
                <?php if ($userProfilePhoto && $userProfilePhoto !== DEFAULT_PROFILE_PHOTO && file_exists(__DIR__ . '/../uploads/members/' . $userProfilePhoto)): ?>
                    <img src="<?= APP_URL; ?>/uploads/members/<?= e($userProfilePhoto); ?>"
                         class="img-circle elevation-2"
                         style="width: 32px; height: 32px; object-fit: cover; border: 2px solid #ffffff; box-shadow: 0 2px 8px rgba(0,0,0,0.2);"
                         alt="Profile">
                <?php else: ?>
                    <div class="img-circle elevation-2"
                         style="width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%); display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                        <i class="fas fa-user" style="color: #ffffff; font-size: 14px;"></i>
                    </div>
                <?php endif; ?>
            </a>
            <div class="dropdown-menu dropdown-menu-right" style="border: none; box-shadow: 0 10px 40px rgba(0,0,0,0.2); border-radius: 8px; margin-top: 8px; min-width: 220px;">
                <div style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 12px 16px; border-radius: 8px 8px 0 0;">
                    <span class="dropdown-header" style="color: #1e3a8a; font-weight: 700; font-size: 14px; padding: 0;">
                        <i class="fas fa-user-circle" style="margin-right: 6px;"></i><?= e($_SESSION['full_name'] ?? $_SESSION['user_name'] ?? 'User'); ?>
                    </span>
                    <small style="color: #6c757d; font-size: 11px; display: block; margin-top: 2px;">
                        <?php
                            $roleNames = [1 => 'Super Admin', 2 => 'Church Pastor', 3 => 'Homecell Pastor', 4 => 'Member'];
                            echo e($roleNames[$role] ?? 'User');
                        ?>
                    </small>
                </div>
                <div class="dropdown-divider" style="margin: 0;"></div>
                <a href="<?= e($profileLink); ?>" class="dropdown-item" style="padding: 10px 16px; color: #1e3a8a; font-weight: 500;">
                    <i class="fas fa-user" style="width: 20px; text-align: center; margin-right: 8px; color: #3b82f6;"></i> <?= e($profileLinkLabel); ?>
                </a>
                <?php if ($role !== 4): ?>
                <a href="<?= APP_URL; ?>/member/dashboard.php" class="dropdown-item" style="padding: 10px 16px; color: #1e3a8a; font-weight: 500;">
                    <i class="fas fa-user-circle" style="width: 20px; text-align: center; margin-right: 8px; color: #10b981;"></i> My Member Dashboard
                </a>
                <?php endif; ?>
                <a href="<?= APP_URL; ?>/auth/logout.php" class="dropdown-item" style="padding: 10px 16px; color: #dc2626; font-weight: 500;">
                    <i class="fas fa-sign-out-alt" style="width: 20px; text-align: center; margin-right: 8px;"></i> <?php _e('logout'); ?>
                </a>
            </div>
        </li>

    </ul>

</nav>
<!-- /.navbar -->

<script>
document.addEventListener('DOMContentLoaded', function(){
    var badge = document.getElementById('notification-count');

    function clearBadge() {
        if (!badge) return;
        badge.textContent = '0';
        badge.style.display = 'none';
    }

    document.querySelectorAll('.notify-link').forEach(function(el){
        el.addEventListener('click', function(evt){
            var id = this.dataset.id;
            if (!id) return;
            evt.preventDefault();
            var self = this;
            fetch('<?= APP_URL; ?>/includes/mark-notification-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + encodeURIComponent(id)
            }).then(function(){
                clearBadge();
                // Remove the notification from the list with a fade effect
                self.style.transition = 'opacity 0.3s';
                self.style.opacity = '0';
                setTimeout(function() {
                    self.remove();
                }, 300);
            }).catch(function(){
                clearBadge();
            });
        });
    });

    var notificationBadge = document.getElementById('notification-count');
    if (notificationBadge) {
        var notificationDropdown = notificationBadge.closest('a[data-toggle="dropdown"]');
        if (notificationDropdown) {
            notificationDropdown.addEventListener('click', function(){
                fetch('<?= APP_URL; ?>/includes/mark-all-notifications-read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
                }).then(function(){
                    clearBadge();
                }).catch(function(){
                    clearBadge();
                });
            });
        }
    }

    // Fullscreen toggle
    var fullscreenToggle = document.getElementById('fullscreen-toggle');
    if (fullscreenToggle) {
        fullscreenToggle.addEventListener('click', function(e) {
            e.preventDefault();
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(function(){});
                this.querySelector('i').classList.remove('fa-expand');
                this.querySelector('i').classList.add('fa-compress');
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
                this.querySelector('i').classList.remove('fa-compress');
                this.querySelector('i').classList.add('fa-expand');
            }
        });
    }

    // Update fullscreen icon on change
    document.addEventListener('fullscreenchange', function() {
        var icon = document.querySelector('#fullscreen-toggle i');
        if (icon) {
            if (document.fullscreenElement) {
                icon.classList.remove('fa-expand');
                icon.classList.add('fa-compress');
            } else {
                icon.classList.remove('fa-compress');
                icon.classList.add('fa-expand');
            }
        }
    });
});
</script>
