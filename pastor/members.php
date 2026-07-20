<?php

declare(strict_types=1);

require_once '../includes/init.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

if ((int) $_SESSION['role_id'] !== 2) {
    die('Access denied. Church pastors only.');
}

/*
|--------------------------------------------------------------------------
| HANDLE DISAPPROVE ACTION
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'disapprove') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $mid = (int) ($_POST['member_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));

    if ($mid > 0) {
        if (disapproveMember($pdo, $mid, $reason, (int) $_SESSION['user_id'])) {
            $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)")
                ->execute([(int) $_SESSION['user_id'], 'DISAPPROVE_MEMBER', "Disapproved member ID {$mid}"]);
            setFlashMessage('warning', 'Member disapproved and moved to the disapproved list.');
        } else {
            setFlashMessage('danger', 'A reason is required to disapprove a member.');
        }
    }

    redirect('members.php');
}

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$homecellId = (int) ($_GET['homecell_id'] ?? 0);

$ministryDirect = false;
$memberMinistryRelationEnabled = false;

try {
    $ministryDirect = columnExists($pdo, 'members', 'ministry_id');
    $memberMinistryRelationEnabled = tableExists($pdo, 'member_ministries') && tableExists($pdo, 'ministries');
    if ($memberMinistryRelationEnabled) {
        $ministryDirect = false;
    }
} catch (Exception $e) {
    // ignore and fall back gracefully
}

$sql = "
    SELECT 
        m.id,
        m.member_number,
        m.full_name,
        m.gender,
        m.status,
        m.created_at,
        h.homecell_name,
        u.email AS user_email,
        u.phone AS user_phone";

if ($memberMinistryRelationEnabled) {
    $sql .= ", (
            SELECT GROUP_CONCAT(min.ministry_name SEPARATOR ', ')
            FROM member_ministries mm
            JOIN ministries min ON min.id = mm.ministry_id
            WHERE mm.member_id = m.id
        ) AS ministry_name";
} elseif ($ministryDirect) {
    $sql .= ", min.ministry_name AS ministry_name";
} else {
    $sql .= ", NULL AS ministry_name";
}

$sql .= "
    FROM members m
    LEFT JOIN users u ON u.id = m.user_id
    LEFT JOIN homecells h ON h.id = m.homecell_id";

if ($ministryDirect) {
    $sql .= "\n    LEFT JOIN ministries min ON min.id = m.ministry_id";
}

$sql .= "\n    WHERE 1=1";

$params = [];

if ($search !== '') {
    $sql .= "\n    AND (m.full_name LIKE ? OR m.member_number LIKE ? OR u.email LIKE ? OR u.phone LIKE ? )";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status !== '') {
    $sql .= "\n    AND m.status = ?";
    $params[] = $status;
}

if ($homecellId > 0) {
    $sql .= "\n    AND m.homecell_id = ?";
    $params[] = $homecellId;
}

$sql .= "\n    ORDER BY m.full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

$homecells = $pdo->query("SELECT id, homecell_name FROM homecells ORDER BY homecell_name")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pastor Members | <?= APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>
<body class="hold-transition">
<div class="wrapper">
    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Church Members</h1>
                        <p class="text-muted">View and search all members across the church.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <form method="GET" class="form-inline">
                            <div class="form-group mr-2 mb-2">
                                <input type="text" name="search" class="form-control" placeholder="Search members..." value="<?= e($search); ?>">
                            </div>
                            <div class="form-group mr-2 mb-2">
                                <select name="status" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="Active" <?= $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="Pending" <?= $status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Transferred" <?= $status === 'Transferred' ? 'selected' : ''; ?>>Transferred</option>
                                    <option value="Deceased" <?= $status === 'Deceased' ? 'selected' : ''; ?>>Deceased</option>
                                </select>
                            </div>
                            <div class="form-group mr-2 mb-2">
                                <select name="homecell_id" class="form-control">
                                    <option value="">All Homecells</option>
                                    <?php foreach ($homecells as $h): ?>
                                        <option value="<?= e((string) $h['id']); ?>" <?= $homecellId === (int) $h['id'] ? 'selected' : ''; ?>><?= e($h['homecell_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary mb-2"><i class="fas fa-search"></i> Filter</button>
                        </form>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>Member #</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Homecell</th>
                                    <th>Ministry</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($members)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No members found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($members as $member): ?>
                                        <tr>
                                            <td><?= e($member['member_number'] ?? '-'); ?></td>
                                            <td><?= e($member['full_name'] ?? '-'); ?></td>
                                            <td><?= e($member['user_email'] ?? '-'); ?></td>
                                            <td><?= e($member['user_phone'] ?? '-'); ?></td>
                                            <td><?= e($member['homecell_name'] ?? '-'); ?></td>
                                            <td><?= e($member['ministry_name'] ?? '-'); ?></td>
                                            <td>
                                                <span class="badge badge-<?= $member['status'] === 'Active' ? 'success' : ($member['status'] === 'Pending' ? 'warning' : 'secondary'); ?>">
                                                    <?= e($member['status'] ?? '-'); ?>
                                                </span>
                                            </td>
                                            <td><?= e(isset($member['created_at']) ? date('d M Y', strtotime($member['created_at'])) : '-'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</div>
<?php require_once '../includes/disapprove-modal.php'; ?>

<?php require_once '../includes/footer.php'; ?>
