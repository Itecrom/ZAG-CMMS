<?php
/**
 * Language System Test Page
 * Visit: http://localhost/ZAG-CMMS/test-language-system.php
 * 
 * This page helps verify that the multi-language system is working correctly
 */

declare(strict_types=1);

require_once 'includes/init.php';

// Redirect to login if not on this test page
$isTestPage = true;
?>

<!DOCTYPE html>
<html lang="<?php echo getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Language System Test | ZAG-CMMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .test-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .test-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }
        .test-header {
            color: #1e3a8a;
            margin-bottom: 10px;
            font-weight: 700;
        }
        .test-item {
            border-left: 4px solid #1e3a8a;
            padding-left: 15px;
            margin: 15px 0;
        }
        .language-buttons {
            display: flex;
            gap: 10px;
            margin: 20px 0;
        }
        .language-buttons a {
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: 2px solid #1e3a8a;
        }
        .language-buttons a.active {
            background-color: #1e3a8a;
            color: white;
        }
        .language-buttons a.inactive {
            background-color: transparent;
            color: #1e3a8a;
        }
        .language-buttons a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(30, 58, 138, 0.3);
        }
        .status-pass {
            color: #10b981;
            font-weight: 600;
        }
        .status-fail {
            color: #ef4444;
            font-weight: 600;
        }
        .translation-table {
            width: 100%;
            margin: 20px 0;
        }
        .translation-table th, .translation-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .translation-table th {
            background-color: #f3f4f6;
            font-weight: 600;
            color: #1e3a8a;
        }
    </style>
</head>
<body>

