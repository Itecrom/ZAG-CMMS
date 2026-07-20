<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Sanitize Output
|--------------------------------------------------------------------------
| Prevents XSS when displaying user data.
*/

function e(?string $value): string
{
    return htmlspecialchars(
        trim((string) $value),
        ENT_QUOTES,
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| Redirect
|--------------------------------------------------------------------------
*/

function redirect(string $path): void
{
    $path = ltrim($path, '/');

    // If path contains a directory separator assume it's an absolute app path (e.g. "admin/users.php" or "auth/login.php")
    if (strpos($path, '/') !== false) {
        $target = rtrim(APP_URL, '/') . '/' . $path;
        header('Location: ' . $target);
        exit;
    }

    // Single-segment path (e.g. "users.php"): resolve relative to the current script directory under APP_URL
    $appPath = parse_url(APP_URL, PHP_URL_PATH) ?: '';
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/'); // e.g. /ZAG-CMMS/admin

    // If scriptDir begins with the appPath, remove the appPath portion to get the subdirectory
    if ($appPath !== '' && strpos($scriptDir, $appPath) === 0) {
        $relDir = substr($scriptDir, strlen($appPath));
    } else {
        $relDir = $scriptDir;
    }

    $relDir = trim($relDir, '/');

    $target = rtrim(APP_URL, '/');
    if ($relDir !== '') {
        $target .= '/' . $relDir;
    }
    $target .= '/' . $path;

    header('Location: ' . $target);
    exit;
}

/*
|--------------------------------------------------------------------------
| Generate CSRF Token
|--------------------------------------------------------------------------
*/

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );

    }

    return $_SESSION['csrf_token'];
}

/*
|--------------------------------------------------------------------------
| Verify CSRF Token
|--------------------------------------------------------------------------
*/

function verifyCsrfToken(?string $token): bool
{
    if (
        empty($_SESSION['csrf_token']) ||
        empty($token)
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $token
    );
}

/*
|--------------------------------------------------------------------------
| Generate Member Number
|--------------------------------------------------------------------------
*/

function generateMemberNumber(PDO $pdo): string
{
    $stmt = $pdo->query(
        "SELECT MAX(CAST(SUBSTRING(member_number, 4) AS UNSIGNED)) AS max_number FROM members"
    );

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentMax = (int) ($row['max_number'] ?? 0);
    $next = $currentMax + 1;

    return 'ZAG' . str_pad(
        (string) $next,
        6,
        '0',
        STR_PAD_LEFT
    );
}

/*
|--------------------------------------------------------------------------
| Database Table Exists
|--------------------------------------------------------------------------
*/
function tableExists(PDO $pdo, string $tableName): bool
{
    $quotedTable = $pdo->quote($tableName);
    $stmt = $pdo->query("SHOW TABLES LIKE " . $quotedTable);
    return $stmt !== false && (bool) $stmt->fetchColumn();
}

function columnExists(PDO $pdo, string $tableName, string $columnName): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?"
    );
    $stmt->execute([$tableName, $columnName]);
    return (bool) $stmt->fetchColumn();
}

function getExistingTable(PDO $pdo, array $tableNames): ?string
{
    foreach ($tableNames as $tableName) {
        if (tableExists($pdo, $tableName)) {
            return $tableName;
        }
    }

    return null;
}

function getExistingColumn(PDO $pdo, string $tableName, array $columnNames): ?string
{
    foreach ($columnNames as $columnName) {
        if (columnExists($pdo, $tableName, $columnName)) {
            return $columnName;
        }
    }

    return null;
}

function sendEmail(string $to, string $subject, string $message, ?string $fromEmail = null, string $fromName = APP_NAME): bool
{
    if ($fromEmail === null) {
        $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $fromEmail = 'no-reply@' . preg_replace('/[^a-z0-9\.-]+/i', '', $serverName);
    }

    $headers = [
        'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $fromEmail . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
    ];

    return mail($to, $subject, $message, implode("\r\n", $headers));
}

/*
|--------------------------------------------------------------------------
| Session Flash Messages
|--------------------------------------------------------------------------
*/

function setFlashMessage(
    string $type,
    string $message
): void {

    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $message = $_SESSION['flash'];

    unset($_SESSION['flash']);

    return $message;
}

