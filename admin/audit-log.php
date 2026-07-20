<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/languages.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/analytics.php';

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

$roleId = (int) $_SESSION['role_id'];
$userId = (int) $_SESSION['user_id'];
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$search = trim($_GET['search'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');

$result = getAuditLogs($pdo, $roleId, $userId, $page, $perPage, $search);

$logs = $result['logs'];
$total = $result['total'];
$pages = $result['pages'];

// Get unique actions for filter
$actions = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action ASC");
    $actions = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $actions = [];
}

// Build pagination
$pagination = [];
for ($i = 1; $i <= $pages; $i++) {
    $pagination[] = $i;
}

$flash = getFlashMessage();
$csrf = generateCsrfToken();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Logs | ZAG-CMMS</title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>
<body class="hold-transition">
<div class="wrapper">
    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">
        <h3><i class="fas fa-clipboard-list"></i> <?= _e('system_audit_logs'); ?></h3>
        <p class="text-muted"><?= _e('complete_record'); ?></p>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" class="row">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="<?= _e('search_by_user_action_description'); ?>" value="<?= e($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="action" class="form-control">
                            <option value=""><?= _e('all_actions'); ?></option>
                            <?php foreach ($actions as $a): ?>
                                <option value="<?= e($a); ?>" <?= ($actionFilter === $a) ? 'selected' : ''; ?>><?= e($a); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-search"></i> <?= _e('filter'); ?>
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="audit-log.php" class="btn btn-secondary btn-block"><?= _e('reset'); ?></a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Stats -->
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="info-box bg-royal">
                    <span class="info-box-icon"><i class="fas fa-list"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text"><?= _e('total_records'); ?></span>
                        <span class="info-box-number"><?= number_format($total); ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-info">
                    <span class="info-box-icon"><i class="fas fa-file-alt"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text"><?= _e('unique_actions'); ?></span>
                        <span class="info-box-number"><?= count($actions); ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box bg-success">
                    <span class="info-box-icon"><i class="fas fa-clock"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text"><?= _e('showing_page'); ?></span>
                        <span class="info-box-number"><?= $page; ?> <?= _e('of'); ?> <?= $pages; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Audit Logs Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><?= _e('activity_log'); ?></h5>
            </div>
            <div class="card-body table-responsive">
                <?php if (empty($logs)): ?>
                    <p class="text-muted"><?= _e('no_audit_records'); ?></p>
                <?php else: ?>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th><?= _e('id_header'); ?></th>
                                <th><?= _e('date_time_header'); ?></th>
                                <th><?= _e('user_header'); ?></th>
                                <th><?= _e('member_number'); ?></th>
                                <th><?= _e('action_header'); ?></th>
                                <th><?= _e('description_header'); ?></th>
                                <th><?= _e('ip_address_header'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?= (int) $log['id']; ?></td>
                                    <td><?= date('d M Y H:i:s', strtotime($log['created_at'])); ?></td>
                                    <td><?= e($log['user_name'] ?? 'System'); ?></td>
                                    <td><?= e($log['member_number'] ?? '-'); ?></td>
                                    <td><span class="badge badge-royal"><?= e($log['action']); ?></span></td>
                                    <td><?= e($log['description']); ?></td>
                                    <td><code><?= e($log['ip_address'] ?? 'N/A'); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ($pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page - 1; ?>&search=<?= urlencode($search); ?>&action=<?= urlencode($actionFilter); ?>"><?= _e('previous'); ?></a>
                                    </li>
                                <?php endif; ?>

                                <?php foreach ($pagination as $p): ?>
                                    <li class="page-item <?= $p === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?= $p; ?>&search=<?= urlencode($search); ?>&action=<?= urlencode($actionFilter); ?>"><?= $p; ?></a>
                                    </li>
                                <?php endforeach; ?>

                                <?php if ($page < $pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page + 1; ?>&search=<?= urlencode($search); ?>&action=<?= urlencode($actionFilter); ?>"><?= _e('next'); ?></a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</div>

</body>
</html>