<div class="test-container">
    
    <!-- Header -->
    <div class="test-card text-center">
        <h1 style="color: #1e3a8a; margin-bottom: 10px;">
            <i class="fas fa-globe"></i> Language System Test
        </h1>
        <p class="text-muted">Verify multi-language functionality is working correctly</p>
    </div>

    <!-- Language Selection -->
    <div class="test-card">
        <h2 class="test-header">
            <i class="fas fa-language"></i> Select Language
        </h2>
        <p class="text-muted">Click a button to switch languages:</p>
        <div class="language-buttons">
            <?php foreach (getSupportedLanguages() as $lang_code => $lang_name): ?>
                <a href="?lang=<?php echo $lang_code; ?>" 
                   class="<?php echo $lang_code === getCurrentLanguage() ? 'active' : 'inactive'; ?>">
                    <?php echo htmlspecialchars($lang_name); ?>
                    <?php if ($lang_code === getCurrentLanguage()): ?>
                        <i class="fas fa-check ms-2"></i>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <p class="text-muted small mt-3">
            <i class="fas fa-info-circle"></i> 
            Current Language: <strong><?php echo htmlspecialchars(getCurrentLanguageName()); ?></strong>
        </p>
    </div>

    <!-- System Status -->
    <div class="test-card">
        <h2 class="test-header">
            <i class="fas fa-check-circle"></i> System Status
        </h2>
        <div class="test-item">
            <strong>Language Code:</strong> 
            <span class="status-pass"><?php echo htmlspecialchars(getCurrentLanguage()); ?></span>
        </div>
        <div class="test-item">
            <strong>Language Name:</strong> 
            <span class="status-pass"><?php echo htmlspecialchars(getCurrentLanguageName()); ?></span>
        </div>
        <div class="test-item">
            <strong>Supported Languages:</strong> 
            <span class="status-pass"><?php echo implode(', ', array_values(getSupportedLanguages())); ?></span>
        </div>
        <div class="test-item">
            <strong>Cookie Set:</strong> 
            <?php if (isset($_COOKIE['language'])): ?>
                <span class="status-pass">✓ Yes (<?php echo htmlspecialchars($_COOKIE['language']); ?>)</span>
            <?php else: ?>
                <span class="status-fail">✗ No (will be set on next page load)</span>
            <?php endif; ?>
        </div>
        <div class="test-item">
            <strong>Session Set:</strong> 
            <?php if (isset($_SESSION['language'])): ?>
                <span class="status-pass">✓ Yes (<?php echo htmlspecialchars($_SESSION['language']); ?>)</span>
            <?php else: ?>
                <span class="status-fail">✗ No</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Translation Tests -->
    <div class="test-card">
        <h2 class="test-header">
            <i class="fas fa-file-alt"></i> Common Translations
        </h2>
        <p class="text-muted mb-3">Here are 20 key translations to verify:</p>
        <table class="translation-table">
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Translation</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>app_name</code></td>
                    <td><?php _e('app_name'); ?></td>
                </tr>
                <tr>
                    <td><code>login</code></td>
                    <td><?php _e('login'); ?></td>
                </tr>
                <tr>
                    <td><code>register</code></td>
                    <td><?php _e('register'); ?></td>
                </tr>
                <tr>
                    <td><code>email</code></td>
                    <td><?php _e('email'); ?></td>
                </tr>
                <tr>
                    <td><code>password</code></td>
                    <td><?php _e('password'); ?></td>
                </tr>
                <tr>
                    <td><code>dashboard</code></td>
                    <td><?php _e('dashboard'); ?></td>
                </tr>
                <tr>
                    <td><code>members</code></td>
                    <td><?php _e('members'); ?></td>
                </tr>
                <tr>
                    <td><code>save</code></td>
                    <td><?php _e('save'); ?></td>
                </tr>
                <tr>
                    <td><code>delete</code></td>
                    <td><?php _e('delete'); ?></td>
                </tr>
                <tr>
                    <td><code>logout</code></td>
                    <td><?php _e('logout'); ?></td>
                </tr>
                <tr>
                    <td><code>notifications</code></td>
                    <td><?php _e('notifications'); ?></td>
                </tr>
                <tr>
                    <td><code>profile</code></td>
                    <td><?php _e('profile'); ?></td>
                </tr>
                <tr>
                    <td><code>settings</code></td>
                    <td><?php _e('settings'); ?></td>
                </tr>
                <tr>
                    <td><code>saved_successfully</code></td>
                    <td><?php _e('saved_successfully'); ?></td>
                </tr>
                <tr>
                    <td><code>deleted_successfully</code></td>
                    <td><?php _e('deleted_successfully'); ?></td>
                </tr>
                <tr>
                    <td><code>error</code></td>
                    <td><?php _e('error'); ?></td>
                </tr>
                <tr>
                    <td><code>success</code></td>
                    <td><?php _e('success'); ?></td>
                </tr>
                <tr>
                    <td><code>no_results</code></td>
                    <td><?php _e('no_results'); ?></td>
                </tr>
                <tr>
                    <td><code>all_rights_reserved</code></td>
                    <td><?php _e('all_rights_reserved'); ?></td>
                </tr>
                <tr>
                    <td><code>church_name</code></td>
                    <td><?php _e('church_name'); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Instructions -->
    <div class="test-card">
        <h2 class="test-header">
            <i class="fas fa-book"></i> Testing Instructions
        </h2>
        <div class="test-item">
            <strong>1. Test Language Switching</strong>
            <p class="text-muted mt-2">Click the English or Chichewa button above. The entire table should update with translations in the selected language.</p>
        </div>
        <div class="test-item">
            <strong>2. Test Cookie Persistence</strong>
            <p class="text-muted mt-2">Select Chichewa, then refresh the page (F5). The language should remain Chichewa.</p>
        </div>
        <div class="test-item">
            <strong>3. Test on Real Pages</strong>
            <p class="text-muted mt-2">Go to login page (<a href="auth/login.php" target="_blank">auth/login.php</a>) and verify language buttons appear and work.</p>
        </div>
        <div class="test-item">
            <strong>4. Check All Translations</strong>
            <p class="text-muted mt-2">Look at the table above. All entries should show translations (not key names). If you see a key name like "login", the translation is missing.</p>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="test-card text-center">
        <h2 class="test-header">
            <i class="fas fa-link"></i> Quick Links
        </h2>
        <p>
            <a href="auth/login.php" class="btn btn-primary" target="_blank">
                <i class="fas fa-sign-in-alt"></i> Go to Login Page
            </a>
            <a href="zagcmms.php" class="btn btn-success" target="_blank">
                <i class="fas fa-home"></i> Go to Landing Page
            </a>
            <a href="test-language-system.php" class="btn btn-info">
                <i class="fas fa-refresh"></i> Refresh This Page
            </a>
        </p>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
