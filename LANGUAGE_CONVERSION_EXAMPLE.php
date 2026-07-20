<?php
/**
 * Example: How to Convert a Page to Multi-Language Support
 * 
 * This example shows how to update an existing page to use the multi-language system.
 * Use this as a template for updating other pages in the application.
 */

declare(strict_types=1);

require_once '../includes/init.php';  // Automatically loads languages.php

// If already logged in redirect
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

// ... rest of your page logic ...

?>

<!DOCTYPE html>
<html lang="<?php echo getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('page_title'); ?> | <?= APP_NAME; ?></title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/zagcmms.css">
</head>
<body>

<div class="wrapper">
    <?php require_once '../includes/navbar.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>

    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <!-- BEFORE: <h1>Members</h1> -->
                        <!-- AFTER:  -->
                        <h1><?php _e('members'); ?></h1>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                
                <!-- Example: Translated button -->
                <div class="mb-3">
                    <!-- BEFORE: <button class="btn btn-primary">Add Member</button> -->
                    <!-- AFTER:  -->
                    <button class="btn btn-primary">
                        <i class="fas fa-plus"></i> <?php _e('add_new'); ?> <?php _e('member'); ?>
                    </button>
                </div>

                <!-- Example: Translated table -->
                <div class="card">
                    <div class="card-header">
                        <!-- BEFORE: <h3 class="card-title">Members List</h3> -->
                        <!-- AFTER:  -->
                        <h3 class="card-title"><?php _e('members'); ?> <?php _e('list'); ?></h3>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <!-- BEFORE: <th>Name</th> -->
                                    <!-- AFTER:  -->
                                    <th><?php _e('name'); ?></th>
                                    <th><?php _e('email'); ?></th>
                                    <th><?php _e('phone'); ?></th>
                                    <th><?php _e('status'); ?></th>
                                    <th><?php _e('action'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Your table body here -->
                                <tr>
                                    <td>John Doe</td>
                                    <td>john@example.com</td>
                                    <td>+265-9-123-4567</td>
                                    <td>
                                        <span class="badge bg-success"><?php _e('active'); ?></span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary"><?php _e('edit'); ?></button>
                                        <button class="btn btn-sm btn-danger"><?php _e('delete'); ?></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Example: Translated form -->
                <div class="card mt-4">
                    <div class="card-header">
                        <!-- BEFORE: <h3 class="card-title">Add New Member</h3> -->
                        <!-- AFTER:  -->
                        <h3 class="card-title"><?php _e('add_new'); ?> <?php _e('member'); ?></h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group mb-3">
                                <!-- BEFORE: <label>Full Name</label> -->
                                <!-- AFTER:  -->
                                <label><?php _e('full_name'); ?></label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>

                            <div class="form-group mb-3">
                                <!-- BEFORE: <label>Email Address</label> -->
                                <!-- AFTER:  -->
                                <label><?php _e('email'); ?></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>

                            <div class="form-group mb-3">
                                <!-- BEFORE: <label>Phone Number</label> -->
                                <!-- AFTER:  -->
                                <label><?php _e('phone'); ?></label>
                                <input type="tel" name="phone" class="form-control">
                            </div>

                            <div class="form-group mb-3">
                                <!-- BEFORE: <label>Status</label> -->
                                <!-- AFTER:  -->
                                <label><?php _e('status'); ?></label>
                                <select name="status" class="form-control">
                                    <option value="Active"><?php _e('active'); ?></option>
                                    <option value="Inactive"><?php _e('inactive'); ?></option>
                                </select>
                            </div>

                            <div class="form-group">
                                <!-- BEFORE: <button class="btn btn-primary">Save</button> -->
                                <!-- AFTER:  -->
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> <?php _e('save'); ?>
                                </button>
                                <button type="reset" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> <?php _e('cancel'); ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </section>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    // Example: Show translated alert
    function deleteConfirm() {
        // This text would come from your translation system in a real app
        const message = '<?php _e("confirm_delete"); ?>';
        return confirm(message);
    }
</script>

</body>
</html>

<?php
/**
 * QUICK CONVERSION CHECKLIST
 * 
 * When converting a page to multi-language support:
 * 
 * 1. [ ] Update includes:
 *    - Replace individual requires with: require_once '../includes/init.php';
 * 
 * 2. [ ] Check the current language is included in HTML:
 *    - <html lang="<?php echo getCurrentLanguage(); ?>">
 * 
 * 3. [ ] Replace all user-facing text with translation functions:
 *    - "Welcome" → <?php _e('login'); ?>
 *    - $message = "Save" → $message = ___('save');
 * 
 * 4. [ ] Add translation keys to language files if needed:
 *    - en.php: 'my_key' => 'English text',
 *    - ny.php: 'my_key' => 'Chichewa text',
 * 
 * 5. [ ] Test in both languages:
 *    - Click language switcher
 *    - Verify page displays correctly
 *    - Check for missing translations (shows key name)
 * 
 * 6. [ ] Common pages to update:
 *    - auth/register.php
 *    - auth/forgot-password.php
 *    - admin/dashboard.php
 *    - admin/members.php
 *    - admin/users.php
 *    - pastor/dashboard.php
 *    - homecell/dashboard.php
 *    - member/dashboard.php
 *    - member/profile.php
 * 
 * TIPS:
 * - Use _e('key') to echo directly in HTML
 * - Use ___('key') or t('key') when assigning to variables
 * - Keep translation keys short and descriptive
 * - Group related keys together in language files
 * - Always add new keys to BOTH en.php and ny.php
 */
