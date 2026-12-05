<?php
declare(strict_types=1);

/*
 * JorizMac Extreme Internet Cafe - configuration
 * XAMPP defaults: host 127.0.0.1, user root, empty password.
 * Change DB_* if your MySQL setup is different.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'jorizmac');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'JorizMac Extreme Internet Cafe');
define('APP_TIMEZONE', 'Asia/Manila');

// A new registration must be approved by an admin within this many minutes.
define('APPROVAL_WINDOW_MINUTES', 60);

// Used by install.php / database/schema.sql to seed the first admin account.
// IMPORTANT: log in as admin and change this password from the admin panel.
define('DEFAULT_ADMIN_USERNAME', 'admin');
define('DEFAULT_ADMIN_PASSWORD', 'admin123');
