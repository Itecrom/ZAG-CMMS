<?php
/**
 * Language Switcher Handler
 * This script properly handles language switching and redirects
 * Usage: set-language.php?lang=en or set-language.php?lang=ny
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';

// Supported languages
const SUPPORTED_LANGUAGES = [
    'en' => 'English',
    'ny' => 'Chichewa (Nyanja)',
];

const DEFAULT_LANGUAGE = 'en';

$lang = $_GET['lang'] ?? DEFAULT_LANGUAGE;

// Validate language
if (!array_key_exists($lang, SUPPORTED_LANGUAGES)) {
    $lang = DEFAULT_LANGUAGE;
}

// Set language in session
$_SESSION['language'] = $lang;

// Set language in cookie (1 year expiration)
setcookie(
    'language',
    $lang,
    [
        'expires' => time() + (365 * 24 * 60 * 60),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]
);

// Get referrer to redirect back to same page
$referrer = $_SERVER['HTTP_REFERER'] ?? APP_URL . '/';

// Remove lang parameter from referrer to avoid duplicates
$referrer = preg_replace('/[?&]lang=[a-z]{2}/', '', $referrer);

// Redirect back to previous page
header('Location: ' . $referrer);
exit;
