<?php
declare(strict_types=1);

// Redirect to the new families management page
redirect('families.php');

/*
|--------------------------------------------------------------------------
| SEARCH MEMBERS
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT id, member_number, full_name, status
    FROM members
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND full_name LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$members = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| HANDLE RELATIONSHIP CREATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $memberId   = (int) $_POST['member_id'];
    $relatedIds = array_values(array_filter(array_map('intval', $_POST['related_ids'] ?? [])));
    $relation   = $_POST['relationship'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    if (empty($relatedIds)) {
        die('Please select at least one member to link.');
    }

    if (!in_array($relation, ['spouse', 'child', 'parent'], true)) {
        die('Invalid relationship type.');
    }

    $existingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM member_relationships WHERE member_id = ?');
    $existingCountStmt->execute([$memberId]);
    $existingCount = (int) $existingCountStmt->fetchColumn();
    $selectedCount = count($relatedIds);

    if ($existingCount + $selectedCount > 10) {
        die('A member can only be linked to a maximum of 10 members.');
    }

    $uniqueRelatedIds = [];
    foreach ($relatedIds as $relatedId) {
        if ($relatedId <= 0 || $relatedId === $memberId) {
            continue;
        }
        if (!in_array($relatedId, $uniqueRelatedIds, true)) {
            $uniqueRelatedIds[] = $relatedId;
        }
    }

    if (empty($uniqueRelatedIds)) {
        die('No valid members were selected.');
    }

    $pdo->beginTransaction();

    $insert = $pdo->prepare('INSERT INTO member_relationships (member_id, related_member_id, relationship) VALUES (?, ?, ?)');
    $insertedCount = 0;

    foreach ($uniqueRelatedIds as $relatedId) {
        $check = $pdo->prepare('SELECT id FROM member_relationships WHERE member_id = ? AND related_member_id = ? AND relationship = ?');
        $check->execute([$memberId, $relatedId, $relation]);

        if ($check->fetch()) {
            continue;
        }

        $insert->execute([$memberId, $relatedId, $relation]);
        $insertedCount++;

        if ($relation === 'spouse') {
            $insert->execute([$relatedId, $memberId, 'spouse']);
        }
    }

    $pdo->commit();

    if ($insertedCount === 0) {
        setFlashMessage('warning', 'All selected relationships already existed.');
    } else {
        setFlashMessage('success', 'Relationships saved successfully.');
    }

    redirect('family.php');
}

$flash = getFlashMessage();
$csrf = generateCsrfToken();

$familyGroups = [];
try {
    if (tableExists($pdo, 'member_relationships')) {
        $familyStmt = $pdo->prepare("SELECT mr.relationship, mr.member_id, mr.related_member_id,
                m1.id AS anchor_id, m1.full_name AS anchor_name, m1.member_number AS anchor_number,
                m2.full_name AS linked_name, m2.member_number AS linked_number
            FROM member_relationships mr
            JOIN members m1 ON m1.id = mr.member_id
            JOIN members m2 ON m2.id = mr.related_member_id
            ORDER BY m1.full_name, m2.full_name");
        $familyStmt->execute();
        $rawLinks = $familyStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $groupMap = [];
        foreach ($rawLinks as $link) {
            $anchorId = (int) ($link['anchor_id'] ?? 0);
            $anchorName = trim((string) ($link['anchor_name'] ?? ''));
            $anchorNumber = trim((string) ($link['anchor_number'] ?? ''));
            $linkedName = trim((string) ($link['linked_name'] ?? ''));
            $linkedNumber = trim((string) ($link['linked_number'] ?? ''));
            $relationship = ucfirst((string) ($link['relationship'] ?? 'Related'));

            if (!isset($groupMap[$anchorId])) {
                $groupMap[$anchorId] = [
                    'id' => $anchorId,
                    'name' => $anchorName !== '' ? trim((string) preg_replace('/^.*\s+/', '', $anchorName)) . ' Family' : 'Family Group',
                    'number' => $anchorNumber,
                    'members' => [],
                ];
            }

            if ($linkedName !== '') {
                $groupMap[$anchorId]['members'][] = [
                    'name' => $linkedName,
                    'number' => $linkedNumber,
                    'relationship' => $relationship,
                ];
            }
        }

        $familyGroups = array_values($groupMap);
    }
} catch (Exception $e) {
    $familyGroups = [];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Family System | ZAG-CMMS</title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">

        <h3>Family Relationship Management</h3>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-users"></i> Family Groups</h5>
            </div>
            <div class="card-body">
                <?php if (empty($familyGroups)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle"></i> No family links have been created yet.
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($familyGroups as $index => $group): ?>
                            <div class="col-md-6 mb-3">
                                <button type="button" class="btn btn-outline-primary btn-block text-left p-3 h-100" data-toggle="modal" data-target="#familyAdminModal-<?= $index; ?>">
                                    <h5 class="mb-1"><?= e($group['name'] ?: 'Family Group'); ?></h5>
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
            <div class="modal fade" id="familyAdminModal-<?= $index; ?>" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><?= e($group['name'] ?: 'Family Group'); ?></h5>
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

        <!-- SEARCH -->
        <form method="GET" class="mb-3">
            <input type="text" name="search" class="form-control"
                   placeholder="Search member..."
                   value="<?= e($search); ?>">
        </form>

        <!-- TABLE -->
        <div class="card">

            <div class="card-body table-responsive">

                <table class="table table-bordered">

                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Status</th>
                            <th>Link Family</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($members as $m): ?>

                            <tr>

                                <td>
                                    <?= e($m['full_name']); ?><br>
                                    <small><?= e($m['member_number']); ?></small>
                                </td>

                                <td><?= e($m['status']); ?></td>

                                <td>

                                    <form method="POST" class="form-inline">

                                        <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                        <input type="hidden" name="member_id" value="<?= $m['id']; ?>">

                                        <!-- RELATED MEMBER -->
                                        <select name="related_ids[]" class="form-control mr-2" multiple size="6" required>
                                            <option value="">Select up to 10 members</option>
                                            <?php foreach ($members as $r): ?>
                                                <option value="<?= $r['id']; ?>">
                                                    <?= e($r['full_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <!-- RELATION -->
                                        <select name="relationship" class="form-control mr-2" required>
                                            <option value="spouse">Spouse</option>
                                            <option value="child">Child</option>
                                            <option value="parent">Parent</option>
                                        </select>

                                        <button class="btn btn-primary btn-sm">
                                            Link (Up to 10)
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <?php require_once '../includes/footer.php'; ?>