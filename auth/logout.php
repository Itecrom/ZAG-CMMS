<?php

declare(strict_types=1);

require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';
require_once '../includes/analytics.php';

/*
|----------------------------------------------------
| LOG LOGOUT ACTIVITY
|----------------------------------------------------
*/

if (isset($_SESSION['user_id'])) {
    $userId = (int) $_SESSION['user_id'];
    logLogoutActivity($pdo, $userId);
}

/*
|----------------------------------------------------
| CLEAR SESSION
|----------------------------------------------------
*/

$_SESSION = [];

session_unset();
session_destroy();

/*
|----------------------------------------------------
| FORCE COOKIE REMOVAL
|----------------------------------------------------
*/

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 3600,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

/*
|----------------------------------------------------
| PREVENT CACHING
|----------------------------------------------------
*/

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

/*
|----------------------------------------------------
| REDIRECT
|----------------------------------------------------
*/

redirect('auth/login.php');
exit;