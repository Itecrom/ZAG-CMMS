<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/languages.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

/*
|--------------------------------------------------------------------------
| If already logged in redirect
|--------------------------------------------------------------------------
*/

if (isset($_SESSION['user_id'])) {
    redirect('admin/dashboard.php');
}

/*
|--------------------------------------------------------------------------
| Handle login
|--------------------------------------------------------------------------
*/

$errors = [];
$flash = getFlashMessage();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Get user
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    /*
    |--------------------------------------------------------------------------
    | Check user exists
    |--------------------------------------------------------------------------
    */

    if (!$user) {
        $errors[] = ___('invalid_credentials');
    } else {

        /*
        |--------------------------------------------------------------------------
        | Check lockout
        |--------------------------------------------------------------------------
        */

        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $errors[] = ___('account_locked');
        }

        if ($user['status'] !== 'Active') {
            $errors[] = ___('account_inactive');
        }

        /*
        |--------------------------------------------------------------------------
        | Verify password
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            if (!password_verify($password, $user['password'])) {

                // increase failed attempts
                $failed = $user['failed_attempts'] + 1;

                $lockTime = null;

                // lock after 5 attempts
                if ($failed >= 5) {
                    $lockTime = date('Y-m-d H:i:s', time() + 900); // 15 min lock
                    $failed = 0;
                }

                $update = $pdo->prepare("
                    UPDATE users
                    SET failed_attempts = ?,
                        locked_until = ?
                    WHERE id = ?
                ");

                $update->execute([
                    $failed,
                    $lockTime,
                    $user['id']
                ]);

                $errors[] = ___('invalid_credentials');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Successful login
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            // reset login security
            $update = $pdo->prepare("
                UPDATE users
                SET failed_attempts = 0,
                    locked_until = NULL,
                    last_login = NOW()
                WHERE id = ?
            ");

            $update->execute([$user['id']]);

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['full_name'] = $user['full_name'] ?? '';
            $_SESSION['profile_photo'] = $user['profile_photo'] ?? '';

            /*
            |--------------------------------------------------------------------------
            | Role redirect
            |--------------------------------------------------------------------------
            */

            switch ($user['role_id']) {

                case 1:
                    redirect('admin/dashboard.php');
                    break;

                case 2:
                    redirect('pastor/dashboard.php');
                    break;

                case 3:
                    redirect('homecell/dashboard.php');
                    break;

                default:
                    redirect('member/dashboard.php');
                    break;
            }
        }
    }
}

$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php _e('login'); ?> | <?= APP_NAME; ?></title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-pI7Nbbg6D6UETL2tO/zl3pBj0YOJO9q3WPSlcKcsBMrV2LzSqCd1yeN3X4Tr7qvxr+AfnyWbL5FOSF6oG3rW1g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/auth.css">

</head>

<body>

<div class="auth-wrapper auth-login">

    <div class="auth-card">

        <div class="row g-0">

            <!-- LEFT -->
            <div class="col-md-5 auth-info">

                <img src="../assets/images/logo.png" class="auth-logo">

                <h2 class="auth-title">ZAG-CMMS</h2>

                <p class="auth-subtitle">
                    <?php _e('church_name'); ?><br>
                    <?php _e('app_name'); ?>
                </p>
                <div class="auth-highlight"><?php _e('portal_description'); ?></div>

            </div>

            <!-- RIGHT -->
            <div class="col-md-7 auth-form">

                <h3 class="form-heading"><?php _e('login'); ?></h3>

                <!-- Language Selection Buttons -->
                <div class="mb-4">
                    <?php require_once '../includes/language-selector-buttons.php'; ?>
                </div>

                <p class="form-description">
                    <?php _e('login_description'); ?>
                </p>

                <?php if (!empty($flash)): ?>
                    <div class="alert alert-<?= e($flash['type']); ?>">
                        <?= e($flash['message']); ?>
                    </div>
                <?php endif; ?>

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
                        <label><?php _e('email'); ?></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="form-group mb-4">
                        <label><?php _e('password'); ?></label>
                        <input type="password" name="password" class="form-control" required>
                        <small class="form-text text-muted mt-2">
                            <a href="forgot-password.php" style="color: #1e3a8a; font-weight: 600;">
                                <i class="fas fa-question-circle"></i> <?php _e('forgot_password'); ?>
                            </a>
                        </small>
                    </div>

                    <button class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt"></i> <?php _e('login'); ?>
                    </button>

                </form>

                <div class="text-center mt-3">
                    <a href="register.php" class="auth-link"><?php _e('register'); ?></a>
                </div>

            </div>

        </div>

    </div>

    <div class="auth-footer">
        © <?= date('Y'); ?> <?php _e('church_name'); ?>.
        <?php _e('all_rights_reserved'); ?> <br>
        By <strong>ZAG MEDIA TEAM</strong>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>