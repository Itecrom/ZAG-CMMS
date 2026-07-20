<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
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

/*
|--------------------------------------------------------------------------
| LOAD FAMILIES
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$homecellId = (int) ($_GET['homecell_id'] ?? 0);

$sql = "
    SELECT f.*, h.homecell_name, u.full_name as creator_name,
           COUNT(fm.id) as member_count
    FROM families f
    LEFT JOIN homecells h ON h.id = f.homecell_id
    LEFT JOIN users u ON u.id = f.created_by
    LEFT JOIN family_members fm ON fm.family_id = f.id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND f.family_name LIKE ?";
    $params[] = "%{$search}%";
}

if ($homecellId > 0) {
    $sql .= " AND f.homecell_id = ?";
    $params[] = $homecellId;
}

$sql .= " GROUP BY f.id ORDER BY f.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$families = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load homecells for filter
$homecells = $pdo->query("SELECT id, homecell_name FROM homecells ORDER BY homecell_name")->fetchAll();

/*
|--------------------------------------------------------------------------
| HANDLE FAMILY CREATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_family') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $familyName = trim($_POST['family_name'] ?? '');
    $homecellId = (int) ($_POST['homecell_id'] ?? 0);
    $memberIds = array_values(array_filter(array_map('intval', $_POST['family_members'] ?? [])));
    $relationshipRoles = $_POST['relationship_roles'] ?? [];
    $isBeneficiary = $_POST['is_beneficiary'] ?? [];

    if ($familyName === '') {
        setFlashMessage('danger', 'Family name is required.');
        redirect('admin/families.php');
    }

    if ($homecellId <= 0) {
        setFlashMessage('danger', 'Please select a homecell.');
        redirect('admin/families.php');
    }

    if (empty($memberIds)) {
        setFlashMessage('danger', 'Please select at least one family member.');
        redirect('admin/families.php');
    }

    // Create family
    $stmt = $pdo->prepare("
        INSERT INTO families (family_name, homecell_id, created_by)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$familyName, $homecellId, $_SESSION['user_id']]);
    $familyId = (int) $pdo->lastInsertId();

    // Add selected members
    $insert = $pdo->prepare("
        INSERT INTO family_members (family_id, member_id, relationship_role, is_beneficiary)
        VALUES (?, ?, ?, ?)
    ");

    foreach ($memberIds as $index => $selectedMemberId) {
        if ($selectedMemberId <= 0) {
            continue;
        }

        $role = $relationshipRoles[$index] ?? 'Member';
        $beneficiary = isset($isBeneficiary[$index]) ? 1 : 0;

        $insert->execute([$familyId, $selectedMemberId, $role, $beneficiary]);
    }

    logAudit($pdo, $_SESSION['user_id'], 'CREATE_FAMILY', "Created family: {$familyName}");
    setFlashMessage('success', 'Family created successfully!');
    redirect('admin/families.php');
}

/*
|--------------------------------------------------------------------------
| HANDLE EDIT FAMILY
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_family') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $familyId = (int) ($_POST['family_id'] ?? 0);
    $familyName = trim($_POST['family_name'] ?? '');
    $homecellId = (int) ($_POST['homecell_id'] ?? 0);

    if ($familyId <= 0 || $familyName === '') {
        setFlashMessage('danger', 'Invalid family data.');
        redirect('admin/families.php');
    }

    $stmt = $pdo->prepare("
        UPDATE families
        SET family_name = ?, homecell_id = ?
        WHERE id = ?
    ");
    $stmt->execute([$familyName, $homecellId > 0 ? $homecellId : null, $familyId]);

    logAudit($pdo, $_SESSION['user_id'], 'EDIT_FAMILY', "Updated family ID {$familyId}");
    setFlashMessage('success', 'Family updated successfully!');
    redirect('admin/families.php');
}

/*
|--------------------------------------------------------------------------
| HANDLE ADD MEMBER TO FAMILY
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_member') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $familyId = (int) ($_POST['family_id'] ?? 0);
    $memberIdToAdd = (int) ($_POST['member_id'] ?? 0);
    $relationshipRole = trim($_POST['relationship_role'] ?? 'Member');
    $beneficiary = isset($_POST['is_beneficiary']) ? 1 : 0;

    if ($familyId <= 0 || $memberIdToAdd <= 0) {
        setFlashMessage('danger', 'Invalid family or member selection.');
        redirect('admin/families.php');
    }

    // Check if already in family
    $exists = $pdo->prepare("SELECT id FROM family_members WHERE family_id = ? AND member_id = ? LIMIT 1");
    $exists->execute([$familyId, $memberIdToAdd]);
    if ($exists->fetch()) {
        setFlashMessage('warning', 'This member is already in the family.');
        redirect('admin/families.php');
    }

    $stmt = $pdo->prepare("
        INSERT INTO family_members (family_id, member_id, relationship_role, is_beneficiary)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$familyId, $memberIdToAdd, $relationshipRole, $beneficiary]);

    logAudit($pdo, $_SESSION['user_id'], 'ADD_FAMILY_MEMBER', "Added member ID {$memberIdToAdd} to family ID {$familyId}");
    setFlashMessage('success', 'Member added to family successfully!');
    redirect('admin/families.php');
}

/*
|--------------------------------------------------------------------------
| HANDLE REMOVE FAMILY MEMBER
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_member') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $familyId = (int) ($_POST['family_id'] ?? 0);
    $memberIdToRemove = (int) ($_POST['member_id_to_remove'] ?? 0);

    if ($familyId <= 0 || $memberIdToRemove <= 0) {
        setFlashMessage('danger', 'Invalid family or member selection.');
        redirect('admin/families.php');
    }

    // Don't allow removing the creator
    $creatorCheck = $pdo->prepare("SELECT created_by FROM families WHERE id = ? LIMIT 1");
    $creatorCheck->execute([$familyId]);
    $creatorId = (int) $creatorCheck->fetchColumn();
    if ($memberIdToRemove === $creatorId) {
        setFlashMessage('danger', 'Cannot remove the family creator.');
        redirect('admin/families.php');
    }

    $stmt = $pdo->prepare("DELETE FROM family_members WHERE family_id = ? AND member_id = ?");
    $stmt->execute([$familyId, $memberIdToRemove]);

    logAudit($pdo, $_SESSION['user_id'], 'REMOVE_FAMILY_MEMBER', "Removed member ID {$memberIdToRemove} from family ID {$familyId}");
    setFlashMessage('success', 'Member removed from family successfully!');
    redirect('admin/families.php');
}

/*
|--------------------------------------------------------------------------
| HANDLE DELETE FAMILY
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_family') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $familyId = (int) ($_POST['family_id'] ?? 0);

    if ($familyId <= 0) {
        setFlashMessage('danger', 'Invalid family selection.');
        redirect('admin/families.php');
    }

    // Remove member links first, then the family record
    $delMembers = $pdo->prepare("DELETE FROM family_members WHERE family_id = ?");
    $delMembers->execute([$familyId]);

    $delFamily = $pdo->prepare("DELETE FROM families WHERE id = ?");
    $delFamily->execute([$familyId]);

    logAudit($pdo, $_SESSION['user_id'], 'DELETE_FAMILY', "Deleted family ID {$familyId}");
    setFlashMessage('success', 'Family deleted successfully!');
    redirect('admin/families.php');
}

$flash = getFlashMessage();
$csrf = generateCsrfToken();

// Get approved members for selection
$approvedMembers = $pdo->prepare("
    SELECT m.id, m.full_name, m.member_number, m.status
    FROM members m
    WHERE m.status = 'Active'
    ORDER BY m.full_name ASC
");
$approvedMembers->execute();
$availableMembers = $approvedMembers->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Management | ZAG-CMMS</title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>
<body class="hold-transition">
<div class="wrapper">
    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">
        <h3><?= _e('family_management'); ?></h3>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <!-- FILTERS -->
        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" class="row">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="<?= _e('search_family_name'); ?>" value="<?= e($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <select name="homecell_id" class="form-control">
                            <option value=""><?= _e('all_homecells'); ?></option>
                            <?php foreach ($homecells as $h): ?>
                                <option value="<?= $h['id']; ?>" <?= ($homecellId == $h['id']) ? 'selected' : ''; ?>>
                                    <?= e($h['homecell_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> <?= _e('filter'); ?>
                        </button>
                        <a href="families.php" class="btn btn-secondary"><?= _e('reset'); ?></a>
                    </div>
                </form>
            </div>
        </div>

        <!-- CREATE FAMILY -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-plus-circle"></i> Create New Family</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                    <input type="hidden" name="action" value="create_family">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Family Name</label>
                            <input type="text" name="family_name" class="form-control" placeholder="e.g. Smith Family" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Homecell</label>
                            <select name="homecell_id" class="form-control" required>
                                <option value="">Select Homecell</option>
                                <?php foreach ($homecells as $h): ?>
                                    <option value="<?= $h['id']; ?>"><?= e($h['homecell_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Select Family Members</label>
                            <select name="family_members[]" class="form-control" multiple size="6" required>
                                <?php foreach ($availableMembers as $m): ?>
                                    <option value="<?= $m['id']; ?>">
                                        <?= e($m['full_name']); ?> (<?= e($m['member_number']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Hold Ctrl to select multiple members</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Relationship Roles (comma-separated, in same order as members above)</label>
                        <input type="text" name="relationship_roles[]" class="form-control mb-2" placeholder="e.g. Son, Daughter, Beneficiary">
                    </div>
                    <div class="form-group">
                        <label>Beneficiaries</label>
                        <div class="form-check">
                            <input type="checkbox" name="is_beneficiary[]" class="form-check-input" value="1">
                            <label class="form-check-label">Mark selected members as beneficiaries</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create Family
                    </button>
                </form>
            </div>
        </div>

        <!-- FAMILIES LIST -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="fas fa-users"></i> <?= _e('all_families'); ?>
                    <span class="badge badge-info ml-2"><?= count($families); ?></span>
                </h5>
            </div>
            <div class="card-body table-responsive">
                <?php if (empty($families)): ?>
                    <p class="text-muted"><?= _e('no_families_found'); ?></p>
                <?php else: ?>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th><?= _e('family_name'); ?></th>
                                <th><?= _e('homecell'); ?></th>
                                <th><?= _e('created_by'); ?></th>
                                <th><?= _e('members'); ?></th>
                                <th><?= _e('created'); ?></th>
                                <th><?= _e('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($families as $f): ?>
                                <tr>
                                    <td><strong><?= e($f['family_name']); ?></strong></td>
                                    <td><?= e($f['homecell_name'] ?? 'N/A'); ?></td>
                                    <td><?= e($f['creator_name'] ?? 'Unknown'); ?></td>
                                    <td>
                                        <span class="badge badge-info"><?= (int) $f['member_count']; ?> members</span>
                                    </td>
                                    <td><?= date('d M Y', strtotime($f['created_at'])); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#familyModal-<?= $f['id']; ?>">
                                            <i class="fas fa-eye"></i> <?= _e('view'); ?>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success" data-toggle="modal" data-target="#addMemberModal-<?= $f['id']; ?>">
                                            <i class="fas fa-user-plus"></i> Add Member
                                        </button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('<?= _e('confirm_delete'); ?>');">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                            <input type="hidden" name="action" value="delete_family">
                                            <input type="hidden" name="family_id" value="<?= $f['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i> <?= _e('delete'); ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Family Members Modal -->
                                <div class="modal fade" id="familyModal-<?= $f['id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                    <div class="modal-dialog modal-lg" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?= e($f['family_name']); ?> - Members</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <?php
                                                $membersStmt = $pdo->prepare("
                                                    SELECT fm.relationship_role, fm.is_beneficiary, m.full_name, m.member_number, m.status
                                                    FROM family_members fm
                                                    JOIN members m ON m.id = fm.member_id
                                                    WHERE fm.family_id = ?
                                                    ORDER BY fm.relationship_role ASC, m.full_name ASC
                                                ");
                                                $membersStmt->execute([$f['id']]);
                                                $familyMembersList = $membersStmt->fetchAll(PDO::FETCH_ASSOC);
                                                ?>
                                                <?php if (empty($familyMembersList)): ?>
                                                    <p class="text-muted"><?= _e('no_members_in_family'); ?></p>
                                                <?php else: ?>
                                                    <table class="table table-sm">
                                                        <thead>
                                                            <tr>
                                                                <th><?= _e('name'); ?></th>
                                                                <th><?= _e('member_number'); ?></th>
                                                                <th><?= _e('role'); ?></th>
                                                                <th><?= _e('status'); ?></th>
                                                                <th><?= _e('beneficiary'); ?></th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($familyMembersList as $fm): ?>
                                                                <tr>
                                                                    <td><?= e($fm['full_name']); ?></td>
                                                                    <td><?= e($fm['member_number']); ?></td>
                                                                    <td><span class="badge badge-royal"><?= e($fm['relationship_role']); ?></span></td>
                                                                    <td><?= e($fm['status']); ?></td>
                                                                    <td>
                                                                        <?php if ($fm['is_beneficiary']): ?>
                                                                            <span class="badge badge-warning"><?= _e('yes'); ?></span>
                                                                        <?php else: ?>
                                                                            <span class="badge badge-secondary"><?= _e('no'); ?></span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                <?php endif; ?>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?= _e('close'); ?></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Member Modals -->
    <?php foreach ($families as $f): ?>
        <div class="modal fade" id="addMemberModal-<?= $f['id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Member to <?= e($f['family_name']); ?></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                            <input type="hidden" name="action" value="add_member">
                            <input type="hidden" name="family_id" value="<?= $f['id']; ?>">
                            <div class="form-group">
                                <label>Select Member</label>
                                <select name="member_id" class="form-control" required>
                                    <option value="">Select Member</option>
                                    <?php foreach ($availableMembers as $m): ?>
                                        <option value="<?= $m['id']; ?>"><?= e($m['full_name']); ?> (<?= e($m['member_number']); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Relationship Role</label>
                                <input type="text" name="relationship_role" class="form-control" placeholder="e.g. Son, Daughter" required>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="is_beneficiary" class="form-check-input" value="1">
                                <label class="form-check-label">Beneficiary</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-success">Add Member</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php require_once '../includes/footer.php'; ?>
