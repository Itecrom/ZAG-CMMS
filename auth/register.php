<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/languages.php';

/*
|--------------------------------------------------------------------------
| If already logged in, redirect away
|--------------------------------------------------------------------------
*/

if (isset($_SESSION['user_id'])) {
    redirect('member/dashboard.php');
}

$registration = $_SESSION['registration'] ?? [];

if (!empty($registration['step']) && $registration['step'] > 1) {
    switch ($registration['step']) {
        case 2:
            redirect('auth/register-step2.php');
            break;
        case 3:
            redirect('auth/register-step3.php');
            break;
        default:
            redirect('auth/register-review.php');
            break;
    }
}

/*
|--------------------------------------------------------------------------
| Handle Form Submission
|--------------------------------------------------------------------------
*/

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request (CSRF failed).');
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    // Full name
    if ($fullName === '' || strlen($fullName) < 3) {
        $errors[] = ___('full_name_required');
    }

    // Email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = ___('invalid_email');
    }

    // Phone (Malawi validation)
    $cleanPhone = str_replace(' ', '', $phone);

    $malawiPattern = '/^(?:\+265|0)(77|88|99|98)[0-9]{7}$/';

    if (!preg_match($malawiPattern, $cleanPhone)) {
        $errors[] = ___('invalid_phone');
    }

    // Password strength
    if (strlen($password) < 8) {
        $errors[] = ___('password_min');
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = ___('password_uppercase');
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = ___('password_lowercase');
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = ___('password_number');
    }

    if (!preg_match('/[\W]/', $password)) {
        $errors[] = ___('password_special');
    }

    if ($password !== $confirm) {
        $errors[] = ___('password_mismatch');
    }

    /*
    |--------------------------------------------------------------------------
    | Check duplicates (DB)
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        $stmt = $pdo->prepare("
            SELECT id FROM users
            WHERE email = :email OR phone = :phone
            LIMIT 1
        ");

        $stmt->execute([
            ':email' => $email,
            ':phone' => $cleanPhone
        ]);

        if ($stmt->fetch()) {
            $errors[] = ___('email_exists');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Store in session (NO DB INSERT YET)
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        $_SESSION['registration'] = [
            'step'       => 1,
            'full_name'  => $fullName,
            'email'      => $email,
            'phone'      => $cleanPhone,
            'password'   => password_hash($password, PASSWORD_DEFAULT)
        ];

        redirect('auth/register-step2.php');
    }
}

$fullName = $_POST['full_name'] ?? $registration['full_name'] ?? '';
$email = $_POST['email'] ?? $registration['email'] ?? '';
$phone = $_POST['phone'] ?? $registration['phone'] ?? '';

$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="<?= getCurrentLanguage(); ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | <?= APP_NAME; ?></title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-pI7Nbbg6D6UETL2tO/zl3pBj0YOJO9q3WPSlcKcsBMrV2LzSqCd1yeN3X4Tr7qvxr+AfnyWbL5FOSF6oG3rW1g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="../assets/css/auth.css">

</head>

<body>

<div class="auth-wrapper auth-register">

    <div class="auth-card">

        <div class="row g-0">

            <!-- LEFT SIDE -->
            <div class="col-md-5 auth-info">

                <img src="../assets/images/logo.png" class="auth-logo">

                <h2 class="auth-title">ZAG-CMMS</h2>

                <p class="auth-subtitle">
                    <?= _e('church_name'); ?><br>
                    <?= _e('member_registration_system'); ?>
                </p>
                <div class="auth-highlight"><?= _e('join_community'); ?></div>

                <hr class="auth-divider">

                <p class="small-note">
                    <?= _e('step_of_4', ['step' => 1]); ?><br>
                    <?= _e('account_information'); ?>
                </p>

            </div>

            <!-- RIGHT SIDE -->
            <div class="col-md-7 auth-form">

                <div style="text-align: right; margin-bottom: 10px;">
                    <?php require_once __DIR__ . '/../includes/language-switcher.php'; ?>
                </div>

                <h3 class="form-heading"><?= _e('create_account'); ?></h3>

                <p class="form-description">
                    <?= _e('start_step', ['step' => 1]); ?>
                </p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?>
                            <div><?= e($e); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">

                    <div class="form-group mb-3">
                        <label><?= _e('full_name'); ?></label>
                        <input type="text" name="full_name" class="form-control"
                               placeholder="e.g. John Banda"
                               value="<?= e($fullName); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label><?= _e('email_address'); ?></label>
                        <input type="email" name="email" class="form-control"
                               placeholder="e.g. john.banda@gmail.com"
                               value="<?= e($email); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label><?= _e('phone_number_malawi'); ?></label>
                        <input type="text" name="phone" class="form-control"
                                placeholder="e.g. 0991234567 or +265991234567"
                                value="<?= e($phone); ?>" required>
                    </div>

                    <div class="form-group mb-3">
                        <label><?= _e('password'); ?></label>
                        <input type="password" name="password" class="form-control"
                               placeholder="e.g. Zag@2024Pass" required>
                        <small class="form-text text-muted mt-1">
                            <i class="fas fa-info-circle"></i>
                            <?= _e('password_hint'); ?>
                        </small>
                    </div>

                    <div class="form-group mb-4">
                        <label><?= _e('confirm_password'); ?></label>
                        <input type="password" name="confirm_password" class="form-control"
                               placeholder="Re-enter the password above" required>
                    </div>

                    <button class="btn btn-primary btn-block">
                        <?= _e('continue'); ?> <i class="fas fa-arrow-right ml-2"></i>
                    </button>

                    <div class="text-center mt-3">
                        <p class="mb-2" style="color: #666;"><?= _e('already_have_account'); ?></p>
                        <a href="../auth/login.php" class="btn btn-outline-primary btn-block">
                            <i class="fas fa-sign-in-alt mr-2"></i> <?= _e('login'); ?>
                        </a>
                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- FOOTER -->
    <div class="auth-footer">
        © <?= date('Y'); ?> Zomba Assemblies of God.
        All Rights Reserved. <br>
        By <strong>ZAG MEDIA TEAM</strong>
    </div>

</div>

<script src="../assets/adminlte/plugins/jquery/jquery.min.js"></script>
<script src="../assets/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/adminlte/dist/js/adminlte.min.js"></script>

</body>
</html>