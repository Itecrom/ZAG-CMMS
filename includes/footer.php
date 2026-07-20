<?php
/**
 * Footer Component
 * Display footer with copyright and version info
 */

declare(strict_types=1);
?>

<!-- Main Footer -->
<footer class="main-footer" style="background-color: #f8f9fa; border-top: 3px solid #1e3a8a;">
    <div class="float-right d-none d-sm-inline">
        <strong style="color: #1e3a8a;">Version</strong> 1.0.0
    </div>

    <strong style="color: #1e3a8a;">
        <i class="fas fa-copyright"></i> 2024-<?= date('Y'); ?> 
        <?= e(CHURCH_NAME); ?>
    </strong> - Church Members Management System

</footer>
<!-- /.main-footer -->

<!-- AdminLTE Scripts (required for sidebar responsiveness and all widgets) -->
<script src="<?= APP_URL; ?>/assets/adminlte/plugins/jquery/jquery.min.js"></script>
<script src="<?= APP_URL; ?>/assets/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL; ?>/assets/adminlte/dist/js/adminlte.min.js"></script>
