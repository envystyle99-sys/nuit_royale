<?php
// Database connection file
// Direct access to this file is blocked by .htaccess

// Ensure config.php is loaded
if (!defined('DB_HOST')) {
    require_once __DIR__ . '/../config.php';
}

try {
    // Build DSN
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    // Create PDO instance
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    
    // Set error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Set charset to utf8mb4
    $pdo->exec("SET NAMES utf8mb4");
    
} catch (PDOException $e) {
    // Log error but don't expose details to users
    error_log("Database connection failed: " . $e->getMessage());
    
    // In development, show error; in production, show generic message
    if (defined('APP_ENV') && APP_ENV === 'development') {
        die("Database connection failed: " . $e->getMessage());
    } else {
        die("Database connection error. Please try again later.");
    }
}
?>