/*
|--------------------------------------------------------------------------
| Ensure Disapproval Columns Exist
|--------------------------------------------------------------------------
| Adds the disapproval tracking columns to the members table if missing so
| the feature works on existing databases without a manual migration.
*/
function ensureDisapprovalColumns(PDO $pdo): void
{
    $columns = [
        'disapproved_by'      => 'INT NULL',
        'disapproved_at'      => 'DATETIME NULL',
        'disapproval_reason'  => 'TEXT NULL',
    ];

    foreach ($columns as $column => $definition) {
        if (!columnExists($pdo, 'members', $column)) {
            $pdo->exec("ALTER TABLE members ADD COLUMN `{$column}` {$definition}");
        }
    }
}

/*
|--------------------------------------------------------------------------
| Ensure Last Activity Column Exists
|--------------------------------------------------------------------------
| Adds the last_activity column to the users table if missing so we can
| track who is currently online.
*/
function ensureLastActivityColumn(PDO $pdo): void
{
    if (!columnExists($pdo, 'users', 'last_activity')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN `last_activity` DATETIME NULL DEFAULT NULL");
    }
}

/*
|--------------------------------------------------------------------------
| Update User Last Activity
|--------------------------------------------------------------------------
| Updates the last_activity timestamp for the current user.
*/
function updateUserLastActivity(PDO $pdo, int $userId): void
{
    try {
        ensureLastActivityColumn($pdo);
        $stmt = $pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
    } catch (Exception $e) {
        // ignore errors
    }
}

