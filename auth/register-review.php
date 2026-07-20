<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/languages.php';

// Ensure we have registration data
if (!isset($_SESSION['registration']) || !is_array($_SESSION['registration'])) {
    redirect('auth/register.php');
}

$data = $_SESSION['registration'];

if (empty($data['step']) || $data['step'] === 1) {
    redirect('auth/register.php');
}

if ($data['step'] === 2) {
    redirect('auth/register-step2.php');
}

if ($data['step'] === 3) {
    // allow review if step 3 is complete and user wants to confirm details
    $_SESSION['registration']['step'] = 4;
}

// Fetch display names
$homecellName = '';
$coreMinistryName = '';
$otherMinistryName = '';
$positionNames = [];

if (!empty($data['homecell_id'])) {
    $stmt = $pdo->prepare("SELECT homecell_name FROM homecells WHERE id = ?");
    $stmt->execute([$data['homecell_id']]);
    $homecellName = $stmt->fetchColumn();
}

if (!empty($data['core_ministry_id'])) {
    $stmt = $pdo->prepare("SELECT ministry_name FROM ministries WHERE id = ?");
    $stmt->execute([$data['core_ministry_id']]);
    $coreMinistryName = $stmt->fetchColumn();
}

if (!empty($data['other_ministry_id'])) {
    $stmt = $pdo->prepare("SELECT ministry_name FROM ministries WHERE id = ?");
    $stmt->execute([$data['other_ministry_id']]);
    $otherMinistryName = $stmt->fetchColumn();
}

$ministryName = $coreMinistryName ?: $otherMinistryName ?: '';

