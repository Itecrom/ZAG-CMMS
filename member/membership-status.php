<?php

declare(strict_types=1);

require_once '../includes/init.php';

if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

if ((int) $_SESSION['role_id'] !== 4) {
    die('Access denied. Members only.');
}

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT m.*, u.email, u.phone FROM members m JOIN users u ON u.id = m.user_id WHERE m.user_id = ? LIMIT 1");
$stmt->execute([$userId]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die('Member profile not found.');
}

$homecell = null;
if (!empty($member['homecell_id'])) {
    $homeStmt = $pdo->prepare("SELECT h.homecell_name, u.full_name AS pastor_name, u.email AS pastor_email, u.phone AS pastor_phone FROM homecells h LEFT JOIN users u ON h.pastor_id = u.id WHERE h.id = ? LIMIT 1");
    $homeStmt->execute([$member['homecell_id']]);
    $homecell = $homeStmt->fetch(PDO::FETCH_ASSOC);
}

$ministryName = '-';
$ministryDirect = false;
$memberMinistryRelationEnabled = false;

try {
    $ministryDirect = columnExists($pdo, 'members', 'ministry_id');
    $memberMinistryRelationEnabled = tableExists($pdo, 'member_ministries') && tableExists($pdo, 'ministries');
    if ($memberMinistryRelationEnabled) {
        $ministryDirect = false;
    }
} catch (Exception $e) {
    // ignore
}

if ($ministryDirect && !empty($member['ministry_id'])) {
    $ministryStmt = $pdo->prepare("SELECT ministry_name FROM ministries WHERE id = ? LIMIT 1");
    $ministryStmt->execute([$member['ministry_id']]);
    $ministryRow = $ministryStmt->fetch(PDO::FETCH_ASSOC);
    $ministryName = $ministryRow['ministry_name'] ?? '-';
} elseif ($memberMinistryRelationEnabled) {
    $ministryStmt = $pdo->prepare("SELECT GROUP_CONCAT(min.ministry_name SEPARATOR ', ') AS ministry_names FROM member_ministries mm JOIN ministries min ON min.id = mm.ministry_id WHERE mm.member_id = ?");
    $ministryStmt->execute([$member['id']]);
    $ministryRow = $ministryStmt->fetch(PDO::FETCH_ASSOC);
    $ministryName = $ministryRow['ministry_names'] ?: '-';
}

$age = '-';
if (!empty($member['date_of_birth'])) {
    try {
        $dob = new DateTime($member['date_of_birth']);
        $age = $dob->diff(new DateTime())->y;
    } catch (Throwable $e) {
        $age = '-';
    }
}

$joinedDate = !empty($member['created_at']) ? date('d M Y', strtotime($member['created_at'])) : '-';
$homecellName = $homecell['homecell_name'] ?? '-';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Status | <?= APP_NAME; ?></title>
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
                        <h1>Membership Status</h1>
                        <p class="text-muted">Your current membership information and status.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-6 col-md-8">
                        <div class="card card-primary card-outline">
                            <div class="card-header">
                                <h3 class="card-title">Member Summary</h3>
                            </div>
                            <div class="card-body">
                                <div class="info-box mb-3">
                                    <span class="info-box-icon bg-info elevation-1"><i class="fas fa-id-card"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Member Number</span>
                                        <span class="info-box-number"><?= e($member['member_number'] ?? '-'); ?></span>
                                    </div>
                                </div>

                                <div class="info-box mb-3">
                                    <span class="info-box-icon bg-success elevation-1"><i class="fas fa-check-circle"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Status</span>
                                        <span class="info-box-number"><?= e($member['status'] ?? '-'); ?></span>
                                    </div>
                                </div>

                                <div class="info-box mb-3">
                                    <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-users"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Homecell</span>
                                        <span class="info-box-number"><?= e($homecellName); ?></span>
                                    </div>
                                </div>

                                <div class="info-box mb-3">
                                    <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-hand-holding-heart"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Ministry</span>
                                        <span class="info-box-number"><?= e($ministryName); ?></span>
                                    </div>
                                </div>

                                <div class="info-box mb-3">
                                    <span class="info-box-icon bg-secondary elevation-1"><i class="fas fa-calendar-alt"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Joined</span>
                                        <span class="info-box-number"><?= e($joinedDate); ?></span>
                                    </div>
                                </div>

                                <div class="info-box mb-3">
                                    <span class="info-box-icon bg-purple elevation-1"><i class="fas fa-birthday-cake"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Age</span>
                                        <span class="info-box-number"><?= e((string) $age); ?></span>
                                    </div>
                                </div>

                                <div class="info-box mb-3">
                                    <span class="info-box-icon bg-dark elevation-1"><i class="fas fa-envelope"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Email</span>
                                        <span class="info-box-number"><?= e($member['email'] ?? '-'); ?></span>
                                    </div>
                                </div>

                                <div class="info-box mb-3">
                                    <span class="info-box-icon bg-teal elevation-1"><i class="fas fa-phone"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Phone</span>
                                        <span class="info-box-number"><?= e($member['phone'] ?? '-'); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="../member/dashboard.php" class="btn btn-outline-primary mr-2"><i class="fas fa-home"></i> Dashboard</a>
                                <a href="../member/profile.php" class="btn btn-outline-secondary"><i class="fas fa-user"></i> Profile</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <?php require_once '../includes/footer.php'; ?>

</div>

</body>

</html>
