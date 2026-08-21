<?php
session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify authentication and super admin status
requireLogin();

if (!isSuperAdmin()) {
    jsonResponse(['error' => 'Only Super Admin can void sales'], 403);
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// Verify CSRF token
$input = json_decode(file_get_contents('php://input'), true);
$csrfToken = $input['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    jsonResponse(['error' => 'Invalid CSRF token'], 403);
}

$saleId = (int)($input['sale_id'] ?? 0);
$reason = trim($input['reason'] ?? '');

if ($saleId <= 0) {
    jsonResponse(['error' => 'Invalid sale ID'], 400);
}

if (empty($reason)) {
    jsonResponse(['error' => 'Void reason is required'], 400);
}

try {
    // Check if sale exists and is not already voided
    $stmt = $pdo->prepare("
        SELECT id, product_id, quantity, voided 
        FROM sales 
        WHERE id = :id 
        LIMIT 1
    ");
    $stmt->execute(['id' => $saleId]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        jsonResponse(['error' => 'Sale not found'], 404);
    }
    
    if ($sale['voided'] == 1) {
        jsonResponse(['error' => 'Sale already voided'], 400);
    }
    
    // Begin transaction to void sale and restore stock
    $pdo->beginTransaction();
    
    // Mark sale as voided
    $update = $pdo->prepare("
        UPDATE sales 
        SET voided = 1, void_reason = :reason 
        WHERE id = :id
    ");
    $update->execute(['reason' => $reason, 'id' => $saleId]);
    
    // Restore product stock
    $restore = $pdo->prepare("
        UPDATE products 
        SET quantity = quantity + :qty 
        WHERE id = :pid
    ");
    $restore->execute([
        'qty' => $sale['quantity'],
        'pid' => $sale['product_id']
    ]);
    
    $pdo->commit();
    
    jsonResponse([
        'success' => true,
        'message' => 'Sale voided and stock restored'
    ]);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Void sale error: " . $e->getMessage());
    jsonResponse(['error' => 'Database error occurred'], 500);
}
?>