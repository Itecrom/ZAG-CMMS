<?php

declare(strict_types=1);

require_once '../includes/init.php';
require_once '../includes/analytics.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (HOMECELL PASTOR ONLY)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

if ((int)$_SESSION['role_id'] !== 3) {
    die("Access denied. Homecell Pastors only.");
}

$userId = (int) $_SESSION['user_id'];
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$search = trim($_GET['search'] ?? '');

// Get the pastor's homecell
$hcStmt = $pdo->prepare("SELECT id, homecell_name FROM homecells WHERE pastor_id = ? LIMIT 1");
$hcStmt->execute([$userId]);
$homecell = $hcStmt->fetch(PDO::FETCH_ASSOC);

if (!$homecell) {
    die("No homecell assigned to this pastor.");
}

$homecellId = (int) $homecell['id'];

// Get audit logs for members in this homecell
$where = ['m.homecell_id = ?'];
$params = [$homecellId];

if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR al.action LIKE ? OR al.description LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$whereClause = implode(' AND ', $where);

// Get total count
$countSql = "
    SELECT COUNT(*) 
    FROM audit_logs al
    LEFT JOIN users u ON u.id = al.user_id
    LEFT JOIN members m ON m.user_id = al.user_id
    WHERE {$whereClause}
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = (int) ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

// Get logs
$sql = "
    SELECT 
        al.id,
        al.user_id,
        al.action,
        al.description,
        al.ip_address,
        al.created_at,
        u.full_name as user_name,
        m.member_number,
        m.full_name as member_name
    FROM audit_logs al
    LEFT JOIN users u ON u.id = al.user_id
    LEFT JOIN members m ON m.user_id = al.user_id
    WHERE {$whereClause}
    ORDER BY al.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build pagination
$pagination = [];
for ($i = 1; $i <= $pages; $i++) {
    $pagination[] = $i;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homecell Audit Log | <?= APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>
<body class="hold-transition">
<div class="wrapper">
    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">
        <h3><i class="fas fa-history"></i> Homecell Activity Log</h3>
        <p class="text-muted">Track activities for members in <strong><?= e($homecell['homecell_name']); ?></strong>.</p>

        <!-- Search -->
        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" class="form-inline">
                    <input type="text" name="search" class="form-control mr-2" placeholder="Search activities..." value="<?= e($search); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if ($search !== ''): ?>
                        <a href="audit-log.php" class="btn btn-secondary ml-2">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Audit Logs -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Activity History (<?= number_format($total); ?> records)</h5>
            </div>
            <div class="card-body table-responsive">
                <?php if (empty($logs)): ?>
                    <p class="text-muted">No activity records found.</p>
                <?php else: ?>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Member</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?= date('d M Y H:i', strtotime($log['created_at'])); ?></td>
                                    <td>
                                        <strong><?= e($log['member_name'] ?? $log['user_name'] ?? 'Unknown'); ?></strong>
                                        <?php if (!empty($log['member_number'])): ?>
                                            <br><small class="text-muted"><?= e($log['member_number']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge badge-royal"><?= e($log['action']); ?></span></td>
                                    <td><?= e($log['description']); ?></td>
                                    <td><?= e($log['ip_address'] ?? 'N/A'); ?></td>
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
                                        <a class="page-link" href="?page=<?= $page - 1; ?>&search=<?= urlencode($search); ?>">Previous</a>
                                    </li>
                                <?php endif; ?>

                                <?php foreach ($pagination as $p): ?>
                                    <li class="page-item <?= $p === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?= $p; ?>&search=<?= urlencode($search); ?>"><?= $p; ?></a>
                                    </li>
                                <?php endforeach; ?>

                                <?php if ($page < $pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page + 1; ?>&search=<?= urlencode($search); ?>">Next</a>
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

<?php require_once '../includes/footer.php'; ?>
