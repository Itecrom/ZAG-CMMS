<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

/*
|--------------------------------------------------------------------------
| If already logged in, redirect
|--------------------------------------------------------------------------
*/

if (isset($_SESSION['user_id'])) {
    redirect('admin/dashboard.php');
}

/*
|--------------------------------------------------------------------------
| Handle forgot password request
|--------------------------------------------------------------------------
*/

$errors = [];
$success = false;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $email = trim($_POST['email'] ?? '');

    /*
    |--------------------------------------------------------------------------
    | Validate email
    |--------------------------------------------------------------------------
    */

    if (empty($email)) {
        $errors[] = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } else {

        /*
        |--------------------------------------------------------------------------
        | Check if user exists
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare("
            SELECT id, email, full_name
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {

            /*
            |--------------------------------------------------------------------------
            | Generate reset token
            |--------------------------------------------------------------------------
            */

            $resetToken = bin2hex(random_bytes(32));
            $tokenExpiry = date('Y-m-d H:i:s', time() + 3600); // 1 hour

            // Create password_resets table if it doesn't exist
            $createTableSQL = "
                CREATE TABLE IF NOT EXISTS password_resets (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    token VARCHAR(255) UNIQUE NOT NULL,
                    expires_at TIMESTAMP NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id)
                )
            ";

            try {
                $pdo->exec($createTableSQL);

                // Store the reset token
                $stmt = $pdo->prepare("
                    INSERT INTO password_resets (user_id, token, expires_at)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE token = ?, expires_at = ?
                ");

                $stmt->execute([
                    $user['id'],
                    $resetToken,
                    $tokenExpiry,
                    $resetToken,
                    $tokenExpiry
                ]);

                /*
                |--------------------------------------------------------------------------
                | In production: send reset link via email
                | For now: display the reset link
                |--------------------------------------------------------------------------
                */

                $resetLink = APP_URL . "/auth/reset-password.php?token=" . $resetToken;

                // TODO: Send email with reset link
                // sendResetPasswordEmail($email, $resetLink);

                $success = true;

            } catch (PDOException $e) {
                error_log('[' . date('Y-m-d H:i:s') . '] Password Reset Error: ' . $e->getMessage());
                $errors[] = "An error occurred. Please try again later.";
            }

        } else {

            /*
            |--------------------------------------------------------------------------
            | Security: Don't reveal if email exists or not
            | Always show success message
            |--------------------------------------------------------------------------
            */

            $success = true;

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

    <title>Forgot Password | <?= APP_NAME; ?></title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-pI7Nbbg6D6UETL2tO/zl3pBj0YOJO9q3WPSlcKcsBMrV2LzSqCd1yeN3X4Tr7qvxr+AfnyWbL5FOSF6oG3rW1g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="../assets/css/auth.css">

</head>

<body>

<div class="auth-wrapper">

    <div class="auth-card">

        <div class="row g-0">

            <div class="col-md-5 auth-info">

                <img src="../assets/images/logo.png" class="auth-logo">

                <h2 class="auth-title">ZAG-CMMS</h2>

                <p class="auth-subtitle">
                    Reset your password quickly and securely.
                </p>

            </div>

            <div class="col-md-7 auth-form">

                <h3 class="form-heading">Forgot Password</h3>
                <p class="form-description">Enter your email address and we will send a password reset link.</p>

                <?php if ($errors): ?>
                    <?php foreach ($errors as $error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?= e($error); ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php if (!empty($email)): ?>
                            If an account exists for <strong><?= e($email); ?></strong>, a reset link will be sent shortly.
                        <?php else: ?>
                            Check your email for password reset instructions.
                        <?php endif; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="login.php" class="auth-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
                    </div>
                <?php else: ?>

                    <form method="POST" action="">

                        <input type="hidden" name="csrf_token" value="<?= e($csrf); ?>">

                        <div class="form-group mb-3">
                            <label for="email">Email Address</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Enter your email"
                                value="<?= e($email); ?>"
                                class="form-control"
                                required
                            >
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-envelope"></i> Send Reset Link
                        </button>

                    </form>

                    <div class="text-center mt-3">
                        <a href="login.php" class="auth-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <div class="auth-footer">
        © <?= date('Y'); ?> Zomba Assemblies of God.
    </div>

</div>

</body>

</html>
