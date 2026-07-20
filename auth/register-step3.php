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

if (!empty($registration['step']) && $registration['step'] > 3) {
    redirect('auth/register-review.php');
}

if (empty($registration['step']) || $registration['step'] < 2) {
    redirect('auth/register.php');
}

/*
|--------------------------------------------------------------------------
| Fetch dropdown data
|--------------------------------------------------------------------------
*/

$homecells = $pdo->query("
    SELECT id, homecell_name
    FROM homecells
    WHERE status = 'Active'
    ORDER BY homecell_name ASC
")->fetchAll();

$coreMinistries = $pdo->query("
    SELECT id, ministry_name
    FROM ministries
    WHERE ministry_type = 'core'
    ORDER BY ministry_name ASC
")->fetchAll();

$otherMinistries = $pdo->query("
    SELECT id, ministry_name
    FROM ministries
    WHERE ministry_type = 'other'
    ORDER BY ministry_name ASC
")->fetchAll();

$positions = $pdo->query("
    SELECT id, position_name
    FROM positions
    ORDER BY position_name ASC
")->fetchAll();

/*
|--------------------------------------------------------------------------
| Handle form submission
|--------------------------------------------------------------------------
*/

$errors = [];

$maritalStatus = $_POST['marital_status'] ?? $registration['marital_status'] ?? '';
$beneficiaries = (int) ($_POST['beneficiaries'] ?? $registration['beneficiaries'] ?? 0);
$homecellId = (int) ($_POST['homecell_id'] ?? $registration['homecell_id'] ?? 0);
$coreMinistryId = (int) ($_POST['core_ministry_id'] ?? $registration['core_ministry_id'] ?? 0);
$otherMinistryId = (int) ($_POST['other_ministry_id'] ?? $registration['other_ministry_id'] ?? 0);
$positionsInput = $_POST['positions'] ?? $registration['positions'] ?? [];

if (!is_array($positionsInput)) {
    $positionsInput = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $maritalStatus   = $_POST['marital_status'] ?? '';
    $beneficiaries   = (int) ($_POST['beneficiaries'] ?? 0);
    $homecellId      = (int) ($_POST['homecell_id'] ?? 0);
    $coreMinistryId  = (int) ($_POST['core_ministry_id'] ?? 0);
    $otherMinistryId = (int) ($_POST['other_ministry_id'] ?? 0);
    $positionsInput  = $_POST['positions'] ?? [];

    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    if (!in_array($maritalStatus, ['Single', 'Married', 'Widowed', 'Divorced'], true)) {
        $errors[] = "Marital status is required.";
    }

    if ($beneficiaries < 0) {
        $errors[] = "Beneficiaries cannot be negative.";
    }

    if ($homecellId <= 0) {
        $errors[] = "Please select a homecell.";
    }

    if ($coreMinistryId <= 0) {
        $errors[] = "Please select a core ministry.";
    }

    /*
    |--------------------------------------------------------------------------
    | Save to session
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        $_SESSION['registration'] = array_merge(
            $_SESSION['registration'],
            [
                'step'             => 3,
                'marital_status'   => $maritalStatus,
                'beneficiaries'    => $beneficiaries,
                'homecell_id'      => $homecellId,
                'core_ministry_id' => $coreMinistryId,
                'other_ministry_id'=> $otherMinistryId > 0 ? $otherMinistryId : null,
                'positions'        => $positionsInput
            ]
        );

        redirect('auth/register-review.php');
    }
}

$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="<?= getCurrentLanguage(); ?>">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Step 3 | ZAG Registration</title>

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
                    <?= _e('step_of_4', ['step' => 3]); ?><br>
                    <?= _e('church_information'); ?>
                </p>

            </div>

            <!-- RIGHT PANEL -->
            <div class="col-md-7 auth-form">

                <h3 class="form-heading"><?= _e('church_ministry_details'); ?></h3>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?>
                            <div><?= e($e); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">

                    <!-- MARITAL STATUS -->
                    <div class="form-group mb-3">
                        <label><?= _e('marital_status'); ?></label>
                        <select name="marital_status" class="form-control" required>
                            <option value=""><?= _e('select_option'); ?></option>
                            <option value="Single" <?= $maritalStatus === 'Single' ? 'selected' : ''; ?>>Single</option>
                            <option value="Married" <?= $maritalStatus === 'Married' ? 'selected' : ''; ?>>Married</option>
                            <option value="Widowed" <?= $maritalStatus === 'Widowed' ? 'selected' : ''; ?>>Widowed</option>
                            <option value="Divorced" <?= $maritalStatus === 'Divorced' ? 'selected' : ''; ?>>Divorced</option>
                        </select>
                    </div>

                    <!-- BENEFICIARIES -->
                    <div class="form-group mb-3">
                        <label><?= _e('number_of_beneficiaries'); ?></label>
                        <input type="number" name="beneficiaries" class="form-control" min="0" value="<?= e((string) $beneficiaries); ?>">
                    </div>

                    <!-- HOME CELL -->
                    <div class="form-group mb-3">
                        <label><?= _e('homecell'); ?></label>
                        <select name="homecell_id" class="form-control" required>
                            <option value=""><?= _e('select_homecell'); ?></option>
                            <?php foreach ($homecells as $h): ?>
                                <option value="<?= $h['id']; ?>" <?= $homecellId === (int) $h['id'] ? 'selected' : ''; ?>>
                                    <?= e($h['homecell_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- CORE MINISTRY (REQUIRED) -->
                    <div class="form-group mb-3">
                        <label><?= _e('core_ministry'); ?> <span class="text-danger">*</span></label>
                        <select name="core_ministry_id" class="form-control" required>
                            <option value=""><?= _e('select_core_ministry'); ?></option>
                            <?php foreach ($coreMinistries as $m): ?>
                                <option value="<?= $m['id']; ?>" <?= $coreMinistryId === (int) $m['id'] ? 'selected' : ''; ?>>
                                    <?= e($m['ministry_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">
                            Core ministries: Men's, OMC, Youth, Children
                        </small>
                    </div>

                    <!-- OTHER MINISTRY (OPTIONAL) -->
                    <div class="form-group mb-3">
                        <label><?= _e('other_ministry_optional'); ?></label>
                        <select name="other_ministry_id" class="form-control">
                            <option value=""><?= _e('none'); ?></option>
                            <?php foreach ($otherMinistries as $m): ?>
                                <option value="<?= $m['id']; ?>" <?= $otherMinistryId === (int) $m['id'] ? 'selected' : ''; ?>>
                                    <?= e($m['ministry_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">
                            Other ministries: Young Adults, Royal Rangers, Young Couples, etc.
                        </small>
                    </div>

                    <!-- POSITIONS -->
                    <div class="form-group mb-4">
                        <label><?= _e('leadership_positions'); ?></label><br>

                        <?php foreach ($positions as $p): ?>
                            <div class="form-check">
                                <input type="checkbox"
                                       name="positions[]"
                                       value="<?= $p['id']; ?>"
                                       class="form-check-input"
                                       <?= in_array($p['id'], $positionsInput, true) ? 'checked' : ''; ?>
                                       >
                                <label class="form-check-label">
                                    <?= e($p['position_name']); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>

                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="register-step2.php" class="btn btn-secondary">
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
        &copy; <?= date('Y'); ?> Zomba Assemblies of God.
        All Rights Reserved. <br>
        By <strong>ZAG MEDIA TEAM</strong>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
