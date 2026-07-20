<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/languages.php';

/*
|--------------------------------------------------------------------------
| Protect step flow
|--------------------------------------------------------------------------
*/

$registration = $_SESSION['registration'] ?? null;

if (!$registration) {
    redirect('auth/register.php');
}

if (!empty($registration['step']) && $registration['step'] > 2) {
    if ($registration['step'] === 3) {
        redirect('auth/register-step3.php');
    }

    redirect('auth/register-review.php');
}

/*
|--------------------------------------------------------------------------
| Handle submission
|--------------------------------------------------------------------------
*/

$errors = [];

$gender    = $_POST['gender'] ?? $registration['gender'] ?? '';
$dob       = $_POST['dob'] ?? $registration['dob'] ?? '';
$residence = trim($_POST['residence'] ?? $registration['residence'] ?? '');
$origin    = trim($_POST['origin'] ?? $registration['origin'] ?? '');
$occupation = trim($_POST['occupation'] ?? $registration['occupation'] ?? '');
$workplace = trim($_POST['workplace'] ?? $registration['workplace'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $gender        = $_POST['gender'] ?? '';
    $dob           = $_POST['dob'] ?? '';
    $residence     = trim($_POST['residence'] ?? '');
    $origin        = trim($_POST['origin'] ?? '');
    $occupation    = trim($_POST['occupation'] ?? '');
    $workplace     = trim($_POST['workplace'] ?? '');

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    if (!in_array($gender, ['Male', 'Female'], true)) {
        $errors[] = ___('gender_required');
    }

    if (!$dob) {
        $errors[] = ___('dob_required');
    }

    if ($residence === '') {
        $errors[] = ___('residence_required');
    }

    if ($origin === '') {
        $errors[] = ___('origin_required');
    }

    /*
    |--------------------------------------------------------------------------
    | IMAGE UPLOAD (PROFILE PHOTO)
    |--------------------------------------------------------------------------
    */

    $photoName = null;

    if (!empty($_FILES['photo']['name'])) {

        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        $fileName = $_FILES['photo']['name'];
        $tmpName  = $_FILES['photo']['tmp_name'];
        $size     = $_FILES['photo']['size'];

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $errors[] = ___('invalid_image');
        }

        if ($size > 2 * 1024 * 1024) {
            $errors[] = ___('image_size');
        }

        if (empty($errors)) {

            $photoName = uniqid('zag_') . '.' . $ext;

            $uploadPath = '../uploads/members/';

            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            move_uploaded_file(
                $tmpName,
                $uploadPath . $photoName
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SAVE TO SESSION
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        $_SESSION['registration'] = array_merge(
            $_SESSION['registration'],
            [
                'step'        => 2,
                'gender'      => $gender,
                'dob'         => $dob,
                'residence'   => $residence,
                'origin'      => $origin,
                'occupation'  => $occupation,
                'workplace'   => $workplace,
                'photo'       => $photoName
            ]
        );

        redirect('auth/register-step3.php');
    }
}

$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="<?= getCurrentLanguage(); ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Step 2 | ZAG Registration</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-pI7Nbbg6D6UETL2tO/zl3pBj0YOJO9q3WPSlcKcsBMrV2LzSqCd1yeN3X4Tr7qvxr+AfnyWbL5FOSF6oG3rW1g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="../assets/css/auth.css">

</head>

<body>

<div class="auth-wrapper auth-register">

    <div class="auth-card">

        <div class="row g-0">

            <!-- LEFT PANEL -->
            <div class="col-md-5 auth-info">

                <img src="../assets/images/logo.png" class="auth-logo">

                <h2 class="auth-title">ZAG-CMMS</h2>

                <p class="auth-subtitle">
                    <?= _e('step_of_4', ['step' => 2]); ?><br>
                    <?= _e('personal_information'); ?>
                </p>

            </div>

            <!-- RIGHT PANEL -->
            <div class="col-md-7 auth-form">

                <h3 class="form-heading"><?= _e('personal_details'); ?></h3>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?>
                            <div><?= e($e); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">

                    <div class="form-group mb-3">
                        <label><?= _e('gender'); ?></label>
                        <select name="gender" class="form-control" required>
                            <option value=""><?= _e('select_option'); ?></option>
                            <option value="Male" <?= $gender === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?= $gender === 'Female' ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label><?= _e('date_of_birth'); ?></label>
                        <input type="date" name="dob" class="form-control" value="<?= e($dob); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label><?= _e('current_residence'); ?></label>
                        <input type="text" name="residence" class="form-control" value="<?= e($residence); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label><?= _e('home_of_origin'); ?></label>
                        <input type="text" name="origin" class="form-control" value="<?= e($origin); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label><?= _e('occupation_business'); ?></label>
                        <input type="text" name="occupation" class="form-control" value="<?= e($occupation); ?>">
                    </div>

                    <div class="form-group mb-3">
                        <label><?= _e('workplace_employer'); ?></label>
                        <input type="text" name="workplace" class="form-control" value="<?= e($workplace); ?>">
                    </div>

                    <div class="form-group mb-4">
                        <label><?= _e('profile_photo_id'); ?></label>
                        <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="register.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> <?= _e('back'); ?>
                        </a>
                        <button class="btn btn-primary">
                            <?= _e('continue'); ?> <i class="fas fa-arrow-right ml-2"></i>
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </div>

    <div class="auth-footer">
        © <?= date('Y'); ?> Zomba Assemblies of God.
        All Rights Reserved. <br>
        By <strong>ZAG MEDIA TEAM</strong>
    </div>

</div>

<script src="../assets/adminlte/plugins/jquery/jquery.min.js"></script>
<script src="../assets/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>

</body>
</html>