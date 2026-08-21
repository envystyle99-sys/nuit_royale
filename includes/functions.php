<?php
// Helper functions
// Direct access to this file is blocked by .htaccess

/**
 * Sanitize output for HTML
 * @param string $input
 * @return string
 */
function sanitize($input) {
    if ($input === null) {
        return '';
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Send JSON response and exit
 * @param mixed $data
 * @param int $statusCode
 * @return void
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Generate UUID v4
 * @return string
 */
function generateUUID() {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // Set version to 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // Set bits 6-7 to 10
    
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Format amount as XAF currency
 * @param int $amount
 * @return string
 */
function formatXAF($amount) {
    return number_format((int)$amount, 0, '', ' ') . ' XAF';
}

/**
 * Get complete finance summary
 * @param PDO $pdo
 * @return array
 */
function getFinanceSummary($pdo) {
    try {
        // Ticket revenue
        $ticketRevenue = $pdo->query("SELECT COALESCE(SUM(price), 0) FROM tickets")->fetchColumn();
        
        // Stand revenue (non-voided sales)
        $standRevenue = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM sales WHERE voided = 0")->fetchColumn();
        
        // Total revenue
        $totalRevenue = $ticketRevenue + $standRevenue;
        
        // Total contributions
        $totalContributions = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM contributions")->fetchColumn();
        
        // Total cash in
        $totalCashIn = $totalRevenue + $totalContributions;
        
        // Total expenses
        $totalExpenses = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn();
        
        // Net available
        $netAvailable = $totalCashIn - $totalExpenses;
        
        return [
            'ticket_revenue' => (int)$ticketRevenue,
            'stand_revenue' => (int)$standRevenue,
            'total_revenue' => (int)$totalRevenue,
            'total_contributions' => (int)$totalContributions,
            'total_cash_in' => (int)$totalCashIn,
            'total_expenses' => (int)$totalExpenses,
            'net_available' => (int)$netAvailable
        ];
    } catch (PDOException $e) {
        error_log("Get finance summary failed: " . $e->getMessage());
        return [
            'ticket_revenue' => 0,
            'stand_revenue' => 0,
            'total_revenue' => 0,
            'total_contributions' => 0,
            'total_cash_in' => 0,
            'total_expenses' => 0,
            'net_available' => 0
        ];
    }
}

/**
 * Validate and sanitize email
 * @param string $email
 * @return string|false
 */
function validateEmail($email) {
    $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $email;
    }
    return false;
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token
 * @return bool
 */
function verifyCsrfToken($token) {
    if (empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Log user action for audit trail
 * @param PDO $pdo
 * @param int $userId
 * @param string $action
 * @param string $details
 * @return bool
 */
function logAction($pdo, $userId, $action, $details = '') {
    try {
        // Create audit_log table if not exists (optional feature)
        $createTable = "
            CREATE TABLE IF NOT EXISTS audit_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                action VARCHAR(100) NOT NULL,
                details TEXT,
                ip_address VARCHAR(45),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ";
        $pdo->exec($createTable);
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (:uid, :action, :details, :ip)");
        return $stmt->execute([
            'uid' => $userId,
            'action' => $action,
            'details' => $details,
            'ip' => $ip
        ]);
    } catch (PDOException $e) {
        error_log("Audit log failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get recent activity for dashboard
 * @param PDO $pdo
 * @param int $limit
 * @return array
 */
function getRecentActivity($pdo, $limit = 10) {
    $activities = [];
    
    try {
        // Get recent ticket sales
        $tickets = $pdo->prepare("
            SELECT t.id, t.buyer_name, t.price, t.created_at, u.name as seller
            FROM tickets t
            JOIN users u ON u.id = t.generated_by
            ORDER BY t.created_at DESC
            LIMIT :limit
        ");
        $tickets->bindValue(':limit', $limit, PDO::PARAM_INT);
        $tickets->execute();
        
        while ($row = $tickets->fetch()) {
            $activities[] = [
                'type' => 'ticket',
                'description' => "Ticket sold to {$row['buyer_name']} by {$row['seller']}",
                'amount' => $row['price'],
                'time' => $row['created_at']
            ];
        }
        
        // Get recent stand sales
        $sales = $pdo->prepare("
            SELECT s.total_price, s.created_at, p.name as product_name, u.name as seller
            FROM sales s
            JOIN products p ON p.id = s.product_id
            JOIN users u ON u.id = s.sold_by
            WHERE s.voided = 0
            ORDER BY s.created_at DESC
            LIMIT :limit
        ");
        $sales->bindValue(':limit', $limit, PDO::PARAM_INT);
        $sales->execute();
        
        while ($row = $sales->fetch()) {
            $activities[] = [
                'type' => 'sale',
                'description' => "Sold {$row['product_name']} by {$row['seller']}",
                'amount' => $row['total_price'],
                'time' => $row['created_at']
            ];
        }
        
        // Sort by time and limit
        usort($activities, function($a, $b) {
            return strtotime($b['time']) - strtotime($a['time']);
        });
        
        return array_slice($activities, 0, $limit);
        
    } catch (PDOException $e) {
        error_log("Get recent activity failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Get time ago string
 * @param string $datetime
 * @return string
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return $diff . ' seconds ago';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('Y-m-d', $timestamp);
    }
}

/**
 * Redirect with message (uses session flash)
 * @param string $url
 * @param string $message
 * @param string $type
 * @return void
 */
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit;
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'text' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'success'
        ];
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return $message;
    }
    return null;
}
?>