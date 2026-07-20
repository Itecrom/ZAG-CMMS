<?php
/**
 * Language Switcher Component
 * Usage: require_once '../includes/language-switcher.php';
 * 
 * This component displays separate buttons for each language
 */

declare(strict_types=1);

// Ensure languages.php is loaded
if (!function_exists('getCurrentLanguage')) {
    require_once __DIR__ . '/languages.php';
}

$current_lang = getCurrentLanguage();
$current_lang_name = getCurrentLanguageName();
?>

<!-- Language Switcher Buttons -->
<div class="language-switcher-buttons" style="display: inline-flex; gap: 4px; align-items: center;">
    <?php foreach (getSupportedLanguages() as $lang_code => $lang_name): ?>
        <a href="<?php echo APP_URL; ?>/includes/set-language.php?lang=<?php echo $lang_code; ?>"
           class="btn btn-sm <?php echo $lang_code === $current_lang ? 'btn-primary' : 'btn-outline-light'; ?>"
           style="font-size: 0.75rem; padding: 0.25rem 0.5rem; min-width: 32px; text-align: center; font-weight: 600;"
           title="<?php echo htmlspecialchars($lang_name); ?>">
            <?php echo strtoupper($lang_code); ?>
        </a>
    <?php endforeach; ?>
</div>

<style>
.language-switcher-buttons .btn {
    border-radius: 4px;
    transition: all 0.2s ease;
}

.language-switcher-buttons .btn-outline-light {
    border-color: rgba(255,255,255,0.5);
    color: #ffffff;
}

.language-switcher-buttons .btn-outline-light:hover {
    background-color: rgba(255,255,255,0.15);
    border-color: #ffffff;
    color: #ffffff;
}

.language-switcher-buttons .btn-primary {
    background-color: #1e3a8a;
    border-color: #1e3a8a;
    color: #ffffff;
}
</style>
