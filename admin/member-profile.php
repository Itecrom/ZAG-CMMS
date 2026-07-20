<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// AUTH: allow Admin (1) and Pastor (2)
if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

if (!in_array($_SESSION['role_id'], [1, 2], true)) {
    die('Access denied.');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    die('Invalid member id.');
}

$familyEnabled = tableExists($pdo, 'families') && columnExists($pdo, 'members', 'family_id');
$familyMembersEnabled = tableExists($pdo, 'family_members') && tableExists($pdo, 'families');
$ministryDirect = columnExists($pdo, 'members', 'ministry_id');
$memberMinistryRelationEnabled = tableExists($pdo, 'member_ministries') && tableExists($pdo, 'ministries');

if ($memberMinistryRelationEnabled) {
    $ministryDirect = false;
}

// Handle updates / approvals
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $action = trim($_POST['action'] ?? '');

    if ($action === 'approve') {
        $result = approveMemberAndNotify($pdo, $id, (int) $_SESSION['user_id']);
        setFlashMessage(
            $result['success'] ? 'success' : 'error',
            $result['success'] ? 'Member approved and login credentials emailed.' : $result['message']
        );
        redirect('member-profile.php?id=' . $id);
    }

    if ($action === 'disapprove') {
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if (disapproveMember($pdo, $id, $reason, (int) $_SESSION['user_id'])) {
            setFlashMessage('warning', 'Member disapproved and moved to the disapproved list.');
        } else {
            setFlashMessage('error', 'A reason is required to disapprove a member.');
        }
        redirect('member-profile.php?id=' . $id);
    }

    if ($action === 'approve_legacy') {
        $memberStmt = $pdo->prepare("SELECT user_id, email, phone, password_hash, full_name FROM members WHERE id = ? LIMIT 1");
        $memberStmt->execute([$id]);
        $memberData = $memberStmt->fetch(PDO::FETCH_ASSOC);

        if (!$memberData) {
            die('Member not found.');
        }

        $userId = (int) ($memberData['user_id'] ?? 0);

        if ($userId === 0 && !empty($memberData['email']) && !empty($memberData['phone']) && !empty($memberData['password_hash'])) {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR phone = ? LIMIT 1");
            $check->execute([$memberData['email'], $memberData['phone']]);
            if ($check->fetch()) {
                setFlashMessage('error', 'Cannot approve member: email or phone already exists in users.');
                redirect('member-profile.php?id=' . $id);
            }

            $ins = $pdo->prepare("INSERT INTO users (role_id, full_name, email, phone, password, email_verified, failed_attempts, locked_until, status) VALUES (?, ?, ?, ?, ?, 0, 0, NULL, 'Active')");
            $ins->execute([4, $memberData['full_name'] ?? '', $memberData['email'], $memberData['phone'], $memberData['password_hash']]);
            $userId = (int) $pdo->lastInsertId();

            $pdo->prepare("UPDATE members SET user_id = ? WHERE id = ?")->execute([$userId, $id]);
        }

        $u = $pdo->prepare("UPDATE members SET status = 'Active', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $u->execute([(int) $_SESSION['user_id'], $id]);

        $memberEmailStmt = $pdo->prepare("SELECT COALESCE(m.email, u.email) AS email, COALESCE(m.full_name, u.full_name) AS full_name FROM members m LEFT JOIN users u ON u.id = m.user_id WHERE m.id = ? LIMIT 1");
        $memberEmailStmt->execute([$id]);
        $memberEmail = $memberEmailStmt->fetch(PDO::FETCH_ASSOC);

        if (!empty($memberEmail['email'])) {
            $fullName = trim($memberEmail['full_name'] ?? 'Member');
            $subject = APP_NAME . ' Registration Approved';
            $body = '<p>Dear ' . htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') . ',</p>'
                . '<p>Your membership registration has been approved.</p>'
                . '<p>You can now log in at <a href="' . APP_URL . '/auth/login.php">' . APP_URL . '/auth/login.php</a>.</p>'
                . '<p>Thank you,<br>' . htmlspecialchars(CHURCH_NAME, ENT_QUOTES, 'UTF-8') . '</p>';

            if (!sendEmail($memberEmail['email'], $subject, $body)) {
                error_log('Approval email failed for member ID ' . $id . ' to ' . $memberEmail['email']);
            }
        }

        setFlashMessage('success', 'Member approved.');
        redirect('member-profile.php?id=' . $id);
    }

    // Create system user for this member (Super Admin only)
    if ($action === 'create_user' && (int) $_SESSION['role_id'] === 1) {
        $role_for_user = (int) ($_POST['new_role_id'] ?? 4);
        $password = trim($_POST['new_password'] ?? '');

        if ($password === '') {
            setFlashMessage('error', 'Password is required to create user account.');
            redirect('member-profile.php?id=' . $id);
        }

        // Try to obtain existing contact info from members/users
        $mstmt = $pdo->prepare("SELECT user_id, full_name FROM members WHERE id = ? LIMIT 1");
        $mstmt->execute([$id]);
        $mrow = $mstmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $fullName = $mrow['full_name'] ?? '';

        if (empty($email) && !empty($mrow['user_id'])) {
            $u = $pdo->prepare("SELECT email, phone, full_name FROM users WHERE id = ? LIMIT 1");
            $u->execute([$mrow['user_id']]);
            $uro = $u->fetch(PDO::FETCH_ASSOC) ?: [];
            $email = $email ?: ($uro['email'] ?? '');
            $phone = $phone ?: ($uro['phone'] ?? '');
            $fullName = $fullName ?: ($uro['full_name'] ?? '');
        }

        // Ensure email/phone uniqueness
        $check = $pdo->prepare("SELECT id FROM users WHERE (email = ? OR phone = ?) LIMIT 1");
        $check->execute([$email, $phone]);
        if ($check->fetch()) {
            setFlashMessage('error', 'A user with that email or phone already exists.');
            redirect('member-profile.php?id=' . $id);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);

        $ins = $pdo->prepare("INSERT INTO users (role_id, full_name, email, phone, password, email_verified, failed_attempts, locked_until, status) VALUES (?, ?, ?, ?, ?, 0, 0, NULL, 'Active')");
        $ins->execute([$role_for_user, $fullName, $email, $phone, $hash]);
        $newUserId = $pdo->lastInsertId();

        // Link member to created user
        $pdo->prepare("UPDATE members SET user_id = ? WHERE id = ?")->execute([$newUserId, $id]);

        setFlashMessage('success', 'System user created and linked to member.');
        redirect('member-profile.php?id=' . $id);
    }

    if ($action === 'update') {
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $homecell_id = (int) ($_POST['homecell_id'] ?? 0);
        $ministry_id = (int) ($_POST['ministry_id'] ?? 0);
        $family_id = (int) ($_POST['family_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');

        // Update users table (if present)
        if (!empty($email) || !empty($phone)) {
            $userIdStmt = $pdo->prepare("SELECT user_id FROM members WHERE id = ?");
            $userIdStmt->execute([$id]);
            $memberUserId = (int) $userIdStmt->fetchColumn();

            if ($memberUserId > 0) {
                $up = $pdo->prepare("UPDATE users SET email = ?, phone = ? WHERE id = ?");
                $up->execute([$email, $phone, $memberUserId]);
            }

            $upMember = $pdo->prepare("UPDATE members SET email = ?, phone = ? WHERE id = ?");
            $upMember->execute([$email, $phone, $id]);
        }

        // Update members and ministry assignment
        if (($familyEnabled || $familyMembersEnabled) && $ministryDirect) {
            $upd = $pdo->prepare("UPDATE members SET homecell_id = ?, ministry_id = ?, family_id = ?, status = ? WHERE id = ?");
            $upd->execute([$homecell_id ?: null, $ministry_id ?: null, $family_id ?: null, $status ?: null, $id]);
        } elseif (($familyEnabled || $familyMembersEnabled) && !$ministryDirect) {
            $upd = $pdo->prepare("UPDATE members SET homecell_id = ?, family_id = ?, status = ? WHERE id = ?");
            $upd->execute([$homecell_id ?: null, $family_id ?: null, $status ?: null, $id]);
        } elseif (!$familyEnabled && !$familyMembersEnabled && $ministryDirect) {
            $upd = $pdo->prepare("UPDATE members SET homecell_id = ?, ministry_id = ?, status = ? WHERE id = ?");
            $upd->execute([$homecell_id ?: null, $ministry_id ?: null, $status ?: null, $id]);
        } else {
            $upd = $pdo->prepare("UPDATE members SET homecell_id = ?, status = ? WHERE id = ?");
            $upd->execute([$homecell_id ?: null, $status ?: null, $id]);
        }

        if (!$ministryDirect && $memberMinistryRelationEnabled) {
            $pdo->prepare("DELETE FROM member_ministries WHERE member_id = ?")->execute([$id]);
            if ($ministry_id > 0) {
                $insertRelation = $pdo->prepare("INSERT INTO member_ministries (member_id, ministry_id) VALUES (?, ?)");
                $insertRelation->execute([$id, $ministry_id]);
            }
        }

        setFlashMessage('success', 'Member updated.');
        redirect('member-profile.php?id=' . $id);
    }

}

$sql = "SELECT m.*, COALESCE(u.email, m.email) AS email, COALESCE(u.phone, m.phone) AS phone, u.full_name AS user_full_name,
    h.homecell_name";

if ($ministryDirect) {
    $sql .= ", min.ministry_name";
} elseif ($memberMinistryRelationEnabled) {
    $sql .= ", (
            SELECT GROUP_CONCAT(ministry_name SEPARATOR ', ')
            FROM member_ministries mm
            JOIN ministries min ON min.id = mm.ministry_id
            WHERE mm.member_id = m.id
        ) AS ministry_name,
        (
            SELECT mm.ministry_id
            FROM member_ministries mm
            WHERE mm.member_id = m.id
            LIMIT 1
        ) AS ministry_id";
}

