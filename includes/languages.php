<?php
/**
 * Language Management System
 * Handles language selection, loading, and translation throughout the application
 */

declare(strict_types=1);

// Supported languages
const SUPPORTED_LANGUAGES = [
    'en' => 'English',
    'ny' => 'Chichewa (Nyanja)',
];

const DEFAULT_LANGUAGE = 'en';

/**
 * Initialize the language system
 * Sets up the current language based on: session -> cookie -> browser -> default
 */
function initializeLanguage(): void
{
    if (isset($_SESSION['language'])) {
        // Language already set in session
        return;
    }

    // Check for language in cookie
    if (isset($_COOKIE['language']) && array_key_exists($_COOKIE['language'], SUPPORTED_LANGUAGES)) {
        $_SESSION['language'] = $_COOKIE['language'];
        return;
    }

    // Check for language switch request
    if (isset($_GET['lang']) && array_key_exists($_GET['lang'], SUPPORTED_LANGUAGES)) {
        $_SESSION['language'] = $_GET['lang'];
        setLanguageCookie($_GET['lang']);
        return;
    }

    // Set default language
    $_SESSION['language'] = DEFAULT_LANGUAGE;
    setLanguageCookie(DEFAULT_LANGUAGE);
}

/**
 * Set language cookie (expires in 1 year)
 */
function setLanguageCookie(string $language): void
{
    setcookie(
        'language',
        $language,
        [
            'expires' => time() + (365 * 24 * 60 * 60),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]
    );
}

/**
 * Get current language code
 */
function getCurrentLanguage(): string
{
    return $_SESSION['language'] ?? DEFAULT_LANGUAGE;
}

/**
 * Get current language name
 */
function getCurrentLanguageName(): string
{
    $lang = getCurrentLanguage();
    return SUPPORTED_LANGUAGES[$lang] ?? SUPPORTED_LANGUAGES[DEFAULT_LANGUAGE];
}

/**
 * Load language file
 */
function loadLanguageFile(string $language = ''): array
{
    if (empty($language)) {
        $language = getCurrentLanguage();
    }

    if (!array_key_exists($language, SUPPORTED_LANGUAGES)) {
        $language = DEFAULT_LANGUAGE;
    }

    $filePath = __DIR__ . "/languages/{$language}.php";

    if (!file_exists($filePath)) {
        die("Language file not found: {$filePath}");
    }

    return include $filePath;
}

/**
 * Get all loaded translations
 */
function getTranslations(string $language = ''): array
{
    static $translations = [];

    if (empty($language)) {
        $language = getCurrentLanguage();
    }

    if (!isset($translations[$language])) {
        $translations[$language] = loadLanguageFile($language);
    }

    return $translations[$language];
}

/**
 * Translate a string
 * Usage: ___('key') or t('key')
 *
 * @param string $key The translation key
 * @param array $replace Array of replacements for placeholders
 * @return string The translated string
 */
function ___(string $key, array $replace = []): string
{
    $translations = getTranslations();

    $text = $translations[$key] ?? $key;

    // Replace placeholders if provided
    if (!empty($replace)) {
        foreach ($replace as $placeholder => $value) {
            $text = str_replace(":{$placeholder}", (string)$value, $text);
        }
    }

    return $text;
}

/**
 * Alias for ____ function - shorter syntax
 */
function t(string $key, array $replace = []): string
{
    return ___($key, $replace);
}

/**
 * Echo translation directly
 * Usage: _e('key')
 */
function _e(string $key, array $replace = []): void
{
    echo ___($key, $replace);
}

/**
 * Get all supported languages
 */
function getSupportedLanguages(): array
{
    return SUPPORTED_LANGUAGES;
}

/**
 * Check if a language is supported
 */
function isLanguageSupported(string $language): bool
{
    return array_key_exists($language, SUPPORTED_LANGUAGES);
}

/**
 * Get language switch URL
 * Usage: for creating language switcher links
 */
function getLanguageSwitchUrl(string $language): string
{
    $currentUrl = $_SERVER['REQUEST_URI'] ?? '';

    // Remove existing lang parameter if present
    $url = preg_replace('/[?&]lang=[a-z]{2}/', '', $currentUrl);

    // Add language parameter
    $separator = strpos($url, '?') !== false ? '&' : '?';
    return $url . $separator . 'lang=' . $language;
}

// Initialize language on first load
initializeLanguage();
