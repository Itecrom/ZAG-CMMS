<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Hosting Configuration for InfinityFree / cPanel-style hosting
|--------------------------------------------------------------------------
*/

define('APP_NAME', 'ZAG Church Members Management System');

define('CHURCH_NAME', 'Zomba Assemblies of God');

define('APP_URL', 'https://zombaassemblies.ct.ws');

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

define('DB_HOST', 'sql100.infinityfree.com');

define('DB_NAME', 'if0_39813489_zag');

define('DB_USER', 'if0_39813489');

define('DB_PASS', 'Itecict2025');

/*
|--------------------------------------------------------------------------
| Session Settings
|--------------------------------------------------------------------------
*/

define('SESSION_NAME', 'ZAGCMMS');

define('SESSION_TIMEOUT', 1800); // 30 minutes

/*
|--------------------------------------------------------------------------
| Log Path
|--------------------------------------------------------------------------
*/

$logDir = dirname(__DIR__) . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}

define('LOG_PATH', $logDir . '/error.log');

if (!is_dir(UPLOAD_PATH)) {
    @mkdir(UPLOAD_PATH, 0755, true);
}
