<?php

declare(strict_types=1);

require_once '../includes/init.php';
require_once '../includes/notifications.php';
require_once '../includes/analytics.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (MEMBERS ONLY)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

if (!in_array((int)$_SESSION['role_id'], [1, 2, 3, 4], true)) {
    die("Access denied.");
}

$userId = (int) $_SESSION['user_id'];

// Store user name in session
$userStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ? LIMIT 1");
$userStmt->execute([$userId]);
$userRow = $userStmt->fetch();
$_SESSION['user_name'] = $userRow['full_name'] ?? 'Member';

// Log activity
logAudit($pdo, $_SESSION['user_id'], 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard');

/*
|--------------------------------------------------------------------------
| GET MEMBER PROFILE
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT m.*, u.email, u.phone
    FROM members m
    JOIN users u ON u.id = m.user_id
    WHERE m.user_id = ?
    LIMIT 1
");

$stmt->execute([$userId]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    $userInfo = $pdo->prepare("SELECT email, phone FROM users WHERE id = ? LIMIT 1");
    $userInfo->execute([$userId]);
    $userInfo = $userInfo->fetch(PDO::FETCH_ASSOC);

    if ($userInfo) {
        $fallback = $pdo->prepare("SELECT * FROM members WHERE email = ? OR phone = ? LIMIT 1");
        $fallback->execute([$userInfo['email'] ?? '', $userInfo['phone'] ?? '']);
        $member = $fallback->fetch(PDO::FETCH_ASSOC);

        if ($member && !empty($member['id'])) {
            $pdo->prepare("UPDATE members SET user_id = ? WHERE id = ?")->execute([$userId, $member['id']]);
            $member['email'] = $userInfo['email'] ?? $member['email'];
            $member['phone'] = $userInfo['phone'] ?? $member['phone'];
        }
    }
}

if (!$member) {
    die("Member profile not found.");
}

/*
|--------------------------------------------------------------------------
| HOMECELL INFO + PASTOR
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT h.*, 
           u.email AS pastor_email,
           u.full_name AS pastor_name,
           u.phone AS pastor_phone
    FROM homecells h
    LEFT JOIN users u ON h.pastor_id = u.id
    WHERE h.id = ?
");

$stmt->execute([$member['homecell_id'] ?? 0]);
$homecell = $stmt->fetch(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| ANNOUNCEMENTS (MEMBERS ONLY)
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT *
    FROM announcements
    WHERE status = 'Published'
    AND audience IN ('All','Members')
    ORDER BY published_at DESC
    LIMIT 5
");

$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| AGE CALCULATION
|--------------------------------------------------------------------------
*/

$age = null;
if (!empty($member['date_of_birth'])) {
    $dob = new DateTime($member['date_of_birth']);
    $age = $dob->diff(new DateTime())->y;
}

/*
|--------------------------------------------------------------------------
| YEARS IN CHURCH
|--------------------------------------------------------------------------
*/

$years = null;
if (!empty($member['date_joined'])) {
    $join = new DateTime($member['date_joined']);
    $years = $join->diff(new DateTime())->y;
}

/*
|--------------------------------------------------------------------------
| MEMBER FAMILY INFO
|--------------------------------------------------------------------------
*/

$familyGroups = [];
$familyCount = 0;

// Try new families table first
try {
    if (tableExists($pdo, 'families') && tableExists($pdo, 'family_members')) {
        $stmt = $pdo->prepare("
            SELECT f.family_name, fm.relationship_role, fm.is_beneficiary,
                   m.full_name, m.member_number
            FROM family_members fm
            JOIN families f ON f.id = fm.family_id
            JOIN members m ON m.id = fm.member_id
            WHERE fm.member_id = ?
            ORDER BY f.family_name ASC, fm.relationship_role ASC
        ");
        $stmt->execute([$member['id']]);
        $rawFamily = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if (!empty($rawFamily)) {
            $grouped = [];
            foreach ($rawFamily as $row) {
                $fname = $row['family_name'];
                if (!isset($grouped[$fname])) {
                    $grouped[$fname] = [
                        'name' => $fname,
                        'members' => []
                    ];
                }
                $grouped[$fname]['members'][] = [
                    'name' => $row['full_name'],
                    'number' => $row['member_number'],
                    'relationship' => $row['relationship_role'],
                    'is_beneficiary' => $row['is_beneficiary']
                ];
            }
            $familyGroups = array_values($grouped);
            $familyCount = count($rawFamily);
        }
    }
} catch (Exception $e) {
    $familyGroups = [];
}

// Fallback to old member_relationships table
if (empty($familyGroups) && tableExists($pdo, 'member_relationships')) {
    try {
        $stmt = $pdo->prepare("SELECT mr.relationship, mr.member_id, mr.related_member_id,
                m1.id AS anchor_id, m1.full_name AS anchor_name, m1.member_number AS anchor_number,
                m2.id AS linked_member_id, m2.full_name AS linked_name, m2.member_number AS linked_number
            FROM member_relationships mr
            JOIN members m1 ON m1.id = mr.member_id
            JOIN members m2 ON m2.id = mr.related_member_id
            WHERE mr.member_id = ? OR mr.related_member_id = ?
            ORDER BY m1.full_name, m2.full_name");
        $stmt->execute([$member['id'], $member['id']]);
        $rawLinks = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $groupMembers = [];
        $seenMembers = [];

        foreach ($rawLinks as $link) {
            $anchorId = (int) ($link['anchor_id'] ?? 0);
            $linkedMemberId = (int) ($link['linked_member_id'] ?? 0);
            $isCurrentMember = $anchorId === (int) $member['id'];

            $otherMemberId = $isCurrentMember ? $linkedMemberId : $anchorId;
            $otherName = $isCurrentMember ? ($link['linked_name'] ?? 'Unknown') : ($link['anchor_name'] ?? 'Unknown');
            $otherNumber = $isCurrentMember ? ($link['linked_number'] ?? '-') : ($link['anchor_number'] ?? '-');
            $relationship = ucfirst((string) ($link['relationship'] ?? 'Related'));

            if ($otherMemberId <= 0 || $otherMemberId === (int) $member['id']) {
                continue;
            }

            $key = $otherMemberId . ':' . strtolower($relationship);
            if (isset($seenMembers[$key])) {
                continue;
            }

            $seenMembers[$key] = true;
            $groupMembers[] = [
                'id' => $otherMemberId,
                'name' => $otherName,
                'number' => $otherNumber,
                'relationship' => $relationship,
            ];
        }

        $familyNameParts = preg_split('/\s+/', trim((string) $member['full_name']));
        $familyLabel = !empty($familyNameParts) ? ucfirst(end($familyNameParts)) . ' Family' : 'Family Group';

        if (!empty($groupMembers)) {
            $familyGroups[] = [
                'name' => $familyLabel,
                'members' => $groupMembers,
            ];
            $familyCount = count($groupMembers);
        }
    } catch (Exception $e) {
        // ignore
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <title>Member Dashboard | <?= APP_NAME; ?></title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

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

        .card {
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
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

        .profile-img {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--royal-blue);
            margin: 0 auto;
            display: block;
        }

        .stat-box {
            background: linear-gradient(135deg, rgba(30, 58, 138, 0.1) 0%, rgba(59, 130, 246, 0.1) 100%);
            border-left: 4px solid var(--royal-blue);
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .badge-royal {
            background-color: var(--royal-blue);
            color: white;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #666;
            font-weight: 500;
        }

        .info-value {
            color: var(--royal-blue);
            font-weight: 600;
        }

        h3 {
            color: var(--royal-blue);
        }

        .btn-outline-primary {
            border: 2px solid var(--royal-blue);
            color: var(--royal-blue);
        }

        .btn-outline-primary:hover {
            background-color: var(--royal-blue);
            color: white;
            border-color: var(--royal-blue);
        }

        .announcement-item {
            padding: 15px;
            background-color: #f0f4ff;
            border-left: 4px solid var(--royal-blue);
            margin-bottom: 10px;
            border-radius: 4px;
        }

        .announcement-item h6 {
            color: var(--royal-blue);
            margin-bottom: 5px;
        }

        .content-wrapper {
            background-color: #f8f9fa;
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
                        <h1 class="m-0"><?= _e('member_dashboard'); ?></h1>
                    </div>
                    <div class="col-sm-6 text-right">
                        <?php require_once __DIR__ . '/../includes/language-switcher.php'; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <section class="content">
            <div class="container-fluid">

                <!-- Profile & Quick Info Row -->
                <div class="row">

                    <!-- Profile Card -->
                    <div class="col-md-4">

                        <div class="card">

                            <div class="card-header text-center">
                                <h3 class="card-title">
                                    <i class="fas fa-user"></i> <?= _e('member_profile'); ?>
                                </h3>
                            </div>

                            <div class="card-body text-center">

                                <img
                                    src="<?= APP_URL; ?>/uploads/members/<?= e($member['profile_photo'] ?? 'default.png'); ?>"
                                    class="profile-img"
                                    alt="Profile"
                                >

                                <h4 class="mt-3" style="color: var(--royal-blue);">
                                    <?= e($member['full_name']); ?>
                                </h4>

                                <p class="mb-2">
                                    <strong><?= _e('member_number'); ?>:</strong>
                                    <span class="badge badge-royal"><?= e($member['member_number']); ?></span>
                                </p>

                                <p class="mb-3">
                                    <span class="badge badge-success" style="font-size: 12px; padding: 8px 12px;">
                                        <i class="fas fa-check-circle"></i> <?= e($member['status']); ?>
                                    </span>
                                </p>

                                <hr>

                                <div class="stat-box">
                                    <div class="info-row">
                                        <span class="info-label"><i class="fas fa-birthday-cake"></i> <?= _e('age'); ?>:</span>
                                        <span class="info-value"><?= $age ?? 'N/A'; ?></span>
                                    </div>
                                </div>

                                <div class="stat-box">
                                    <div class="info-row">
                                        <span class="info-label"><i class="fas fa-church"></i> <?= _e('years_in_church'); ?>:</span>
                                        <span class="info-value"><?= $years ?? 'N/A'; ?></span>
                                    </div>
                                </div>

                                <div class="stat-box">
                                    <div class="info-row">
                                        <span class="info-label"><i class="fas fa-users"></i> <?= _e('family'); ?> <?= _e('links'); ?>:</span>
                                        <span class="info-value"><?= $familyCount; ?></span>
                                    </div>
                                </div>

                                <a href="../member/profile.php" class="btn btn-outline-primary btn-block mt-3">
                                    <i class="fas fa-edit"></i> <?= _e('edit_profile'); ?>
                                </a>

                            </div>

                        </div>

                    </div>

                    <!-- Homecell & Contact Info -->
                    <div class="col-md-8">

                        <!-- Homecell Information -->
                        <div class="card">

                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-map-marker-alt"></i> Homecell Information
                                </h3>
                            </div>

                            <div class="card-body">

                                <div class="row">

                                    <div class="col-md-6">

                                        <div class="stat-box">
                                            <div class="info-row">
                                                <span class="info-label">Homecell:</span>
                                                <span class="info-value"><?= e($homecell['homecell_name'] ?? 'Not Assigned'); ?></span>
                                            </div>
                                        </div>

                                        <div class="stat-box">
                                            <div class="info-row">
                                                <span class="info-label">Meeting Place:</span>
                                                <span class="info-value"><?= e($homecell['location'] ?? 'N/A'); ?></span>
                                            </div>
                                        </div>

                                    </div>

                                    <div class="col-md-6">

                                        <div class="stat-box">
                                            <div class="info-row">
                                                <span class="info-label">Pastor:</span>
                                                <span class="info-value"><?= e($homecell['pastor_name'] ?? 'Not Assigned'); ?></span>
                                            </div>
                                        </div>

                                        <div class="stat-box">
                                            <div class="info-row">
                                                <span class="info-label">Contact:</span>
                                                <span class="info-value"><?= e($homecell['pastor_phone'] ?? 'N/A'); ?></span>
                                            </div>
                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- Personal Information -->
                        <div class="card">

                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-id-card"></i> Personal Information
                                </h3>
                            </div>

                            <div class="card-body">

                                <div class="row">

                                    <div class="col-md-6">

                                        <div class="stat-box">
                                            <div class="info-row">
                                                <span class="info-label">Email:</span>
                                                <span class="info-value" style="word-break: break-all;"><?= e($member['email'] ?? 'N/A'); ?></span>
                                            </div>
                                        </div>

                                        <div class="stat-box">
                                            <div class="info-row">
                                                <span class="info-label">Phone:</span>
                                                <span class="info-value"><?= e($member['phone'] ?? 'N/A'); ?></span>
                                            </div>
                                        </div>

                                    </div>

                                    <div class="col-md-6">

                                        <div class="stat-box">
                                            <div class="info-row">
                                                <span class="info-label">Date of Birth:</span>
                                                <span class="info-value"><?= e($member['date_of_birth'] ?? 'N/A'); ?></span>
                                            </div>
                                        </div>

                                        <div class="stat-box">
                                            <div class="info-row">
                                                <span class="info-label">Gender:</span>
                                                <span class="info-value"><?= e($member['gender'] ?? 'N/A'); ?></span>
                                            </div>
                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <div class="card mt-4">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-users"></i> Family Groups
                                </h3>
                            </div>
                            <div class="card-body">
                                <?php if (empty($familyGroups)): ?>
                                    <div class="alert alert-info mb-0">
                                        <i class="fas fa-info-circle"></i> No family links have been recorded yet.
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($familyGroups as $index => $group): ?>
                                            <div class="col-md-6 mb-3">
                                                <button type="button" class="btn btn-outline-primary btn-block text-left p-3 h-100" data-toggle="modal" data-target="#familyModal-<?= $index; ?>">
                                                    <h5 class="mb-1"><?= e($group['name']); ?></h5>
                                                    <small class="text-muted">
                                                        <?= count($group['members']); ?> linked member<?= count($group['members']) === 1 ? '' : 's'; ?>
                                                    </small>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php foreach ($familyGroups as $index => $group): ?>
                            <div class="modal fade" id="familyModal-<?= $index; ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title"><?= e($group['name']); ?></h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body">
                                            <ul class="list-group">
                                                <?php foreach ($group['members'] as $memberLink): ?>
                                                    <li class="list-group-item d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <strong><?= e($memberLink['name']); ?></strong>
                                                            <div class="text-muted small">Member #: <?= e($memberLink['number']); ?></div>
                                                        </div>
                                                        <span class="badge badge-royal"><?= e($memberLink['relationship']); ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    </div>

                </div>

                <!-- Member ID and History Placeholders -->
                <div class="row mt-4">

                    <div class="col-lg-5">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-id-badge"></i> Membership ID</h3>
                            </div>
                            <div class="card-body text-center">
                                <img src="<?= APP_URL; ?>/uploads/members/<?= e($member['profile_photo'] ?? 'default.png'); ?>"
                                     class="img-fluid rounded-circle mb-3"
                                     style="width:120px;height:120px;object-fit:cover;border:4px solid #1e3a8a;">
                                <h4 class="mb-1" style="color: var(--royal-blue);"><?= e($member['full_name']); ?></h4>
                                <p class="mb-1"><strong>Member #:</strong> <?= e($member['member_number']); ?></p>
                                <p class="mb-1"><strong>Status:</strong> <?= e($member['status']); ?></p>
                                <p class="mb-1"><strong>Approved By:</strong> <?= e($homecell['pastor_name'] ?? 'Homecell Pastor'); ?></p>
                                <p class="mb-1"><strong>Homecell:</strong> <?= e($homecell['homecell_name'] ?? 'Not assigned'); ?></p>
                                <p class="text-muted mt-3">This ID confirms the member is active and approved by the homecell pastor.</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-history"></i> Membership History Placeholders</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="stat-box">
                                            <h5 class="mb-2">Members Tithing History</h5>
                                            <p class="text-muted">Coming soon: your tithing contribution summary and history.</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="stat-box">
                                            <h5 class="mb-2">Missions Contribution History</h5>
                                            <p class="text-muted">Coming soon: your mission giving and support history.</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="stat-box">
                                            <h5 class="mb-2">Homecell Participation History</h5>
                                            <p class="text-muted">Coming soon: your attendance and participation records.</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="stat-box">
                                            <h5 class="mb-2">Ministry Participation History</h5>
                                            <p class="text-muted">Coming soon: your ministry involvement and service records.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Announcements Row -->
                <div class="row mt-4">

                    <div class="col-12">

                        <div class="card">

                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-bullhorn"></i> Church Announcements
                                </h3>
                            </div>

                            <div class="card-body">

                                <?php if (empty($announcements)): ?>

                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> No announcements available at this time.
                                    </div>

                                <?php else: ?>

                                    <?php foreach ($announcements as $a): ?>

                                        <div class="announcement-item">

                                            <h6>
                                                <i class="fas fa-star"></i> <?= e($a['title'] ?? 'Announcement'); ?>
                                            </h6>

                                            <small class="text-muted">
                                                <i class="fas fa-calendar"></i>
                                                <?= date('d/m/Y H:i', strtotime($a['published_at'] ?? 'now')); ?>
                                            </small>

                                            <p class="mt-2 mb-0">
                                                <?= nl2br(e($a['message'] ?? '')); ?>
                                            </p>

                                        </div>

                                    <?php endforeach; ?>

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

                                <a href="../member/profile.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-user-edit"></i> Update Profile
                                </a>

                                <a href="../member/membership-status.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-id-card"></i> Membership Status
                                </a>

                                <a href="../member/families.php" class="btn btn-outline-primary mr-2 mb-2">
                                    <i class="fas fa-users"></i> My Families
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

</body>

</html>