/*
|--------------------------------------------------------------------------
| Get Online Users
|--------------------------------------------------------------------------
| Returns users who have been active within the specified number of minutes.
*/
function getOnlineUsers(PDO $pdo, int $minutes = 15): array
{
    try {
        ensureLastActivityColumn($pdo);
        $stmt = $pdo->prepare("
            SELECT u.id, u.full_name, u.email, u.role_id, u.last_activity,
                   m.profile_photo, m.member_number
            FROM users u
            LEFT JOIN members m ON m.user_id = u.id
            WHERE u.last_activity >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
            AND u.status = 'Active'
            ORDER BY u.last_activity DESC
        ");
        $stmt->execute([$minutes]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/*
|--------------------------------------------------------------------------
| Generate Random Password
|--------------------------------------------------------------------------
| Produces a secure password that satisfies the registration rules:
| at least 8 characters, with uppercase, lowercase, number and special char.
*/
function generateRandomPassword(int $length = 12): string
{
    $upper   = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower   = 'abcdefghijkmnpqrstuvwxyz';
    $digits  = '23456789';
    $special = '!@#$%&*?';
    $all     = $upper . $lower . $digits . $special;

    // Guarantee at least one character from each required class
    $password = $upper[random_int(0, strlen($upper) - 1)]
              . $lower[random_int(0, strlen($lower) - 1)]
              . $digits[random_int(0, strlen($digits) - 1)]
              . $special[random_int(0, strlen($special) - 1)];

    $remaining = max(0, $length - 4);
    for ($i = 0; $i < $remaining; $i++) {
        $password .= $all[random_int(0, strlen($all) - 1)];
    }

    // Shuffle so the required characters are not always at the start
    $password = str_shuffle($password);

    return $password;
}

/*
|--------------------------------------------------------------------------
| Disapprove Member
|--------------------------------------------------------------------------
| Marks a member as Disapproved and records who disapproved them and why.
| A reason is mandatory.
*/
function disapproveMember(PDO $pdo, int $memberId, string $reason, int $byUserId): bool
{
    $reason = trim($reason);

    if ($reason === '') {
        return false;
    }

    $stmt = $pdo->prepare("
        UPDATE members
        SET status = 'Disapproved',
            disapproved_by = ?,
            disapproved_at = NOW(),
            disapproval_reason = ?
        WHERE id = ?
    ");

    return (bool) $stmt->execute([$byUserId, $reason, $memberId]);
}

/*
|--------------------------------------------------------------------------
| Approve Member And Notify
|--------------------------------------------------------------------------
| Creates/links the member's user account, sets the member to Active and
| emails the member their login username (email) and a freshly generated
| password. Returns an array with success flag and a message.
*/
function approveMemberAndNotify(PDO $pdo, int $memberId, int $byUserId): array
{
    $memberStmt = $pdo->prepare("
        SELECT id, user_id, email, phone, password_hash, full_name, homecell_id
        FROM members
        WHERE id = ?
        LIMIT 1
    ");
    $memberStmt->execute([$memberId]);
    $memberData = $memberStmt->fetch(PDO::FETCH_ASSOC);

    if (!$memberData) {
        return ['success' => false, 'message' => 'Member not found.'];
    }

    $userId = (int) ($memberData['user_id'] ?? 0);

    if ($userId > 0) {
        $exists = $pdo->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
        $exists->execute([$userId]);
        if (!$exists->fetch()) {
            $userId = 0;
        }
    }

    $hasCredentials = !empty($memberData['email'])
        && !empty($memberData['phone'])
        && !empty($memberData['password_hash']);

    if ($userId === 0 && $hasCredentials) {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $check->execute([$memberData['email'], $memberData['phone']]);
        $existingUser = $check->fetch(PDO::FETCH_ASSOC);

        if ($existingUser && !empty($existingUser['id'])) {
            $userId = (int) $existingUser['id'];
        } else {
            $ins = $pdo->prepare("
                INSERT INTO users
                    (role_id, full_name, email, phone, password, email_verified, failed_attempts, locked_until, status)
                VALUES (?, ?, ?, ?, ?, 0, 0, NULL, 'Active')
            ");
            $ins->execute([
                4,
                $memberData['full_name'] ?? '',
                $memberData['email'],
                $memberData['phone'],
                $memberData['password_hash']
            ]);
            $userId = (int) $pdo->lastInsertId();
        }
    }

    if ($userId === 0) {
        return [
            'success' => false,
            'message' => 'Cannot approve: this member has no valid login credentials (email/phone).'
        ];
    }

    // Generate a fresh password and activate the user account
    $plainPassword = generateRandomPassword();
    $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password = ?, status = 'Active' WHERE id = ?")
        ->execute([$hash, $userId]);

    // Update the member record (clear any previous disapproval data)
    $pdo->prepare("
        UPDATE members
        SET user_id = ?,
            status = 'Active',
            approved_by = ?,
            approved_at = NOW(),
            disapproved_by = NULL,
            disapproved_at = NULL,
            disapproval_reason = NULL
        WHERE id = ?
    ")->execute([$userId, $byUserId, $memberId]);

    // Send the approval email containing the username and password
    $email   = $memberData['email'] ?? '';
    $fullName = trim($memberData['full_name'] ?? 'Member');
    $username = $email;

    $subject = APP_NAME . ' - Membership Approved';
    $body = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:600px;margin:auto;">'
        . '<h2 style="color:#1e3a8a;">' . htmlspecialchars(CHURCH_NAME, ENT_QUOTES, 'UTF-8') . '</h2>'
        . '<p>Dear ' . htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') . ',</p>'
        . '<p>We are pleased to inform you that your membership registration has been <strong>approved</strong>.</p>'
        . '<p>You can now log in to the ZAG-CMMS portal using the credentials below:</p>'
        . '<div style="background:#f3f4f6;padding:15px;border-radius:8px;margin:15px 0;">'
        . '<p style="margin:5px 0;"><strong>Login URL:</strong> <a href="' . APP_URL . '/auth/login.php">' . APP_URL . '/auth/login.php</a></p>'
        . '<p style="margin:5px 0;"><strong>Username (Email):</strong> ' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p style="margin:5px 0;"><strong>Password:</strong> <code>' . htmlspecialchars($plainPassword, ENT_QUOTES, 'UTF-8') . '</code></p>'
        . '</div>'
        . '<p>For your security, please change your password after your first login.</p>'
        . '<p>Welcome to the family!<br>'
        . htmlspecialchars(CHURCH_NAME, ENT_QUOTES, 'UTF-8') . '</p>'
        . '</div>';

    $fromEmail = defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : null;
    $fromName  = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : APP_NAME;

    $mailSent = false;
    if ($email !== '') {
        $mailSent = sendEmail($email, $subject, $body, $fromEmail, $fromName);
    }

    if (!$mailSent) {
        error_log('Approval credentials email failed for member ID ' . $memberId . ' to ' . $email);
    }

    return [
        'success' => true,
        'message' => 'Member approved successfully'
            . ($mailSent ? ' and login credentials emailed.' : ' (email could not be sent).'),
        'password' => $plainPassword
    ];
}