<?php

declare(strict_types=1);

require_once '../includes/init.php';
require_once '../includes/functions.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (MEMBER ONLY)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

if (!in_array((int)$_SESSION['role_id'], [1, 2, 3, 4], true)) {
    die("Access denied.");
}

$userId = (int) $_SESSION['user_id'];

// Get member ID
$memberStmt = $pdo->prepare("SELECT id FROM members WHERE user_id = ? LIMIT 1");
$memberStmt->execute([$userId]);
$member = $memberStmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die("Member profile not found.");
}

$memberId = (int) $member['id'];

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
        redirect('member/families.php');
    }

    if ($homecellId <= 0) {
        setFlashMessage('danger', 'Please select a homecell.');
        redirect('member/families.php');
    }

    if (empty($memberIds)) {
        setFlashMessage('danger', 'Please select at least one family member.');
        redirect('member/families.php');
    }

    // Create family
    $stmt = $pdo->prepare("
        INSERT INTO families (family_name, homecell_id, created_by)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$familyName, $homecellId, $userId]);
    $familyId = (int) $pdo->lastInsertId();

    // Add creator as first member (father/mother role)
    $stmt = $pdo->prepare("
        INSERT INTO family_members (family_id, member_id, relationship_role, is_beneficiary)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$familyId, $memberId, 'Creator', 0]);

    // Add selected members
    $insert = $pdo->prepare("
        INSERT INTO family_members (family_id, member_id, relationship_role, is_beneficiary)
        VALUES (?, ?, ?, ?)
    ");

    foreach ($memberIds as $index => $selectedMemberId) {
        if ($selectedMemberId <= 0 || $selectedMemberId === $memberId) {
            continue;
        }

        $role = $relationshipRoles[$index] ?? 'Member';
        $beneficiary = isset($isBeneficiary[$index]) ? 1 : 0;

        $insert->execute([$familyId, $selectedMemberId, $role, $beneficiary]);
    }

    logAudit($pdo, $userId, 'CREATE_FAMILY', "Created family: {$familyName}");
    setFlashMessage('success', 'Family created successfully!');
    redirect('member/families.php');
}

/*
|--------------------------------------------------------------------------
| HANDLE ADD MEMBER TO EXISTING FAMILY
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
        redirect('member/families.php');
    }

    // Verify user is either creator or member of the family
    $check = $pdo->prepare("
        SELECT id FROM families 
        WHERE id = ? AND (created_by = ? OR id IN (SELECT family_id FROM family_members WHERE member_id = ?))
        LIMIT 1
    ");
    $check->execute([$familyId, $userId, $memberId]);
    if (!$check->fetch()) {
        setFlashMessage('danger', 'You do not have permission to modify this family.');
        redirect('member/families.php');
    }

    // Check if already in family
    $exists = $pdo->prepare("SELECT id FROM family_members WHERE family_id = ? AND member_id = ? LIMIT 1");
    $exists->execute([$familyId, $memberIdToAdd]);
    if ($exists->fetch()) {
        setFlashMessage('warning', 'This member is already in the family.');
        redirect('member/families.php');
    }

    $stmt = $pdo->prepare("
        INSERT INTO family_members (family_id, member_id, relationship_role, is_beneficiary)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$familyId, $memberIdToAdd, $relationshipRole, $beneficiary]);

    logAudit($pdo, $userId, 'ADD_FAMILY_MEMBER', "Added member ID {$memberIdToAdd} to family ID {$familyId}");
    setFlashMessage('success', 'Member added to family successfully!');
    redirect('member/families.php');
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
        redirect('member/families.php');
    }

    // Verify user is either creator or member of the family
    $check = $pdo->prepare("
        SELECT id FROM families 
        WHERE id = ? AND (created_by = ? OR id IN (SELECT family_id FROM family_members WHERE member_id = ?))
        LIMIT 1
    ");
    $check->execute([$familyId, $userId, $memberId]);
    if (!$check->fetch()) {
        setFlashMessage('danger', 'You do not have permission to edit this family.');
        redirect('member/families.php');
    }

    $stmt = $pdo->prepare("
        UPDATE families 
        SET family_name = ?, homecell_id = ?
        WHERE id = ?
    ");
    $stmt->execute([$familyName, $homecellId > 0 ? $homecellId : null, $familyId]);

    logAudit($pdo, $userId, 'EDIT_FAMILY', "Updated family ID {$familyId}");
    setFlashMessage('success', 'Family updated successfully!');
    redirect('member/families.php');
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
        redirect('member/families.php');
    }

    // Verify user is either creator or member of the family
    $check = $pdo->prepare("
        SELECT id FROM families 
        WHERE id = ? AND (created_by = ? OR id IN (SELECT family_id FROM family_members WHERE member_id = ?))
        LIMIT 1
    ");
    $check->execute([$familyId, $userId, $memberId]);
    if (!$check->fetch()) {
        setFlashMessage('danger', 'You do not have permission to modify this family.');
        redirect('member/families.php');
    }

    // Don't allow removing the creator
    $creatorCheck = $pdo->prepare("SELECT created_by FROM families WHERE id = ? LIMIT 1");
    $creatorCheck->execute([$familyId]);
    $creatorId = (int) $creatorCheck->fetchColumn();
    if ($memberIdToRemove === $creatorId) {
        setFlashMessage('danger', 'Cannot remove the family creator.');
        redirect('member/families.php');
    }

    $stmt = $pdo->prepare("DELETE FROM family_members WHERE family_id = ? AND member_id = ?");
    $stmt->execute([$familyId, $memberIdToRemove]);

    logAudit($pdo, $userId, 'REMOVE_FAMILY_MEMBER', "Removed member ID {$memberIdToRemove} from family ID {$familyId}");
    setFlashMessage('success', 'Member removed from family successfully!');
    redirect('member/families.php');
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
        redirect('member/families.php');
    }

    // Only the creator may delete the family
    $check = $pdo->prepare("SELECT id FROM families WHERE id = ? AND created_by = ? LIMIT 1");
    $check->execute([$familyId, $userId]);
    if (!$check->fetch()) {
        setFlashMessage('danger', 'You do not have permission to delete this family.');
        redirect('member/families.php');
    }

    $delMembers = $pdo->prepare("DELETE FROM family_members WHERE family_id = ?");
    $delMembers->execute([$familyId]);

    $delFamily = $pdo->prepare("DELETE FROM families WHERE id = ?");
    $delFamily->execute([$familyId]);

    logAudit($pdo, $userId, 'DELETE_FAMILY', "Deleted family ID {$familyId}");
    setFlashMessage('success', 'Family deleted successfully!');
    redirect('member/families.php');
}

/*
|--------------------------------------------------------------------------
| LOAD DATA
|--------------------------------------------------------------------------
*/