if ($familyEnabled) {
    $sql .= ", f.family_name";
} elseif ($familyMembersEnabled) {
    $sql .= ", (SELECT f.family_name FROM families f JOIN family_members fm ON fm.family_id = f.id WHERE fm.member_id = m.id LIMIT 1) AS family_name";
}

$sql .= "
    FROM members m
    LEFT JOIN users u ON u.id = m.user_id
    LEFT JOIN homecells h ON h.id = m.homecell_id
";

if ($ministryDirect) {
    $sql .= "    LEFT JOIN ministries min ON min.id = m.ministry_id\n";
}

if ($familyEnabled) {
    $sql .= "    LEFT JOIN family f ON f.id = m.family_id\n";
} elseif ($familyMembersEnabled) {
    $sql .= "    LEFT JOIN family_members fm ON fm.member_id = m.id\n";
    $sql .= "    LEFT JOIN families f ON f.id = fm.family_id\n";
}

$sql .= "    WHERE m.id = ? LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    die('Member not found.');
}

// Load dropdowns
$homecells = $pdo->query("SELECT id, homecell_name FROM homecells ORDER BY homecell_name")->fetchAll();
$ministries = $pdo->query("SELECT id, ministry_name FROM ministries ORDER BY ministry_name")->fetchAll();
$families = [];
try {
    if ($familyEnabled) {
        $families = $pdo->query("SELECT id, family_name FROM family ORDER BY family_name")->fetchAll();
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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Member Profile | ZAG-CMMS</title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>
<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">

        <section class="content">
            <div class="container-fluid">

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= _e('member_profile'); ?>: <?= e($member['full_name'] ?? $member['user_full_name']); ?></h3>
                        <div class="card-tools">
                            <a href="members.php" class="btn btn-sm btn-secondary"><?= _e('back_to_list'); ?></a>
                        </div>
                    </div>
                    <div class="card-body">

                        <div class="row">

                            <div class="col-md-4 text-center">
                                <img src="../uploads/members/<?= e($member['profile_photo'] ?? 'default.png'); ?>" class="img-fluid rounded-circle" style="width:160px;height:160px;object-fit:cover;">
                                <h4 class="mt-3"><?= e($member['full_name'] ?? '-'); ?></h4>
                                <p class="text-muted"><?= e($member['member_number'] ?? '-'); ?></p>
                            </div>

                            <div class="col-md-8">

                                <table class="table table-striped">
                                    <tbody>
                                        <tr><th><?= _e('full_name'); ?></th><td><?= e($member['full_name'] ?? $member['user_full_name']); ?></td></tr>
                                        <tr><th><?= _e('member_number'); ?></th><td><?= e($member['member_number'] ?? '-'); ?></td></tr>
                                        <tr><th><?= _e('email'); ?></th><td><?= e($member['email'] ?? '-'); ?></td></tr>
                                        <tr><th><?= _e('phone'); ?></th><td><?= e($member['phone'] ?? '-'); ?></td></tr>
                                        <tr><th><?= _e('gender'); ?></th><td><?= e($member['gender'] ?? '-'); ?></td></tr>
                                        <tr><th><?= _e('date_of_birth'); ?></th><td><?= e($member['date_of_birth'] ?? '-'); ?></td></tr>
                                        <tr><th><?= _e('homecell'); ?></th><td><?= e($member['homecell_name'] ?? '-'); ?></td></tr>
                                        <tr><th><?= _e('ministry'); ?></th><td><?= e($member['ministry_name'] ?? '-'); ?></td></tr>
                                        <?php if ($familyEnabled): ?>
                                            <tr><th><?= _e('family'); ?></th><td><?= e($member['family_name'] ?? '-'); ?></td></tr>
                                        <?php endif; ?>
                                        <tr><th><?= _e('status'); ?></th><td><?= e($member['status'] ?? '-'); ?></td></tr>
                                        <tr><th><?= _e('joined'); ?></th><td><?= e($member['created_at'] ?? '-'); ?></td></tr>
                                    </tbody>
                                </table>

                            </div>

                        </div>

                    </div>

                    <div class="card-footer">

                        <?php if (($member['status'] ?? '') === 'Pending'): ?>
                            <form method="POST" style="display:inline-block;">
                                <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()); ?>">
                                <input type="hidden" name="action" value="approve">
                                <button class="btn btn-success"><?= _e('approve_member'); ?></button>
                            </form>
                        <?php endif; ?>

                        <?php if (($member['status'] ?? '') !== 'Disapproved'): ?>
                            <button type="button" class="btn btn-danger ml-2"
                                    onclick="openDisapproveModal(<?= (int) $member['id']; ?>)">
                                <i class="fas fa-ban"></i> <?= _e('disapprove_member'); ?>
                            </button>
                        <?php endif; ?>

                        <a href="#edit" class="btn btn-primary ml-2"><?= _e('edit_member'); ?></a>

                    </div>

                    <div class="card-body" id="edit">

                        <h5><?= _e('edit_member_details'); ?></h5>

                        <?php $flash = getFlashMessage(); if ($flash): ?>
                            <div class="alert alert-<?= e($flash['type']); ?>"><?= e($flash['message']); ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()); ?>">
                            <input type="hidden" name="action" value="update">

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label><?= _e('email'); ?></label>
                                    <input type="email" name="email" class="form-control" value="<?= e($member['email'] ?? ''); ?>">
                                </div>
                                <div class="form-group col-md-6">
                                    <label><?= _e('phone'); ?></label>
                                    <input type="text" name="phone" class="form-control" value="<?= e($member['phone'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label><?= _e('homecell'); ?></label>
                                    <select name="homecell_id" class="form-control">
                                        <option value=""><?= _e('none'); ?></option>
                                        <?php foreach ($homecells as $hc): ?>
                                            <option value="<?= $hc['id']; ?>" <?= ($member['homecell_id'] == $hc['id']) ? 'selected' : ''; ?>><?= e($hc['homecell_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-4">
                                    <label><?= _e('ministry'); ?></label>
                                    <select name="ministry_id" class="form-control">
                                        <option value=""><?= _e('none'); ?></option>
                                        <?php foreach ($ministries as $mi): ?>
                                            <option value="<?= $mi['id']; ?>" <?= ($member['ministry_id'] == $mi['id']) ? 'selected' : ''; ?>><?= e($mi['ministry_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php if ($familyEnabled): ?>
                                    <div class="form-group col-md-4">
                                        <label><?= _e('family'); ?></label>
                                        <select name="family_id" class="form-control">
                                            <option value=""><?= _e('none'); ?></option>
                                            <?php foreach ($families as $f): ?>
                                                <option value="<?= $f['id']; ?>" <?= (($member['family_id'] ?? '') == $f['id']) ? 'selected' : ''; ?>><?= e($f['family_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label><?= _e('status'); ?></label>
                                    <select name="status" class="form-control">
                                        <option value="Pending" <?= ($member['status'] === 'Pending') ? 'selected' : ''; ?>><?= _e('pending'); ?></option>
                                        <option value="Active" <?= ($member['status'] === 'Active') ? 'selected' : ''; ?>><?= _e('active'); ?></option>
                                        <option value="Transferred" <?= ($member['status'] === 'Transferred') ? 'selected' : ''; ?>><?= _e('transferred'); ?></option>
                                        <option value="Deceased" <?= ($member['status'] === 'Deceased') ? 'selected' : ''; ?>><?= _e('deceased'); ?></option>
                                    </select>
                                </div>
                            </div>

                            <button class="btn btn-primary"><?= _e('save_changes'); ?></button>

                        </form>

                    </div>
                </div>

            </div>
        </section>

    </div>

    <?php require_once '../includes/footer.php'; ?>

    <?php require_once '../includes/disapprove-modal.php'; ?>

</div>

</body>
</html>
