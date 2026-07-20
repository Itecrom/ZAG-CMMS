<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/analytics.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (ADMIN + PASTOR)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

if (!in_array($_SESSION['role_id'], [1, 2], true)) {
    die('Access denied.');
}

/*
|--------------------------------------------------------------------------
| FILTER INPUTS
|--------------------------------------------------------------------------
*/

$search     = trim($_GET['search'] ?? '');
$homecellId = (int) ($_GET['homecell_id'] ?? 0);
$ministryId = (int) ($_GET['ministry_id'] ?? 0);
$familyId   = (int) ($_GET['family_id'] ?? 0);
$status     = trim($_GET['status'] ?? '');

$familyTable = getExistingTable($pdo, ['family', 'families']);
$familyNameColumn = $familyTable ? getExistingColumn($pdo, $familyTable, ['family_name', 'name']) : null;
$familyEnabled = $familyTable !== null && $familyNameColumn !== null && columnExists($pdo, 'members', 'family_id');
$familyMembersEnabled = tableExists($pdo, 'family_members') && tableExists($pdo, 'families');

$ministryDirect = false;
$memberMinistryRelationEnabled = false;
try {
    $memberMinistryRelationEnabled = tableExists($pdo, 'member_ministries') && tableExists($pdo, 'ministries');
    if (!$memberMinistryRelationEnabled) {
        $ministryDirect = columnExists($pdo, 'members', 'ministry_id');
    }
} catch (Exception $e) {
    // ignore detection errors and fall back gracefully
}

