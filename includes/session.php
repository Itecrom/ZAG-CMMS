<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| Secure Session Configuration
|--------------------------------------------------------------------------
*/

session_name(SESSION_NAME);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict'
]);

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}

/*
|--------------------------------------------------------------------------
| Session Timeout
|--------------------------------------------------------------------------
*/

if (isset($_SESSION['LAST_ACTIVITY'])) {

    if (
        (time() - $_SESSION['LAST_ACTIVITY'])
        > SESSION_TIMEOUT
    ) {

        session_unset();

        session_destroy();

        session_start();

        setcookie(
            session_name(),
            '',
            time() - 3600,
            '/'
        );

    }

}

$_SESSION['LAST_ACTIVITY'] = time();

// Update user last activity in database for "who is online" feature
if (isset($_SESSION['user_id']) && isset($pdo) && $pdo instanceof PDO) {
    updateUserLastActivity($pdo, (int) $_SESSION['user_id']);
}

/*
|--------------------------------------------------------------------------
| Session Fingerprinting
|--------------------------------------------------------------------------
*/

$fingerprint = hash(
    'sha256',
    ($_SERVER['HTTP_USER_AGENT'] ?? '') .
    ($_SERVER['REMOTE_ADDR'] ?? '')
);

if (!isset($_SESSION['fingerprint'])) {

    $_SESSION['fingerprint'] = $fingerprint;

} elseif (
    !hash_equals(
        $_SESSION['fingerprint'],
        $fingerprint
    )
) {

    session_unset();

    session_destroy();

    die('Session validation failed.');

}