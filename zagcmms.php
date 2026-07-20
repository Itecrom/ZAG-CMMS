<?php

declare(strict_types=1);

require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/languages.php';

/*
|--------------------------------------------------------------------------
| Fetch Bible Verse from Online Source
|--------------------------------------------------------------------------
*/

$verse = null;
$verseText = "The Lord bless you and keep you; the Lord make his face to shine upon you.";
$verseReference = "Numbers 6:24-25";

// Try to fetch a random verse from Bible API
try {
    $apiUrl = "https://api.scripture.api.bible/v1/verses/de4e12af7f28f599-01/random?include=full-chapter";
    // Fallback: use a local array of verses if API fails
    $localVerses = [
        ['text' => 'The Lord bless you and keep you; the Lord make his face to shine upon you.', 'reference' => 'Numbers 6:24-25'],
        ['text' => 'For God so loved the world that he gave his one and only Son, that whoever believes in him shall not perish but have eternal life.', 'reference' => 'John 3:16'],
        ['text' => 'Trust in the Lord with all your heart and lean not on your own understanding.', 'reference' => 'Proverbs 3:5'],
        ['text' => 'I can do all this through him who gives me strength.', 'reference' => 'Philippians 4:13'],
        ['text' => 'Therefore do not worry about tomorrow, for tomorrow will worry about itself.', 'reference' => 'Matthew 6:34'],
        ['text' => 'Jesus answered, "I am the way and the truth and the life."', 'reference' => 'John 14:6'],
        ['text' => 'Love is patient, love is kind. It does not envy, it does not boast.', 'reference' => '1 Corinthians 13:4'],
        ['text' => 'So whether you eat or drink or whatever you do, do it all for the glory of God.', 'reference' => '1 Corinthians 10:31'],
        ['text' => 'The heavens declare the glory of God; the skies proclaim the work of his hands.', 'reference' => 'Psalm 19:1'],
        ['text' => 'And we know that in all things God works for the good of those who love him.', 'reference' => 'Romans 8:28'],
        ['text' => 'For the Lord is good and his love endures forever; his faithfulness continues through all generations.', 'reference' => 'Psalm 100:5'],
        ['text' => 'Blessed are those who have learned to acclaim you, who walk in the light of your presence, Lord.', 'reference' => 'Psalm 89:15'],
    ];
    
    // Select random verse
    $dailyVerse = $localVerses[array_rand($localVerses)];
    $verseText = $dailyVerse['text'];
    $verseReference = $dailyVerse['reference'];
} catch (Exception $e) {
    // Keep default verse
}