if (!empty($data['positions']) && is_array($data['positions'])) {
    $placeholders = implode(',', array_fill(0, count($data['positions']), '?'));

    $stmt = $pdo->prepare("\n        SELECT position_name\n        FROM positions\n        WHERE id IN ($placeholders)\n    ");

    $stmt->execute($data['positions']);
    $positionNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request.');
    }

    $hasPendingCredentials = columnExists($pdo, 'members', 'email')
        && columnExists($pdo, 'members', 'phone')
        && columnExists($pdo, 'members', 'password_hash');

    // Basic duplicate check (in case register step missed it)
    if (!empty($data['email']) || !empty($data['phone'])) {
        if ($hasPendingCredentials) {
            $chk = $pdo->prepare("SELECT id FROM (SELECT id FROM users WHERE email = ? OR phone = ? UNION ALL SELECT id FROM members WHERE email = ? OR phone = ?) x LIMIT 1");
            $chk->execute([
                $data['email'] ?? '',
                $data['phone'] ?? '',
                $data['email'] ?? '',
                $data['phone'] ?? ''
            ]);
        } else {
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? OR phone = ? LIMIT 1");
            $chk->execute([$data['email'] ?? '', $data['phone'] ?? '']);
        }

        try {
            $pdo->beginTransaction();

        // Prefer creating only a members row with user_id = NULL so registrants stay in Pending list
        $canInsertMemberDirectly = false;

        // Check if members.user_id allows NULL
        $colStmt = $pdo->prepare("SELECT IS_NULLABLE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'user_id' LIMIT 1");
        try {
            $colStmt->execute();
            $colRow = $colStmt->fetch(PDO::FETCH_ASSOC);
            if ($colRow && strtolower($colRow['IS_NULLABLE'] ?? '') === 'yes') {
                $canInsertMemberDirectly = true;
            } else {
                // attempt to drop unique index on user_id (if any) and alter column to allow NULL
                try {
                    // find unique index name on user_id
                    $idx = $pdo->prepare("SELECT INDEX_NAME FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'user_id' AND NON_UNIQUE = 0 LIMIT 1");
                    $idx->execute();
                    $idxRow = $idx->fetch(PDO::FETCH_ASSOC);
                    if ($idxRow && !empty($idxRow['INDEX_NAME'])) {
                        $indexName = $idxRow['INDEX_NAME'];
                        if (strtoupper($indexName) !== 'PRIMARY') {
                            $pdo->exec("ALTER TABLE members DROP INDEX `" . $indexName . "`");
                        }
                    }

                    // alter column to allow null
                    $pdo->exec("ALTER TABLE members MODIFY user_id INT NULL");
                    $canInsertMemberDirectly = true;
                } catch (Throwable $e) {
                    // couldn't change schema; fall back to creating pending user
                    error_log('Could not alter members.user_id to NULL: ' . $e->getMessage());
                    $canInsertMemberDirectly = false;
                }
            }
        } catch (Throwable $e) {
            // information_schema query failed; fallback to creating pending user
            error_log('Failed to check members.user_id nullability: ' . $e->getMessage());
            $canInsertMemberDirectly = false;
        }

        if ($canInsertMemberDirectly) {
            $memberNumber = generateMemberNumber($pdo);

            if ($hasPendingCredentials) {
                $memberColumns = [
                    'user_id',
                    'member_number',
                    'full_name',
                    'gender',
                    'date_of_birth',
                    'current_residence',
                    'home_of_origin',
                    'occupation',
                    'workplace',
                    'profile_photo',
                    'marital_status',
                    'beneficiaries_count',
                    'homecell_id',
                    'email',
                    'phone',
                    'password_hash',
                    'status',
                    'created_at'
                ];

                $memberValues = [
                    null,
                    $memberNumber,
                    $data['full_name'] ?? null,
                    $data['gender'] ?? null,
                    $data['dob'] ?? null,
                    $data['residence'] ?? null,
                    $data['origin'] ?? null,
                    $data['occupation'] ?? null,
                    $data['workplace'] ?? null,
                    $data['photo'] ?? null,
                    $data['marital_status'] ?? null,
                    $data['beneficiaries'] ?? null,
                    $data['homecell_id'] ?? null,
                    $data['email'] ?? null,
                    $data['phone'] ?? null,
                    $data['password'] ?? null,
                    'Pending'
                ];
            } else {
                $memberColumns = [
                    'user_id',
                    'member_number',
                    'full_name',
                    'gender',
                    'date_of_birth',
                    'current_residence',
                    'home_of_origin',
                    'occupation',
                    'workplace',
                    'profile_photo',
                    'marital_status',
                    'beneficiaries_count',
                    'homecell_id',
                    'status',
                    'created_at'
                ];

                $memberValues = [
                    null,
                    $memberNumber,
                    $data['full_name'] ?? null,
                    $data['gender'] ?? null,
                    $data['dob'] ?? null,
                    $data['residence'] ?? null,
                    $data['origin'] ?? null,
                    $data['occupation'] ?? null,
                    $data['workplace'] ?? null,
                    $data['photo'] ?? null,
                    $data['marital_status'] ?? null,
                    $data['beneficiaries'] ?? null,
                    $data['homecell_id'] ?? null,
                    'Pending'
                ];
            }

            $insertSql = "\n            INSERT INTO members (\n                " . implode(",\n                ", $memberColumns) . "\n            ) VALUES (" . implode(',', array_fill(0, count($memberValues), '?')) . ",NOW())\n        ";

            $attempts = 0;
            while (true) {
                $attempts++;
                $memberValues[1] = generateMemberNumber($pdo);
                $stmt = $pdo->prepare($insertSql);

                try {
                    $stmt->execute($memberValues);
                    break;
                } catch (PDOException $e) {
                    $isDuplicateMemberNumber = $e->errorInfo[0] === '23000' &&
                        isset($e->errorInfo[1]) &&
                        (int) $e->errorInfo[1] === 1062 &&
                        str_contains($e->getMessage(), 'member_number');

                    if ($isDuplicateMemberNumber && $attempts < 5) {
                        continue;
                    }

                    throw $e;
                }
            }

            $memberId = $pdo->lastInsertId();
        } else {
            // fallback: create pending user and link as before
            $uStmt = $pdo->prepare("\n            INSERT INTO users (role_id, full_name, email, phone, password, email_verified, failed_attempts, locked_until, status)\n            VALUES (4, ?, ?, ?, ?, 0, 0, NULL, 'Pending')\n        ");

            $uStmt->execute([
                $data['full_name'] ?? null,
                $data['email'] ?? null,
                $data['phone'] ?? null,
                $data['password'] ?? null // already hashed by register.php
            ]);

            $userId = $pdo->lastInsertId();

            /* Member Number */
            $memberNumber = generateMemberNumber($pdo);

            /* Create member record linked to the pending user */
            $memberColumns = [
                'user_id',
                'member_number',
                'full_name',
                'gender',
                'date_of_birth',
                'current_residence',
                'home_of_origin',
                'occupation',
                'profile_photo',
                'marital_status',
                'beneficiaries_count',
                'homecell_id',
                'status',
                'created_at'
            ];

            $memberValues = [
                $userId,
                $memberNumber,
                $data['full_name'] ?? null,
                $data['gender'] ?? null,
                $data['dob'] ?? null,
                $data['residence'] ?? null,
                $data['origin'] ?? null,
                $data['occupation'] ?? null,
                $data['photo'] ?? null,
                $data['marital_status'] ?? null,
                $data['beneficiaries'] ?? null,
                $data['homecell_id'] ?? null,
                'Pending'
            ];

            $stmt = $pdo->prepare(
                "\n            INSERT INTO members (\n                " . implode(",\n                ", $memberColumns) . "\n            ) VALUES (" . implode(',', array_fill(0, count($memberValues), '?')) . ",NOW())\n        "
            );

            $stmt->execute($memberValues);

            $memberId = $pdo->lastInsertId();
        }

        $memberId = $pdo->lastInsertId();

        /* Assign core ministry relation (required) */
        if (!empty($data['core_ministry_id'])) {
            $stmt = $pdo->prepare("INSERT INTO member_ministries (member_id, ministry_id) VALUES (?, ?)");
            $stmt->execute([$memberId, $data['core_ministry_id']]);
        }

        /* Assign other ministry relation (optional) */
        if (!empty($data['other_ministry_id'])) {
            $stmt = $pdo->prepare("INSERT INTO member_ministries (member_id, ministry_id) VALUES (?, ?)");
            $stmt->execute([$memberId, $data['other_ministry_id']]);
        }

        /* Assign positions if any */
        if (!empty($data['positions']) && is_array($data['positions'])) {
            $stmt = $pdo->prepare("INSERT INTO member_positions (member_id, position_id) VALUES (?, ?)");
            foreach ($data['positions'] as $pos) {
                $stmt->execute([$memberId, $pos]);
            }
        }

        /* Audit log */
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
        $stmt->execute([0, 'Member Registration', 'New member registered and awaiting approval']);

        $pdo->commit();

        /* Create notifications for Admins and Homecell Pastor (if table exists) */
        try {
            // create notifications table if missing
            $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                role_id INT DEFAULT NULL,
                user_id INT DEFAULT NULL,
                homecell_id INT DEFAULT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT,
                link VARCHAR(255) DEFAULT NULL,
                actor VARCHAR(150) DEFAULT NULL,
                is_read TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $title = 'New member registration awaiting approval';
            $message = 'Member ' . ($data['full_name'] ?? 'Unknown') . ' has registered and is awaiting approval.';
            $link = APP_URL . '/admin/member-profile.php?id=' . ($memberId ?? '');
            $actor = $data['email'] ?? ($data['full_name'] ?? null);

            // notify Super Admins (role_id = 1)
            $ins = $pdo->prepare("INSERT INTO notifications (role_id, title, message, link, actor) VALUES (1, ?, ?, ?, ?)");
            $ins->execute([$title, $message, $link, $actor]);

            // notify Homecell Pastor for the provided homecell (role_id = 3 and homecell_id)
            if (!empty($data['homecell_id'])) {
                $ins2 = $pdo->prepare("INSERT INTO notifications (role_id, homecell_id, title, message, link, actor) VALUES (3, ?, ?, ?, ?, ?)");
                $ins2->execute([$data['homecell_id'], $title, $message, $link, $actor]);
            }
        } catch (Throwable $e) {
            // don't break registration on notification errors; log for debugging
            error_log('Notification insert failed: ' . $e->getMessage());
        }

        unset($_SESSION['registration']);

        setFlashMessage('info', 'You have been registered. Await approval from your homecell pastor. You will receive an email once your membership is approved.');
        redirect('auth/login.php');

        } catch (Exception $e) {
            $pdo->rollBack();
            error_log($e->getMessage() . "\n" . $e->getTraceAsString());
            $errors[] = ___('registration_failed') . $e->getMessage();
        }
    }

}

