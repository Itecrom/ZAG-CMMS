<?php
/**
 * Language System Debugging Page
 * Visit: http://localhost/ZAG-CMMS/debug-language.php
 * 
 * This page helps diagnose language switching issues
 */

declare(strict_types=1);

require_once 'includes/init.php';

$current_lang = getCurrentLanguage();
$current_lang_name = getCurrentLanguageName();
$is_cookie_set = isset($_COOKIE['language']);
$is_session_set = isset($_SESSION['language']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Language System Debug | ZAG-CMMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; padding: 40px 20px; }
        .debug-section { background: white; border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .success { color: #10b981; font-weight: 600; }
        .error { color: #ef4444; font-weight: 600; }
        .info { color: #3b82f6; font-weight: 600; }
        code { background: #f3f4f6; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>

<div class="container" style="max-width: 900px;">
    
    <div class="debug-section">
        <h1><i class="fas fa-bug"></i> Language System Debug</h1>
        <p class="text-muted">Troubleshooting language switching functionality</p>
    </div>

    <!-- System Status -->
    <div class="debug-section">
        <h2><i class="fas fa-info-circle"></i> Current Status</h2>
        <table class="table table-sm">
            <tr>
                <td><strong>Current Language (Session):</strong></td>
                <td><span class="<?php echo $is_session_set ? 'success' : 'error'; ?>">
                    <?php echo $is_session_set ? $current_lang . ' (' . $current_lang_name . ')' : 'NOT SET'; ?>
                </span></td>
            </tr>
            <tr>
                <td><strong>Language Cookie:</strong></td>
                <td><span class="<?php echo $is_cookie_set ? 'success' : 'info'; ?>">
                    <?php echo $is_cookie_set ? htmlspecialchars($_COOKIE['language']) : 'Not set yet (will be set after first switch)'; ?>
                </span></td>
            </tr>
            <tr>
                <td><strong>APP_URL Constant:</strong></td>
                <td><code><?php echo htmlspecialchars(APP_URL); ?></code></td>
            </tr>
            <tr>
                <td><strong>Current Request URI:</strong></td>
                <td><code><?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?></code></td>
            </tr>
        </table>
    </div>

    <!-- Test Language Switching -->
    <div class="debug-section">
        <h2><i class="fas fa-exchange-alt"></i> Test Language Switching</h2>
        <p class="mb-3">Click a button to switch language via the set-language.php handler:</p>
        <div class="btn-group" role="group">
            <?php foreach (getSupportedLanguages() as $lang_code => $lang_name): ?>
                <a href="<?php echo APP_URL; ?>/includes/set-language.php?lang=<?php echo $lang_code; ?>" 
                   class="btn <?php echo $lang_code === $current_lang ? 'btn-primary' : 'btn-outline-primary'; ?>">
                    <?php echo htmlspecialchars($lang_name); ?>
                    <?php if ($lang_code === $current_lang): ?>
                        <i class="fas fa-check ms-2"></i>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- File Checks -->
    <div class="debug-section">
        <h2><i class="fas fa-file-check"></i> File Existence Checks</h2>
        <table class="table table-sm">
            <tr>
                <td><strong>includes/languages.php</strong></td>
                <td><span class="success"><i class="fas fa-check-circle"></i> Loaded</span></td>
            </tr>
            <tr>
                <td><strong>includes/set-language.php</strong></td>
                <td>
                    <?php 
                        $file = __DIR__ . '/includes/set-language.php';
                        if (file_exists($file)) {
                            echo '<span class="success"><i class="fas fa-check-circle"></i> Exists</span>';
                        } else {
                            echo '<span class="error"><i class="fas fa-times-circle"></i> NOT FOUND</span>';
                        }
                    ?>
                </td>
            </tr>
            <tr>
                <td><strong>includes/languages/en.php</strong></td>
                <td>
                    <?php 
                        $file = __DIR__ . '/includes/languages/en.php';
                        if (file_exists($file)) {
                            echo '<span class="success"><i class="fas fa-check-circle"></i> Exists</span>';
                        } else {
                            echo '<span class="error"><i class="fas fa-times-circle"></i> NOT FOUND</span>';
                        }
                    ?>
                </td>
            </tr>
            <tr>
                <td><strong>includes/languages/ny.php</strong></td>
                <td>
                    <?php 
                        $file = __DIR__ . '/includes/languages/ny.php';
                        if (file_exists($file)) {
                            echo '<span class="success"><i class="fas fa-check-circle"></i> Exists</span>';
                        } else {
                            echo '<span class="error"><i class="fas fa-times-circle"></i> NOT FOUND</span>';
                        }
                    ?>
                </td>
            </tr>
        </table>
    </div>

    <!-- Function Tests -->
    <div class="debug-section">
        <h2><i class="fas fa-flask"></i> Function Tests</h2>
        <table class="table table-sm">
            <tr>
                <td><strong>getCurrentLanguage()</strong></td>
                <td><span class="info"><?php echo htmlspecialchars(getCurrentLanguage()); ?></span></td>
            </tr>
            <tr>
                <td><strong>getCurrentLanguageName()</strong></td>
                <td><span class="info"><?php echo htmlspecialchars(getCurrentLanguageName()); ?></span></td>
            </tr>
            <tr>
                <td><strong>getSupportedLanguages()</strong></td>
                <td><span class="info"><?php echo implode(', ', array_values(getSupportedLanguages())); ?></span></td>
            </tr>
            <tr>
                <td><strong>_e('login')</strong></td>
                <td><span class="info"><?php _e('login'); ?></span></td>
            </tr>
            <tr>
                <td><strong>t('email')</strong></td>
                <td><span class="info"><?php echo htmlspecialchars(t('email')); ?></span></td>
            </tr>
        </table>
    </div>

    <!-- Sample Translations -->
    <div class="debug-section">
        <h2><i class="fas fa-language"></i> Sample Translations (Current: <?php echo htmlspecialchars($current_lang_name); ?>)</h2>
        <table class="table table-sm table-striped">
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Translation</th>
                </tr>
            </thead>
            <tbody>
                <tr><td><code>app_name</code></td><td><?php _e('app_name'); ?></td></tr>
                <tr><td><code>login</code></td><td><?php _e('login'); ?></td></tr>
                <tr><td><code>email</code></td><td><?php _e('email'); ?></td></tr>
                <tr><td><code>password</code></td><td><?php _e('password'); ?></td></tr>
                <tr><td><code>dashboard</code></td><td><?php _e('dashboard'); ?></td></tr>
                <tr><td><code>members</code></td><td><?php _e('members'); ?></td></tr>
                <tr><td><code>save</code></td><td><?php _e('save'); ?></td></tr>
                <tr><td><code>logout</code></td><td><?php _e('logout'); ?></td></tr>
            </tbody>
        </table>
    </div>

    <!-- Instructions -->
    <div class="debug-section">
        <h2><i class="fas fa-book"></i> How to Test</h2>
        <ol>
            <li>Click <strong>English</strong> or <strong>Chichewa</strong> button above</li>
            <li>You should be redirected to <code>includes/set-language.php</code></li>
            <li>Then automatically redirected back to this page</li>
            <li>Check if "Current Language (Session)" updated</li>
            <li>Refresh the page - language should persist</li>
            <li>Check if sample translations updated</li>
        </ol>
        <p class="mt-3 text-muted"><small><i class="fas fa-lightbulb"></i> The language will also be saved in a cookie that lasts 1 year.</small></p>
    </div>

    <!-- Quick Links -->
    <div class="debug-section text-center">
        <a href="auth/login.php" class="btn btn-primary me-2">Go to Login Page</a>
        <a href="zagcmms.php" class="btn btn-success me-2">Go to Landing Page</a>
        <a href="test-language-system.php" class="btn btn-info">Go to Test Page</a>
    </div>

</div>

</body>
</html>
