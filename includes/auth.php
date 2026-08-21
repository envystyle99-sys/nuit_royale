<?php
// Authentication functions
// Direct access to this file is blocked by .htaccess

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user data from session
 * @return array|null
 */
function getUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'role' => $_SESSION['role'] ?? '',
        'name' => $_SESSION['name'] ?? ''
    ];
}

/**
 * Require user to be logged in, redirect if not
 * @return void
 */
function requireLogin() {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user is logged in
    if (empty($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
    
    // Check session expiration
    $duration = defined('SESSION_DURATION') ? SESSION_DURATION : 14400;
    $neverExpires = defined('SUPER_ADMIN_NEVER_EXPIRES') && SUPER_ADMIN_NEVER_EXPIRES;
    $isSuperAdmin = ($_SESSION['role'] ?? '') === 'super_admin';
    
    // Only check expiration if not super admin with never-expires privilege
    if (!($isSuperAdmin && $neverExpires)) {
        $lastActivity = $_SESSION['last_activity'] ?? 0;
        if (time() - $lastActivity > $duration) {
            session_destroy();
            header('Location: /login.php?expired=1');
            exit;
        }
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
}

/**
 * Check if current user is Super Admin
 * @return bool
 */
function isSuperAdmin() {
    if (!isLoggedIn()) {
        return false;
    }
    return ($_SESSION['role'] ?? '') === 'super_admin';
}

/**
 * Check if user has a specific permission
 * @param string $permission Permission flag (e.g., 'TICKET_SELL', 'DOOR_SCAN', 'STAND_ACCESS:1')
 * @return bool
 */
function hasPermission($permission) {
    // Super Admin has all permissions
    if (isSuperAdmin()) {
        return true;
    }
    
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return false;
    }
    
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM permissions WHERE user_id = :uid AND permission = :perm LIMIT 1");
        $stmt->execute(['uid' => $userId, 'perm' => $permission]);
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Permission check failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Require a specific permission, redirect or return error if not granted
 * @param string $permission Permission flag
 * @param bool $isApi Whether this is an API call (returns JSON error instead of redirect)
 * @return void
 */
function requirePermission($permission, $isApi = false) {
    requireLogin();
    
    if (!hasPermission($permission)) {
        if ($isApi || (defined('API_REQUEST') && API_REQUEST === true)) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['error' => 'You do not have permission for this action']);
            exit;
        } else {
            header('HTTP/1.0 403 Forbidden');
            echo '<!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Access Denied - Nuit Royale</title>
                <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
                <link rel="stylesheet" href="/assets/css/style.css">
                <style>
                    body {
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        min-height: 100vh;
                        text-align: center;
                        padding: 20px;
                    }
                    .error-code {
                        font-size: 72px;
                        font-weight: 700;
                        color: var(--accent);
                        font-family: var(--font-display);
                    }
                    .error-message {
                        font-size: 18px;
                        margin: 20px 0;
                    }
                </style>
            </head>
            <body>
                <div>
                    <div class="error-code">403</div>
                    <div class="error-message">Access Denied</div>
                    <p>You do not have permission to access this page.</p>
                    <a href="/dashboard.php" class="btn" style="background: var(--accent); color: white; text-decoration: none; display: inline-block; margin-top: 20px;">Go to Dashboard</a>
                </div>
            </body>
            </html>';
            exit;
        }
    }
}

/**
 * Get all permissions for a user
 * @param int $userId
 * @return array
 */
function getUserPermissions($userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT permission FROM permissions WHERE user_id = :uid");
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Get user permissions failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Grant a permission to a user
 * @param int $userId
 * @param string $permission
 * @param int $grantedBy
 * @return bool
 */
function grantPermission($userId, $permission, $grantedBy) {
    global $pdo;
    
    try {
        // Check if already exists
        $check = $pdo->prepare("SELECT id FROM permissions WHERE user_id = :uid AND permission = :perm");
        $check->execute(['uid' => $userId, 'perm' => $permission]);
        
        if ($check->fetch()) {
            return true; // Already granted
        }
        
        $stmt = $pdo->prepare("INSERT INTO permissions (user_id, permission, granted_by) VALUES (:uid, :perm, :granted)");
        return $stmt->execute(['uid' => $userId, 'perm' => $permission, 'granted' => $grantedBy]);
    } catch (PDOException $e) {
        error_log("Grant permission failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Revoke a permission from a user
 * @param int $userId
 * @param string $permission
 * @return bool
 */
function revokePermission($userId, $permission) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM permissions WHERE user_id = :uid AND permission = :perm");
        return $stmt->execute(['uid' => $userId, 'perm' => $permission]);
    } catch (PDOException $e) {
        error_log("Revoke permission failed: " . $e->getMessage());
        return false;
    }
}
?>