// Handle approve action from admin list
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request');
    }

    if (in_array($_POST['action'], ['promote_super_admin', 'promote_church_pastor', 'promote_homecell_pastor'], true)) {
        $mid = (int) ($_POST['member_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, user_id, homecell_id FROM members WHERE id = ? LIMIT 1");
        $stmt->execute([$mid]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$member) {
            setFlashMessage('danger', 'Cannot promote this member because they do not have a linked user account.');
            redirect('members.php');
        }

        $userId = (int) ($member['user_id'] ?? 0);
        if ($userId === 0) {
            $mStmt = $pdo->prepare("SELECT email, phone, password_hash, full_name FROM members WHERE id = ? LIMIT 1");
            $mStmt->execute([$mid]);
            $memberData = $mStmt->fetch(PDO::FETCH_ASSOC);

            if ($memberData && !empty($memberData['email']) && !empty($memberData['phone']) && !empty($memberData['password_hash'])) {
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

                if ($userId > 0) {
                    $pdo->prepare("UPDATE members SET user_id = ? WHERE id = ?")->execute([$userId, $mid]);
                }
            }
        }

        if ($userId === 0) {
            setFlashMessage('danger', 'Cannot promote this member because they do not have a linked user account.');
            redirect('members.php');
        }

        $roleMap = [
            'promote_super_admin' => 1,
            'promote_church_pastor' => 2,
            'promote_homecell_pastor' => 3,
        ];
        $roleId = $roleMap[$_POST['action']];

        $update = $pdo->prepare("UPDATE users SET role_id = ?, status = 'Active' WHERE id = ?");
        $update->execute([$roleId, $userId]);

        if ($roleId === 3 && !empty($member['homecell_id'])) {
            $homecellUpdate = $pdo->prepare("UPDATE homecells SET pastor_id = ? WHERE id = ?");
            $homecellUpdate->execute([$userId, $member['homecell_id']]);
        }

        logAudit($pdo, $_SESSION['user_id'], 'PROMOTE_MEMBER', "Promoted member ID {$member['id']} to role {$roleId}");
        setFlashMessage('success', 'Member promoted successfully.');
        redirect('members.php');
    }

    if ($_POST['action'] === 'approve') {
        $mid = (int) ($_POST['member_id'] ?? 0);
        if ($mid > 0) {
            $result = approveMemberAndNotify($pdo, $mid, (int) $_SESSION['user_id']);
            logAudit($pdo, $_SESSION['user_id'], 'APPROVE_MEMBER', "Approved member ID {$mid}");
            setFlashMessage(
                $result['success'] ? 'success' : 'danger',
                $result['message']
            );
        }
        redirect('members.php?approved=1');
    }

    if ($_POST['action'] === 'disapprove') {
        $mid = (int) ($_POST['member_id'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($mid > 0) {
            if (disapproveMember($pdo, $mid, $reason, (int) $_SESSION['user_id'])) {
                logAudit($pdo, $_SESSION['user_id'], 'DISAPPROVE_MEMBER', "Disapproved member ID {$mid}");
                setFlashMessage('warning', 'Member has been disapproved and moved to the disapproved list.');
            } else {
                setFlashMessage('danger', 'A reason is required to disapprove a member.');
            }
        }
        redirect('members.php');
    }
}

/*
|--------------------------------------------------------------------------
| BASE QUERY
|--------------------------------------------------------------------------
*/

$familyJoin = $familyEnabled ? "\n    LEFT JOIN {$familyTable} f ON f.id = m.family_id" : "";
$familySelect = $familyEnabled ? ", f.{$familyNameColumn} AS family_name" : "";

if ($familyMembersEnabled && !$familyEnabled) {
    $familySelect = ", (SELECT f.family_name FROM families f JOIN family_members fm ON fm.family_id = f.id WHERE fm.member_id = m.id LIMIT 1) AS family_name";
    $familyJoin = "\n    LEFT JOIN family_members fm ON fm.member_id = m.id\n    LEFT JOIN families f ON f.id = fm.family_id";
}

$sql = "
    SELECT m.*, COALESCE(u.email, m.email) AS email, COALESCE(u.phone, m.phone) AS phone" .
    $familySelect . "
    FROM members m
    LEFT JOIN users u ON u.id = m.user_id" .
    $familyJoin . "
    WHERE 1=1
";

$params = [];

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/

if ($search !== '') {
    $sql .= " AND m.full_name LIKE ?";
    $params[] = "%$search%";
}

if ($homecellId > 0) {
    $sql .= " AND m.homecell_id = ?";
    $params[] = $homecellId;
}

if ($ministryId > 0) {
    if ($memberMinistryRelationEnabled) {
        $sql .= " AND EXISTS (\n            SELECT 1 FROM member_ministries mm\n            WHERE mm.member_id = m.id AND mm.ministry_id = ?\n        )";
    } else {
        $sql .= " AND m.ministry_id = ?";
    }
    $params[] = $ministryId;
}

if (($familyEnabled || $familyMembersEnabled) && $familyId > 0) {
    if ($familyEnabled) {
        $sql .= " AND m.family_id = ?";
        $params[] = $familyId;
    } elseif ($familyMembersEnabled) {
        $sql .= " AND EXISTS (SELECT 1 FROM family_members fm WHERE fm.member_id = m.id AND fm.family_id = ?)";
        $params[] = $familyId;
    }
}

if ($status !== '') {
    $sql .= " AND m.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY m.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$members = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| DROPDOWN DATA
|--------------------------------------------------------------------------
*/

$homecells = $pdo->query("SELECT id, homecell_name FROM homecells ORDER BY homecell_name")->fetchAll();
$ministries = $pdo->query("SELECT id, ministry_name FROM ministries ORDER BY ministry_name")->fetchAll();
$families = [];
try {
    if ($familyEnabled) {
        $families = $pdo->query("SELECT id, {$familyNameColumn} AS family_name FROM {$familyTable} ORDER BY {$familyNameColumn}")->fetchAll();
    } elseif ($familyMembersEnabled) {
        $families = $pdo->query("SELECT id, family_name FROM families ORDER BY family_name")->fetchAll();
    }
} catch (Exception $e) {
    $families = [];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Members Management | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <!-- CONTENT -->
    <div class="content-wrapper p-4"> 

        <!-- FILTERS -->
        <div class="card mb-3">

            <div class="card-body">

                <form method="GET" class="row">

                    <div class="col-md-2">
                        <input type="text" name="search" class="form-control"
                               placeholder="<?= _e('search_name'); ?>"
                               value="<?= e($search); ?>">
                    </div>

                    <div class="col-md-2">
                        <select name="homecell_id" class="form-control">
                            <option value=""><?= _e('all_homecells'); ?></option>
                            <?php foreach ($homecells as $h): ?>
                                <option value="<?= $h['id']; ?>" <?= ($homecellId == $h['id']) ? 'selected' : ''; ?>>
                                    <?= e($h['homecell_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <select name="ministry_id" class="form-control">
                            <option value=""><?= _e('all_ministries'); ?></option>
                            <?php foreach ($ministries as $m): ?>
                                <option value="<?= $m['id']; ?>" <?= ($ministryId == $m['id']) ? 'selected' : ''; ?>>
                                    <?= e($m['ministry_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <select name="family_id" class="form-control" <?= ($familyEnabled || $familyMembersEnabled) ? '' : 'disabled'; ?>>
                            <option value=""><?= ($familyEnabled || $familyMembersEnabled) ? _e('all_families') : _e('family_management'); ?></option>
                            <?php if ($familyEnabled || $familyMembersEnabled): ?>
                                <?php foreach ($families as $f): ?>
                                    <option value="<?= $f['id']; ?>" <?= ($familyId == $f['id']) ? 'selected' : ''; ?>>
                                        <?= e($f['family_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <select name="status" class="form-control">
                            <option value=""><?= _e('all_status'); ?></option>
                            <option value="Pending" <?= ($status === 'Pending') ? 'selected' : ''; ?>><?= _e('pending'); ?></option>
                            <option value="Active" <?= ($status === 'Active') ? 'selected' : ''; ?>><?= _e('active'); ?></option>
                            <option value="Transferred" <?= ($status === 'Transferred') ? 'selected' : ''; ?>><?= _e('transferred'); ?></option>
                            <option value="Deceased" <?= ($status === 'Deceased') ? 'selected' : ''; ?>><?= _e('deceased'); ?></option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <button class="btn btn-primary btn-block">
                            <i class="fas fa-search"></i> <?= _e('filter'); ?>
                        </button>
                    </div>

                </form>

            </div>

        </div>

        <!-- EXPORT SECTION -->
        <div class="mb-3">
            <div class="btn-group" role="group">
                <a href="export-members.php?type=pdf&search=<?= urlencode($search); ?>&homecell_id=<?= $homecellId; ?>&ministry_id=<?= $ministryId; ?>&family_id=<?= $familyId; ?>&status=<?= urlencode($status); ?>" 
                   class="btn btn-success" title="Export filtered members to PDF">
                    <i class="fas fa-file-pdf"></i> Export to PDF
                </a>
                <a href="export-members.php?type=excel&search=<?= urlencode($search); ?>&homecell_id=<?= $homecellId; ?>&ministry_id=<?= $ministryId; ?>&family_id=<?= $familyId; ?>&status=<?= urlencode($status); ?>" 
                   class="btn btn-info" title="Export filtered members to Excel">
                    <i class="fas fa-file-excel"></i> Export to Excel
                </a>
            </div>
            <small class="text-muted ml-2">
                <i class="fas fa-info-circle"></i> 
                Exports <?= count($members); ?> member(s) with current filters applied
            </small>
        </div>

        <!-- TABLE -->
        <div class="card">

            <div class="card-body table-responsive">

                <table class="table table-bordered table-hover">

                    <thead>
                        <tr>
                            <th>Member #</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <?php if ($familyEnabled): ?><th>Family</th><?php endif; ?>
                            <th>Date Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($members as $m): ?>

                            <tr>

                                <td><?= e($m['member_number']); ?></td>
                                <td><?= e($m['full_name']); ?></td>
                                <td><?= e($m['email']); ?></td>
                                <td><?= e($m['phone']); ?></td>

                                <td>
                                    <span class="badge badge-info">
                                        <?= e($m['status']); ?>
                                    </span>
                                </td>

                                <?php if ($familyEnabled): ?>
                                    <td><?= e($m['family_name'] ?? '-'); ?></td>
                                <?php endif; ?>

                                <td><?= e($m['created_at']); ?></td>

                                <td>
                                    <?php if (($m['status'] ?? '') === 'Pending'): ?>
                                        <form method="POST" style="display:inline-block;">
                                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()); ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="member_id" value="<?= (int)$m['id']; ?>">
                                            <button class="btn btn-sm btn-success">Approve</button>
                                        </form>
                                    <?php endif; ?>

                                    <div class="btn-group" role="group">
                                        <form method="POST" style="display:inline-block; margin-right:4px;">
                                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()); ?>">
                                            <input type="hidden" name="action" value="promote_homecell_pastor">
                                            <input type="hidden" name="member_id" value="<?= (int)$m['id']; ?>">
                                            <button class="btn btn-sm btn-outline-warning">Make Homecell Pastor</button>
                                        </form>
                                        <form method="POST" style="display:inline-block; margin-right:4px;">
                                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()); ?>">
                                            <input type="hidden" name="action" value="promote_church_pastor">
                                            <input type="hidden" name="member_id" value="<?= (int)$m['id']; ?>">
                                            <button class="btn btn-sm btn-outline-primary">Make Pastor</button>
                                        </form>
                                        <form method="POST" style="display:inline-block;">
                                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()); ?>">
                                            <input type="hidden" name="action" value="promote_super_admin">
                                            <input type="hidden" name="member_id" value="<?= (int)$m['id']; ?>">
                                            <button class="btn btn-sm btn-outline-danger">Make Admin</button>
                                        </form>
                                    </div>

                                    <a class="btn btn-sm btn-primary" href="member-profile.php?id=<?= (int)$m['id']; ?>">View</a>

                                    <?php if (($m['status'] ?? '') !== 'Disapproved'): ?>
                                        <button type="button" class="btn btn-sm btn-danger" style="margin-left:4px;"
                                                onclick="openDisapproveModal(<?= (int)$m['id']; ?>)">
                                            <i class="fas fa-ban"></i> Disapprove
                                        </button>
                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <?php require_once '../includes/footer.php'; ?>

    <?php require_once '../includes/disapprove-modal.php'; ?>

</div>

</body>
</html>