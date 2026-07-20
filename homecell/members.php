<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

if ((int) $_SESSION['role_id'] !== 3) {
    die('Access denied. Homecell Pastors only.');
}

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT id, homecell_name FROM homecells WHERE pastor_id = ? LIMIT 1");
$stmt->execute([$userId]);
$homecell = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$homecell) {
    die('No homecell has been assigned to your account.');
}

$homecellId = (int) $homecell['id'];
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT m.id, m.member_number, m.full_name, COALESCE(m.phone, u.phone) AS phone, m.gender, m.marital_status, m.status, m.created_at
    FROM members m
    LEFT JOIN users u ON u.id = m.user_id
    WHERE m.homecell_id = ?
";
$params = [$homecellId];

if ($search !== '') {
    $sql .= "
        AND (
            m.full_name LIKE ?
            OR m.member_number LIKE ?
        )
    ";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$sql .= " ORDER BY m.full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homecell Members | ZAG-CMMS</title>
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
                        <h1><?= e($homecell['homecell_name']); ?> Members</h1>
                    </div>
                </div>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <form method="GET">
                            <div class="input-group">
                                <input type="text" name="search" class="form-control" placeholder="Search members..." value="<?= e($search); ?>">
                                <div class="input-group-append">
                                    <button class="btn btn-primary"><i class="fas fa-search"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>Member No.</th>
                                    <th>Full Name</th>
                                    <th>Phone</th>
                                    <th>Gender</th>
                                    <th>Marital Status</th>
                                    <th>Status</th>
                                    <th>Date Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($members)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No members found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($members as $member): ?>
                                        <tr>
                                            <td><?= e($member['member_number']); ?></td>
                                            <td><?= e($member['full_name']); ?></td>
                                            <td><?= e($member['phone'] ?? 'N/A'); ?></td>
                                            <td><?= e($member['gender']); ?></td>
                                            <td><?= e($member['marital_status']); ?></td>
                                            <td><span class="badge badge-<?= $member['status'] === 'Active' ? 'success' : ($member['status'] === 'Pending' ? 'warning' : 'secondary'); ?>"><?= e($member['status']); ?></span></td>
                                            <td><?= date('d M Y', strtotime($member['created_at'])); ?></td>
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

<?php require_once '../includes/footer.php'; ?>