// Get user's families
$families = $pdo->prepare("
    SELECT f.*, h.homecell_name, m.full_name as creator_name,
           COUNT(fm.id) as member_count
    FROM families f
    LEFT JOIN homecells h ON h.id = f.homecell_id
    LEFT JOIN members m ON m.user_id = f.created_by
    LEFT JOIN family_members fm ON fm.family_id = f.id
    WHERE f.created_by = ?
    GROUP BY f.id
    ORDER BY f.created_at DESC
");
$families->execute([$userId]);
$myFamilies = $families->fetchAll(PDO::FETCH_ASSOC);

// Get family members for each family the user created
$myFamilyMembers = [];
foreach ($myFamilies as $family) {
    $membersStmt = $pdo->prepare("
        SELECT fm.id as fm_id, fm.relationship_role, fm.is_beneficiary, m.full_name, m.member_number, m.id as member_id
        FROM family_members fm
        JOIN members m ON m.id = fm.member_id
        WHERE fm.family_id = ?
        ORDER BY fm.relationship_role ASC, m.full_name ASC
    ");
    $membersStmt->execute([$family['id']]);
    $myFamilyMembers[$family['id']] = $membersStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get families where this member is included (but not creator)
$memberFamilies = $pdo->prepare("
    SELECT f.*, h.homecell_name, fm.relationship_role, fm.is_beneficiary,
           m.full_name as creator_name
    FROM family_members fm
    JOIN families f ON f.id = fm.family_id
    LEFT JOIN homecells h ON h.id = f.homecell_id
    LEFT JOIN members m ON m.user_id = f.created_by
    WHERE fm.member_id = ? AND f.created_by != ?
    ORDER BY f.created_at DESC
");
$memberFamilies->execute([$memberId, $userId]);
$includedFamilies = $memberFamilies->fetchAll(PDO::FETCH_ASSOC);

// Get family members for each family the user belongs to
$includedFamilyMembers = [];
foreach ($includedFamilies as $family) {
    $membersStmt = $pdo->prepare("
        SELECT fm.id as fm_id, fm.relationship_role, fm.is_beneficiary, m.full_name, m.member_number, m.id as member_id
        FROM family_members fm
        JOIN members m ON m.id = fm.member_id
        WHERE fm.family_id = ?
        ORDER BY fm.relationship_role ASC, m.full_name ASC
    ");
    $membersStmt->execute([$family['id']]);
    $includedFamilyMembers[$family['id']] = $membersStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get homecells for dropdown
$homecells = $pdo->query("SELECT id, homecell_name FROM homecells WHERE status = 'Active' ORDER BY homecell_name")->fetchAll();

// Get approved members for selection (excluding current user)
$approvedMembers = $pdo->prepare("
    SELECT m.id, m.full_name, m.member_number, m.status
    FROM members m
    WHERE m.user_id != ? AND m.status = 'Active'
    ORDER BY m.full_name ASC
");
$approvedMembers->execute([$userId]);
$availableMembers = $approvedMembers->fetchAll(PDO::FETCH_ASSOC);

$flash = getFlashMessage();
$csrf = generateCsrfToken();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Families | <?= APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>
<body class="hold-transition">
<div class="wrapper">
    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">
        <h3><i class="fas fa-users"></i> My Families</h3>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <!-- CREATE FAMILY -->
        <div class="card mb-4">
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
                    </div>

                    <div class="form-group">
                        <label>Select Family Members</label>
                        <select name="family_members[]" class="form-control" multiple size="8" required>
                            <?php foreach ($availableMembers as $m): ?>
                                <option value="<?= $m['id']; ?>">
                                    <?= e($m['full_name']); ?> (<?= e($m['member_number']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Hold Ctrl to select multiple members</small>
                    </div>

                    <div class="form-group">
                        <label>Relationship Roles (comma-separated, in same order as members above)</label>
                        <input type="text" name="relationship_roles[]" class="form-control mb-2" placeholder="e.g. Son, Daughter, Beneficiary">
                        <small class="form-text text-muted">You can add multiple rows if needed</small>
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

        <!-- MY FAMILIES -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-home"></i> Families I Created</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($myFamilies)): ?>
                            <p class="text-muted">You haven't created any families yet.</p>
                        <?php else: ?>
                            <?php foreach ($myFamilies as $family): ?>
                                <div class="card mb-2">
                                    <div class="card-body">
                                        <h6><?= e($family['family_name']); ?></h6>
                                        <p class="mb-1"><strong>Homecell:</strong> <?= e($family['homecell_name'] ?? 'N/A'); ?></p>
                                        <p class="mb-1"><strong>Members:</strong> <?= (int) $family['member_count']; ?></p>
                                        <p class="mb-1"><strong>Created by:</strong> <?= e($family['creator_name'] ?? 'Unknown'); ?></p>
                                        <p class="mb-2"><strong>Created:</strong> <?= date('d M Y', strtotime($family['created_at'])); ?></p>

                                        <!-- View Members Button -->
                                        <button type="button" class="btn btn-sm btn-outline-primary mr-1" data-toggle="modal" data-target="#familyViewModal-<?= $family['id']; ?>">
                                            <i class="fas fa-eye"></i> View Members
                                        </button>

                                        <!-- Edit Family Form -->
                                        <form method="POST" class="mb-2">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                            <input type="hidden" name="action" value="edit_family">
                                            <input type="hidden" name="family_id" value="<?= $family['id']; ?>">
                                            <div class="form-row">
                                                <div class="col-md-5">
                                                    <input type="text" name="family_name" class="form-control form-control-sm" value="<?= e($family['family_name']); ?>" required>
                                                </div>
                                                <div class="col-md-5">
                                                    <select name="homecell_id" class="form-control form-control-sm">
                                                        <option value="">Select Homecell</option>
                                                        <?php foreach ($homecells as $h): ?>
                                                            <option value="<?= $h['id']; ?>" <?= ($h['id'] == $family['homecell_id']) ? 'selected' : ''; ?>>
                                                                <?= e($h['homecell_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="submit" class="btn btn-sm btn-primary btn-block">Update</button>
                                                </div>
                                            </div>
                                        </form>

                                        <!-- Add Member Form -->
                                        <form method="POST" class="form-inline mb-2">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                            <input type="hidden" name="action" value="add_member">
                                            <input type="hidden" name="family_id" value="<?= $family['id']; ?>">

                                            <select name="member_id" class="form-control mr-2" required>
                                                <option value="">Select Member</option>
                                                <?php foreach ($availableMembers as $m): ?>
                                                    <option value="<?= $m['id']; ?>"><?= e($m['full_name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>

                                            <input type="text" name="relationship_role" class="form-control mr-2" placeholder="Role" required>

                                            <div class="form-check mr-2">
                                                <input type="checkbox" name="is_beneficiary" class="form-check-input" value="1">
                                                <label class="form-check-label">Beneficiary</label>
                                            </div>

                                            <button type="submit" class="btn btn-sm btn-success">Add</button>
                                        </form>

                                        <!-- Delete Family -->
                                        <form method="POST" class="mt-2" onsubmit="return confirm('Are you sure you want to delete this family?');">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                            <input type="hidden" name="action" value="delete_family">
                                            <input type="hidden" name="family_id" value="<?= $family['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i> Delete Family
                                            </button>
                                        </form>

                                        <!-- Family Members List with Remove -->
                                        <?php if (!empty($myFamilyMembers[$family['id']])): ?>
                                            <div class="mt-2">
                                                <small class="text-muted"><strong>Members:</strong></small>
                                                <?php foreach ($myFamilyMembers[$family['id']] as $fm): ?>
                                                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                                        <small>
                                                            <?= e($fm['full_name']); ?>
                                                            <span class="badge badge-info ml-1"><?= e($fm['relationship_role']); ?></span>
                                                            <?php if ($fm['is_beneficiary']): ?>
                                                                <span class="badge badge-warning ml-1">Beneficiary</span>
                                                            <?php endif; ?>
                                                        </small>
                                                        <?php if ($fm['member_id'] != $memberId): ?>
                                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this member?')">
                                                                <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                                                <input type="hidden" name="action" value="remove_member">
                                                                <input type="hidden" name="family_id" value="<?= $family['id']; ?>">
                                                                <input type="hidden" name="member_id_to_remove" value="<?= $fm['member_id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-danger py-0 px-1">&times;</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title"><i class="fas fa-user-friends"></i> Families I Belong To</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($includedFamilies)): ?>
                            <p class="text-muted">You are not part of any other families.</p>
                        <?php else: ?>
                            <?php foreach ($includedFamilies as $family): ?>
                                <div class="card mb-2">
                                    <div class="card-body">
                                        <h6><?= e($family['family_name']); ?></h6>
                                        <p class="mb-1"><strong>Created by:</strong> <?= e($family['creator_name'] ?? 'Unknown'); ?></p>
                                        <p class="mb-1"><strong>Homecell:</strong> <?= e($family['homecell_name'] ?? 'N/A'); ?></p>
                                        <p class="mb-1">
                                            <span class="badge badge-info"><?= e($family['relationship_role']); ?></span>
                                            <?php if ($family['is_beneficiary']): ?>
                                                <span class="badge badge-warning">Beneficiary</span>
                                            <?php endif; ?>
                                        </p>

                                        <!-- View Members Button -->
                                        <button type="button" class="btn btn-sm btn-outline-primary mr-1" data-toggle="modal" data-target="#familyViewModal-<?= $family['id']; ?>">
                                            <i class="fas fa-eye"></i> View Members
                                        </button>

                                        <!-- Add Member Form -->
                                        <form method="POST" class="form-inline mt-2 mb-2">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                            <input type="hidden" name="action" value="add_member">
                                            <input type="hidden" name="family_id" value="<?= $family['id']; ?>">

                                            <select name="member_id" class="form-control mr-2" required>
                                                <option value="">Select Member</option>
                                                <?php foreach ($availableMembers as $m): ?>
                                                    <option value="<?= $m['id']; ?>"><?= e($m['full_name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>

                                            <input type="text" name="relationship_role" class="form-control mr-2" placeholder="Role" required>

                                            <div class="form-check mr-2">
                                                <input type="checkbox" name="is_beneficiary" class="form-check-input" value="1">
                                                <label class="form-check-label">Beneficiary</label>
                                            </div>

                                            <button type="submit" class="btn btn-sm btn-success">Add</button>
                                        </form>

                                        <!-- Edit Family Form -->
                                        <form method="POST" class="mt-2">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                            <input type="hidden" name="action" value="edit_family">
                                            <input type="hidden" name="family_id" value="<?= $family['id']; ?>">
                                            <div class="form-row">
                                                <div class="col-md-5">
                                                    <input type="text" name="family_name" class="form-control form-control-sm" value="<?= e($family['family_name']); ?>" required>
                                                </div>
                                                <div class="col-md-5">
                                                    <select name="homecell_id" class="form-control form-control-sm">
                                                        <option value="">Select Homecell</option>
                                                        <?php foreach ($homecells as $h): ?>
                                                            <option value="<?= $h['id']; ?>" <?= ($h['id'] == $family['homecell_id']) ? 'selected' : ''; ?>>
                                                                <?= e($h['homecell_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <button type="submit" class="btn btn-sm btn-primary btn-block">Update</button>
                                                </div>
                                            </div>
                                        </form>

                                        <!-- Family Members List with Remove -->
                                        <?php if (!empty($includedFamilyMembers[$family['id']])): ?>
                                            <div class="mt-2">
                                                <small class="text-muted"><strong>Members:</strong></small>
                                                <?php foreach ($includedFamilyMembers[$family['id']] as $fm): ?>
                                                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                                        <small>
                                                            <?= e($fm['full_name']); ?>
                                                            <span class="badge badge-info ml-1"><?= e($fm['relationship_role']); ?></span>
                                                            <?php if ($fm['is_beneficiary']): ?>
                                                                <span class="badge badge-warning ml-1">Beneficiary</span>
                                                            <?php endif; ?>
                                                        </small>
                                                        <?php if ($fm['member_id'] != $memberId): ?>
                                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this member?')">
                                                                <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                                                <input type="hidden" name="action" value="remove_member">
                                                                <input type="hidden" name="family_id" value="<?= $family['id']; ?>">
                                                                <input type="hidden" name="member_id_to_remove" value="<?= $fm['member_id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-danger py-0 px-1">&times;</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Family Members View Modals -->
    <?php foreach ($myFamilies as $family): ?>
        <div class="modal fade" id="familyViewModal-<?= $family['id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?= e($family['family_name']); ?> - Members</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <?php if (!empty($myFamilyMembers[$family['id']])): ?>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Member #</th>
                                        <th>Role</th>
                                        <th>Beneficiary</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($myFamilyMembers[$family['id']] as $fm): ?>
                                        <tr>
                                            <td><?= e($fm['full_name']); ?></td>
                                            <td><?= e($fm['member_number']); ?></td>
                                            <td><span class="badge badge-info"><?= e($fm['relationship_role']); ?></span></td>
                                            <td>
                                                <?php if ($fm['is_beneficiary']): ?>
                                                    <span class="badge badge-warning">Yes</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">No</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted">No members in this family yet.</p>
                        <?php endif; ?>

                        <hr>
                        <h6>Add Member</h6>
                        <form method="POST" class="form-inline">
                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                            <input type="hidden" name="action" value="add_member">
                            <input type="hidden" name="family_id" value="<?= $family['id']; ?>">
                            <select name="member_id" class="form-control mr-2" required>
                                <option value="">Select Member</option>
                                <?php foreach ($availableMembers as $m): ?>
                                    <option value="<?= $m['id']; ?>"><?= e($m['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="relationship_role" class="form-control mr-2" placeholder="Role" required>
                            <div class="form-check mr-2">
                                <input type="checkbox" name="is_beneficiary" class="form-check-input" value="1">
                                <label class="form-check-label">Beneficiary</label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-success">Add</button>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php foreach ($includedFamilies as $family): ?>
        <div class="modal fade" id="familyViewModal-<?= $family['id']; ?>" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?= e($family['family_name']); ?> - Members</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <?php if (!empty($includedFamilyMembers[$family['id']])): ?>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Member #</th>
                                        <th>Role</th>
                                        <th>Beneficiary</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($includedFamilyMembers[$family['id']] as $fm): ?>
                                        <tr>
                                            <td><?= e($fm['full_name']); ?></td>
                                            <td><?= e($fm['member_number']); ?></td>
                                            <td><span class="badge badge-info"><?= e($fm['relationship_role']); ?></span></td>
                                            <td>
                                                <?php if ($fm['is_beneficiary']): ?>
                                                    <span class="badge badge-warning">Yes</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">No</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted">No members in this family yet.</p>
                        <?php endif; ?>

                        <hr>
                        <h6>Add Member</h6>
                        <form method="POST" class="form-inline">
                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                            <input type="hidden" name="action" value="add_member">
                            <input type="hidden" name="family_id" value="<?= $family['id']; ?>">
                            <select name="member_id" class="form-control mr-2" required>
                                <option value="">Select Member</option>
                                <?php foreach ($availableMembers as $m): ?>
                                    <option value="<?= $m['id']; ?>"><?= e($m['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="relationship_role" class="form-control mr-2" placeholder="Role" required>
                            <div class="form-check mr-2">
                                <input type="checkbox" name="is_beneficiary" class="form-check-input" value="1">
                                <label class="form-check-label">Beneficiary</label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-success">Add</button>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php require_once '../includes/footer.php'; ?>

</div>

</body>

</html>
