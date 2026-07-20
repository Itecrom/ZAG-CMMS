<?php
/**
 * Language Selector Buttons Component
 * Usage: require_once '../includes/language-selector-buttons.php';
 * 
 * This displays prominent language selection buttons instead of a dropdown
 * Perfect for the login/landing page
 */

declare(strict_types=1);

// Ensure languages.php is loaded
if (!function_exists('getCurrentLanguage')) {
    require_once __DIR__ . '/languages.php';
}

$current_lang = getCurrentLanguage();
?>

<!-- Language Selector Buttons -->
<div class="language-selector-buttons mb-4">
    <div class="d-flex gap-2 justify-content-center flex-wrap">
        <?php foreach (getSupportedLanguages() as $lang_code => $lang_name): ?>
            <a href="<?php echo APP_URL; ?>/includes/set-language.php?lang=<?php echo $lang_code; ?>" 
               class="btn <?php echo $lang_code === $current_lang ? 'btn-primary' : 'btn-outline-primary'; ?> btn-lg"
               style="min-width: 150px; font-weight: 600;">
                <i class="fas fa-globe me-2"></i>
                <?php echo htmlspecialchars($lang_name); ?>
                <?php if ($lang_code === $current_lang): ?>
                    <i class="fas fa-check ms-2"></i>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<style>
.language-selector-buttons {
    padding: 20px 0;
}

.language-selector-buttons .btn {
    border-radius: 8px;
    transition: all 0.3s ease;
    font-size: 1rem;
    padding: 12px 24px;
}

.language-selector-buttons .btn-outline-primary {
    border: 2px solid #1e3a8a;
    color: #1e3a8a;
}

.language-selector-buttons .btn-outline-primary:hover {
    background-color: #1e3a8a;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(30, 58, 138, 0.3);
}

.language-selector-buttons .btn-primary {
    background-color: #1e3a8a;
    border-color: #1e3a8a;
    box-shadow: 0 4px 12px rgba(30, 58, 138, 0.3);
}

.language-selector-buttons .btn-primary:hover {
    background-color: #152555;
    border-color: #152555;
}

@media (max-width: 576px) {
    .language-selector-buttons .btn {
        min-width: 120px !important;
        font-size: 0.9rem;
        padding: 10px 16px;
    }
}
</style>
