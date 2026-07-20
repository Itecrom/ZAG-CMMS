<?php

declare(strict_types=1);

$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = strpos($host, 'localhost') !== false
    || strpos($host, '127.0.0.1') !== false
    || strpos($host, '::1') !== false;

if (!$isLocal) {
    require_once __DIR__ . '/config2.php';
    return;
}

/*
|--------------------------------------------------------------------------
| ZAG-CMMS Local Configuration
|--------------------------------------------------------------------------
*/

define('APP_NAME', 'ZAG Church Members Management System');

define('CHURCH_NAME', 'Zomba Assemblies of God');

define('APP_URL', 'http://localhost/ZAG-CMMS');

define('UPLOAD_PATH', dirname(__DIR__) . '/uploads/members/');

define('DEFAULT_PROFILE_PHOTO', 'default.png');

/*
|--------------------------------------------------------------------------
| Outgoing Email Settings
|--------------------------------------------------------------------------
| Used when sending membership approval / notification emails.
*/
define('MAIL_FROM_EMAIL', 'itecictesolutions@gmail.com');
define('MAIL_FROM_NAME', CHURCH_NAME);

/*
|--------------------------------------------------------------------------
| Database Credentials
|--------------------------------------------------------------------------
*/

define('DB_HOST', 'localhost');

define('DB_NAME', 'zag_members');

define('DB_USER', 'root');

define('DB_PASS', '');

/*
|--------------------------------------------------------------------------
| Session Settings
|--------------------------------------------------------------------------
*/

define('SESSION_NAME', 'ZAGCMMS');

define('SESSION_TIMEOUT', 1800); // 30 minutes