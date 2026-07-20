<?php
/**
 * Master Includes File
 * Include this single file instead of including multiple files
 * Usage: require_once '../includes/init.php';
 */

declare(strict_types=1);

// Core Configuration and Database
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/languages.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/analytics.php';
require_once __DIR__ . '/notifications.php';

// UI Components (loaded on demand in page templates)
// - navbar.php
// - sidebar.php
// - footer.php

// Security and Validation Functions
// - csrf.php (included in functions.php)

// Analytics and Notifications
// - analytics.php (created below)
// - notifications.php (created below)

// PDF Export
// - pdf-export.php (created below)