$csrf = generateCsrfToken();

?>

<!DOCTYPE html>
<html lang="<?= getCurrentLanguage(); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Review | ZAG Registration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-pI7Nbbg6D6UETL2tO/zl3pBj0YOJO9q3WPSlcKcsBMrV2LzSqCd1yeN3X4Tr7qvxr+AfnyWbL5FOSF6oG3rW1g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>

<div class="auth-wrapper auth-register">

    <div class="auth-card">

        <div class="row g-0">

            <!-- LEFT -->
            <div class="col-md-5 auth-info">

                <img src="../assets/images/logo.png" class="auth-logo">

                <h2 class="auth-title">Review</h2>

                <p class="auth-subtitle">
                    <?= _e('step_of_4', ['step' => 4]); ?><br>
                    <?= _e('confirm_details'); ?>
                </p>

            </div>

            <!-- RIGHT -->
            <div class="col-md-7 auth-form">

                <h3 class="form-heading"><?= _e('review_submit'); ?></h3>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $e): ?>
                            <div><?= e($e); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="review-box">

                    <p><strong><?= _e('full_name'); ?>:</strong> <?= e($data['full_name']); ?></p>
                    <p><strong><?= _e('email'); ?>:</strong> <?= e($data['email']); ?></p>
                    <p><strong><?= _e('phone'); ?>:</strong> <?= e($data['phone']); ?></p>

                    <hr>

                    <p><strong><?= _e('gender'); ?>:</strong> <?= e($data['gender'] ?? ''); ?></p>
                    <p><strong><?= _e('date_of_birth'); ?>:</strong> <?= e($data['dob'] ?? ''); ?></p>
                    <p><strong><?= _e('current_residence'); ?>:</strong> <?= e($data['residence'] ?? ''); ?></p>
                    <p><strong><?= _e('home_of_origin'); ?>:</strong> <?= e($data['origin'] ?? ''); ?></p>
                    <p><strong><?= _e('workplace'); ?>:</strong> <?= e($data['workplace'] ?? ''); ?></p>

                    <hr>

                    <p><strong><?= _e('marital_status'); ?>:</strong> <?= e($data['marital_status'] ?? ''); ?></p>
                    <p><strong><?= _e('beneficiaries'); ?>:</strong> <?= e((string)($data['beneficiaries'] ?? '')); ?></p>

                    <hr>

                    <p><strong><?= _e('homecell'); ?>:</strong> <?= e($homecellName); ?></p>
                    <p><strong><?= _e('ministry'); ?>:</strong> <?= e($ministryName); ?></p>

                    <p><strong><?= _e('positions'); ?>:</strong>
                        <?= e(implode(', ', $positionNames)); ?>
                    </p>

                </div>

                <form method="POST">

                    <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">

                    <div class="d-flex justify-content-between">
                        <a href="register-step3.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> <?= _e('back'); ?>
                        </a>
                        <button class="btn btn-success">
                            <i class="fas fa-check"></i> <?= _e('submit_registration'); ?>
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </div>

    <div class="auth-footer">
        © <?= date('Y'); ?> Zomba Assemblies of God.
    </div>

</div>

</body>
</html>
