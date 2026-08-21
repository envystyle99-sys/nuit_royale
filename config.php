<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'nuit_royale_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application Settings
define('APP_ENV', 'development'); // 'production' hides errors from users
define('SESSION_DURATION', 14400); // 4 hours in seconds

// Super Admin Settings
define('SUPER_ADMIN_USERNAME', 'yaaf');
define('SUPER_ADMIN_NEVER_EXPIRES', true); // Session never times out for Super Admin

// Error Reporting
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone
date_default_timezone_set('Africa/Douala');