// Check if user is already logged in
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    switch ($_SESSION['role_id'] ?? 4) {
        case 1:
            header('Location: admin/dashboard.php');
            exit;
        case 2:
            header('Location: pastor/dashboard.php');
            exit;
        case 3:
            header('Location: homecell/dashboard.php');
            exit;
        default:
            header('Location: member/dashboard.php');
            exit;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZAG-CMMS | Church Members Management System</title>

    <link rel="stylesheet" href="assets/css/zagcmms.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
</head>

<body>

    <!-- ========== NAVBAR ========== -->
    <nav class="navbar-custom">
        <div class="navbar-container">
            <a href="zagcmms.php" class="navbar-logo">
                <i class="fas fa-church"></i>
                ZAG-CMMS
            </a>
            <ul class="navbar-links">
                <li><a href="#login-section"><?php _e('login'); ?></a></li>
                <li><a href="#register-section"><?php _e('register'); ?></a></li>
                <li><a href="#features-section"><?php _e('features'); ?> Features</a></li>
                <li style="margin-left: auto;">
                    <div style="display: flex; gap: 8px;">
                        <?php foreach (getSupportedLanguages() as $lang_code => $lang_name): ?>
                            <a href="<?php echo APP_URL; ?>/includes/set-language.php?lang=<?php echo $lang_code; ?>" 
                               class="btn btn-sm <?php echo $lang_code === getCurrentLanguage() ? 'btn-primary' : 'btn-outline-primary'; ?>"
                               style="font-size: 0.85rem; padding: 6px 12px; border-radius: 4px; text-decoration: none; color: inherit;">
                                <?php echo htmlspecialchars(substr($lang_name, 0, 2)); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </li>
            </ul>
        </div>
    </nav>

    <!-- ========== MAIN CONTENT ========== -->
    <div class="main-content">
        <div class="container-custom">

            <!-- ========== HERO SECTION ========== -->
            <div class="hero-section">
                <div class="church-name">
                    <div>
                        <h1>ZAG-CMMS</h1>
                        <p>Zomba Assemblies of God</p>
                    </div>
                </div>
                <p>Church Members Management System</p>
            </div>

            <!-- ========== DAILY VERSE ========== -->
            <div class="verse-section">
                <div class="verse-text">
                    <i class="fas fa-quote-left" style="color: var(--lighter-blue); margin-right: 0.5rem;"></i>
                    <?= htmlspecialchars($verseText); ?>
                </div>
                <div class="verse-reference">
                    — <?= htmlspecialchars($verseReference); ?>
                </div>
            </div>

            <!-- ========== LOGIN CARDS ========== -->
            <div id="login-section" style="margin-top: 3rem;">
                <h2 style="color: white; text-align: center; margin-bottom: 2rem; font-size: 2rem;">
                    <i class="fas fa-sign-in-alt"></i> Login Options
                </h2>

                <div class="cards-grid">

                    <!-- Admin Login -->
                    <div class="card-custom">
                        <div class="card-header-custom">
                            <div class="card-icon">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div class="card-title">System Administrator</div>
                            <div class="card-subtitle">Full System Access</div>
                        </div>
                        <div class="card-body-custom">
                            <p class="card-description">
                                Manage all members, homecells, users, and generate reports
                            </p>
                            <span class="role-badge">Admin Access</span>
                            <div style="margin-top: 1.5rem;">
                                <a href="auth/login.php" class="btn-custom">
                                    <i class="fas fa-arrow-right"></i> Admin Login
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Pastor Login -->
                    <div class="card-custom">
                        <div class="card-header-custom">
                            <div class="card-icon">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <div class="card-title">Church Pastor</div>
                            <div class="card-subtitle">Church-wide Overview</div>
                        </div>
                        <div class="card-body-custom">
                            <p class="card-description">
                                View all members, homecells, and generate comprehensive reports
                            </p>
                            <span class="role-badge">Pastor Access</span>
                            <div style="margin-top: 1.5rem;">
                                <a href="auth/login.php" class="btn-custom">
                                    <i class="fas fa-arrow-right"></i> Pastor Login
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Homecell Pastor Login -->
                    <div class="card-custom">
                        <div class="card-header-custom">
                            <div class="card-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="card-title">Homecell Pastor</div>
                            <div class="card-subtitle">Manage Your Homecell</div>
                        </div>
                        <div class="card-body-custom">
                            <p class="card-description">
                                Manage your homecell members, approvals, and transfers
                            </p>
                            <span class="role-badge">Homecell Access</span>
                            <div style="margin-top: 1.5rem;">
                                <a href="auth/login.php" class="btn-custom">
                                    <i class="fas fa-arrow-right"></i> HC Pastor Login
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Member Login -->
                    <div class="card-custom">
                        <div class="card-header-custom">
                            <div class="card-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="card-title">Church Member</div>
                            <div class="card-subtitle">Personal Dashboard</div>
                        </div>
                        <div class="card-body-custom">
                            <p class="card-description">
                                View your profile, membership status, and announcements
                            </p>
                            <span class="role-badge">Member Access</span>
                            <div style="margin-top: 1.5rem;">
                                <a href="auth/login.php" class="btn-custom">
                                    <i class="fas fa-arrow-right"></i> Member Login
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- ========== REGISTER SECTION ========== -->
            <div id="register-section" style="margin-top: 4rem;">
                <h2 style="color: white; text-align: center; margin-bottom: 2rem; font-size: 2rem;">
                    <i class="fas fa-user-plus"></i> Join Our Church Community
                </h2>

                <div class="cards-grid">
                    <div class="card-custom" style="grid-column: 1/-1; max-width: 500px; margin: 0 auto;">
                        <div class="card-header-custom" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                            <div class="card-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div class="card-title">Register as a Member</div>
                            <div class="card-subtitle">Create your account</div>
                        </div>
                        <div class="card-body-custom">
                            <p class="card-description">
                                Join our church community. Register now to be added to our member database and enjoy full access to member portal features.
                            </p>
                            <p style="color: #999; font-size: 0.9rem; margin-bottom: 1.5rem;">
                                <i class="fas fa-info-circle"></i> Your registration will need approval from an administrator.
                            </p>
                            <a href="auth/register.php" class="btn-custom btn-register">
                                <i class="fas fa-user-plus"></i> Start Registration
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========== FEATURES SECTION ========== -->
            <div id="features-section" class="features-section">
                <h2><i class="fas fa-star"></i> Our Features</h2>
                <div class="features-list">
                    <div class="feature-item">
                        <i class="fas fa-users-cog feature-icon"></i>
                        <span class="feature-text">Member Management</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-home feature-icon"></i>
                        <span class="feature-text">Homecell Management</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-file-pdf feature-icon"></i>
                        <span class="feature-text">PDF Reports</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-file-excel feature-icon"></i>
                        <span class="feature-text">Excel Export</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-bell feature-icon"></i>
                        <span class="feature-text">Notifications</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-chart-bar feature-icon"></i>
                        <span class="feature-text">Analytics</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-lock feature-icon"></i>
                        <span class="feature-text">Secure Access</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-audit feature-icon"></i>
                        <span class="feature-text">Audit Trail</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- ========== FOOTER ========== -->
    <footer class="footer-custom">
        <div class="footer-text">
            <p>
                © <?= date('Y'); ?> <strong>Zomba Assemblies of God</strong> - All Rights Reserved
            </p>
            <p style="margin-top: 0.5rem; font-size: 0.85rem; color: var(--lighter-blue);">
                Built with <i class="fas fa-heart" style="color: #ff6b6b;"></i> by ZAG Media Team | 
                <a href="#">Privacy Policy</a> | 
                <a href="#">Terms of Service</a>
            </p>
        </div>
    </footer>

    <!-- Scripts -->
    <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add scroll animation
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.card-custom, .features-section').forEach(el => {
            observer.observe(el);
        });
    </script>

</body>

</html>
