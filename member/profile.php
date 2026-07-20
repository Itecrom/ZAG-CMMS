<?php

declare(strict_types=1);

require_once '../includes/init.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (ALL ROLES)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    redirect('../auth/login.php');
}

$currentRole = (int) ($_SESSION['role_id'] ?? 0);

/*
|--------------------------------------------------------------------------
| GET MEMBER DATA
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT m.*, COALESCE(u.email, m.email) AS email, COALESCE(u.phone, m.phone) AS phone
    FROM members m
    LEFT JOIN users u ON u.id = m.user_id
    WHERE m.user_id = ?
    LIMIT 1
");

$stmt->execute([$_SESSION['user_id']]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    $userInfo = $pdo->prepare("SELECT email, phone, full_name FROM users WHERE id = ? LIMIT 1");
    $userInfo->execute([$_SESSION['user_id']]);
    $userInfo = $userInfo->fetch(PDO::FETCH_ASSOC);

    if ($userInfo) {
        $fallback = $pdo->prepare("SELECT * FROM members WHERE email = ? OR phone = ? LIMIT 1");
        $fallback->execute([$userInfo['email'] ?? '', $userInfo['phone'] ?? '']);
        $member = $fallback->fetch(PDO::FETCH_ASSOC);

        if ($member && !empty($member['id'])) {
            $pdo->prepare("UPDATE members SET user_id = ? WHERE id = ?")->execute([$_SESSION['user_id'], $member['id']]);
            $member['email'] = $userInfo['email'] ?? $member['email'];
            $member['phone'] = $userInfo['phone'] ?? $member['phone'];
        } else {
            // Create a member record for non-member roles (admin, pastor, homecell pastor)
            $insert = $pdo->prepare("
                INSERT INTO members (full_name, email, phone, user_id, member_number, status, homecell_id, current_residence, occupation, workplace, profile_photo, created_at)
                VALUES (?, ?, ?, ?, ?, 'Active', NULL, '', '', '', 'default.png', NOW())
            ");
            $insert->execute([
                $userInfo['full_name'] ?? 'Unknown',
                $userInfo['email'] ?? '',
                $userInfo['phone'] ?? '',
                $_SESSION['user_id'],
                'USR-' . str_pad((string)$_SESSION['user_id'], 5, '0', STR_PAD_LEFT)
            ]);

            $member = $pdo->query("SELECT * FROM members WHERE user_id = " . (int)$_SESSION['user_id'] . " LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        }
    }
}

if (!$member) {
    die("Member profile not found. Please contact the administrator.");
}

// Determine dashboard link based on role
$dashboardLink = '../member/dashboard.php';
if ($currentRole === 1) {
    $dashboardLink = '../admin/dashboard.php';
} elseif ($currentRole === 2) {
    $dashboardLink = '../pastor/dashboard.php';
} elseif ($currentRole === 3) {
    $dashboardLink = '../homecell/dashboard.php';
}

/*
|--------------------------------------------------------------------------
| UPDATE PROFILE (LIMITED FIELDS ONLY)
|--------------------------------------------------------------------------
*/

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $fullName   = trim($_POST['full_name'] ?? '');
    $gender     = trim($_POST['gender'] ?? '');
    $dob        = trim($_POST['dob'] ?? '');
    $marital    = trim($_POST['marital_status'] ?? '');
    $homeOrigin = trim($_POST['home_of_origin'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $residence  = trim($_POST['residence'] ?? '');
    $occupation = trim($_POST['occupation'] ?? '');
    $workplace  = trim($_POST['workplace'] ?? '');

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    $pattern = '/^(?:\+265|0)(77|88|99|98)[0-9]{7}$/';

    if (!preg_match($pattern, str_replace(' ', '', $phone))) {
        $errors[] = "Invalid phone number format.";
    }

    if ($fullName === '') {
        $errors[] = "Full name is required.";
    }

    if (!in_array($gender, ['Male', 'Female'], true)) {
        $errors[] = "Invalid gender selection.";
    }

    if ($dob === '') {
        $errors[] = "Date of birth is required.";
    }

    if (!in_array($marital, ['Single', 'Married', 'Widowed', 'Divorced'], true)) {
        $errors[] = "Invalid marital status selection.";
    }

    if ($residence === '') {
        $errors[] = "Residence is required.";
    }

    /*
    |--------------------------------------------------------------------------
    | HANDLE PHOTO UPDATE
    |--------------------------------------------------------------------------
    */

    $photoName = $member['profile_photo'];

    if (!empty($_FILES['photo']['name'])) {

        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $errors[] = "Invalid image format.";
        }

        if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
            $errors[] = "Image too large (max 2MB).";
        }

        if (empty($errors)) {

            $photoName = uniqid('member_') . '.' . $ext;

            $path = '../uploads/members/';

            if (!is_dir($path)) {
                mkdir($path, 0777, true);
            }

            move_uploaded_file(
                $_FILES['photo']['tmp_name'],
                $path . $photoName
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE DATABASE
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        // update users table (phone and full_name)
        $stmt = $pdo->prepare("
            UPDATE users
            SET phone = ?,
                full_name = ?
            WHERE id = ?
        ");
        $stmt->execute([$phone, $fullName, $_SESSION['user_id']]);

        // update members table
        $stmt = $pdo->prepare("
            UPDATE members
            SET full_name = ?,
                gender = ?,
                date_of_birth = ?,
                marital_status = ?,
                home_of_origin = ?,
                current_residence = ?,
                occupation = ?,
                workplace = ?,
                profile_photo = ?
            WHERE user_id = ?
        ");

        $stmt->execute([
            $fullName,
            $gender,
            $dob,
            $marital,
            $homeOrigin,
            $residence,
            $occupation,
            $workplace,
            $photoName,
            $_SESSION['user_id']
        ]);

        setFlashMessage('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
}

$flash = getFlashMessage();
$csrf = generateCsrfToken();

/*
|--------------------------------------------------------------------------
| LOAD RELATED DATA
|--------------------------------------------------------------------------
*/

$homecell = $pdo->prepare("SELECT homecell_name FROM homecells WHERE id = ?");
$homecell->execute([$member['homecell_id']]);
$homecellName = $homecell->fetchColumn();

// Load family members
$familyMembers = [];
try {
    if (tableExists($pdo, 'families') && tableExists($pdo, 'family_members')) {
        $stmt = $pdo->prepare("
            SELECT fm.relationship_role, fm.is_beneficiary, m.full_name, m.member_number, f.family_name
            FROM family_members fm
            JOIN members m ON m.id = fm.member_id
            JOIN families f ON f.id = fm.family_id
            WHERE fm.member_id = ?
            ORDER BY f.family_name ASC, fm.relationship_role ASC
        ");
        $stmt->execute([$member['id']]);
        $familyMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $familyMembers = [];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | <?= APP_NAME; ?></title>

    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">

</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper p-4">

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']); ?>">
                <?= e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <div class="card">

            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user"></i> My Profile</h3>
            </div>

            <div class="card-body">

                <div class="row">

                    <!-- PROFILE IMAGE -->
                    <div class="col-md-4 text-center">

                        <img src="<?= APP_URL; ?>/uploads/members/<?= e($member['profile_photo'] ?: 'default.png'); ?>"
                             class="img-fluid rounded-circle"
                             style="width:180px;height:180px;object-fit:cover;">

                        <h4 class="mt-3" style="color: #1e3a8a;"><?= e($member['full_name']); ?></h4>
                        <p class="text-muted"><?= e($member['member_number']); ?></p>
                        <p><strong>Homecell:</strong> <?= e($homecellName); ?></p>
                        <p><strong>Status:</strong> <?= e($member['status']); ?></p>

                        <?php if (!empty($familyMembers)): ?>
                            <hr>
                            <h6 class="mt-3"><i class="fas fa-users"></i> Family Members</h6>
                            <?php
                            $currentFamily = '';
                            foreach ($familyMembers as $fm):
                                if ($fm['family_name'] !== $currentFamily):
                                    if ($currentFamily !== '') echo '</ul>';
                            ?>
                                <p class="mb-1"><strong><?= e($fm['family_name']); ?></strong></p>
                                <ul class="list-unstyled">
                            <?php
                                    $currentFamily = $fm['family_name'];
                                endif;
                            ?>
                                <li class="mb-1">
                                    <?= e($fm['full_name']); ?>
                                    <span class="badge badge-royal"><?= e($fm['relationship_role']); ?></span>
                                    <?php if ($fm['is_beneficiary']): ?>
                                        <span class="badge badge-warning">Beneficiary</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach;
                            if ($currentFamily !== '') echo '</ul>';
                            ?>
                        <?php endif; ?>

                    </div>

                    <!-- INFO -->
                    <div class="col-md-8">

                        <form method="POST" enctype="multipart/form-data">

                            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">

                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger">
                                    <?php foreach ($errors as $error): ?>
                                        <div><?= e($error); ?></div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" class="form-control"
                                       value="<?= e($member['email']); ?>" disabled>
                            </div>

                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="full_name" class="form-control"
                                       value="<?= e($member['full_name']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Gender</label>
                                <select name="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?= $member['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?= $member['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Date of Birth</label>
                                <input type="date" name="dob" class="form-control"
                                       value="<?= e($member['date_of_birth']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Marital Status</label>
                                <select name="marital_status" class="form-control" required>
                                    <option value="">Select Status</option>
                                    <option value="Single" <?= $member['marital_status'] === 'Single' ? 'selected' : ''; ?>>Single</option>
                                    <option value="Married" <?= $member['marital_status'] === 'Married' ? 'selected' : ''; ?>>Married</option>
                                    <option value="Widowed" <?= $member['marital_status'] === 'Widowed' ? 'selected' : ''; ?>>Widowed</option>
                                    <option value="Divorced" <?= $member['marital_status'] === 'Divorced' ? 'selected' : ''; ?>>Divorced</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Home of Origin</label>
                                <input type="text" name="home_of_origin" class="form-control"
                                       value="<?= e($member['home_of_origin']); ?>">
                            </div>

                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone" class="form-control"
                                       value="<?= e($member['phone']); ?>">
                            </div>

                            <div class="form-group">
                                <label>Residence</label>
                                <input type="text" name="residence" class="form-control"
                                       value="<?= e($member['current_residence']); ?>">
                            </div>

                            <div class="form-group">
                                <label>Occupation</label>
                                <input type="text" name="occupation" class="form-control"
                                       value="<?= e($member['occupation']); ?>">
                            </div>

                            <div class="form-group">
                                <label>Workplace</label>
                                <input type="text" name="workplace" class="form-control"
                                       value="<?= e($member['workplace']); ?>">
                            </div>

                            <div class="form-group">
                                <label>Change Profile Photo</label>
                                <input type="file" name="photo" class="form-control">
                            </div>

                            <div class="form-group mt-4">
                                <button class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
                                <a href="<?= e($dashboardLink); ?>" class="btn btn-secondary ml-2"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <?php require_once '../includes/footer.php'; ?>

</div>

</body>

</html>
