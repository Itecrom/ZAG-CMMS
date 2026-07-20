<?php

declare(strict_types=1);

require_once '../includes/init.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK (ADMIN OR CHURCH PASTOR ONLY)
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    redirect('auth/login.php');
}

if (!in_array($_SESSION['role_id'], [1, 2], true)) {
    die('Access denied.');
}

// Optional: store user name for consistent header rendering
$userStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ? LIMIT 1");
$userStmt->execute([$_SESSION['user_id']]);
$userRow = $userStmt->fetch();
$_SESSION['user_name'] = $userRow['full_name'] ?? 'User';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dash Test | <?= APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/adminlte/plugins/fontawesome-free/css/all.min.css">
</head>

<body class="hold-transition">

<div class="wrapper">

    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Admin Dash Test</h1>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-body">
                        <h3>Admin Dash Test Page</h3>
                        <p>This is a simple admin dashboard test page.</p>
                        <p>Current user: <strong><?= e($_SESSION['user_name']); ?></strong></p>
                        <p><a href="dashboard.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a></p>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <?php require_once '../includes/footer.php'; ?>

</div>

<script src="../assets/adminlte/plugins/jquery/jquery.min.js"></script>
<script src="../assets/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/adminlte/dist/js/adminlte.min.js"></script>

</body>
</html>
