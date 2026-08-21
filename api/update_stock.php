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
    jsonResponse(['error' => 'Only Super Admin can update stock'], 403);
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

$productId = (int)($input['product_id'] ?? 0);
$newQuantity = (int)($input['new_quantity'] ?? -1);

if ($productId <= 0) {
    jsonResponse(['error' => 'Invalid product ID'], 400);
}

if ($newQuantity < 0) {
    jsonResponse(['error' => 'Quantity cannot be negative'], 400);
}

try {
    // Check if product exists
    $stmt = $pdo->prepare("
        SELECT id, name, stand_id 
        FROM products 
        WHERE id = :id 
        LIMIT 1
    ");
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        jsonResponse(['error' => 'Product not found'], 404);
    }
    
    // Update stock
    $update = $pdo->prepare("
        UPDATE products 
        SET quantity = :qty 
        WHERE id = :id
    ");
    $update->execute([
        'qty' => $newQuantity,
        'id' => $productId
    ]);
    
    jsonResponse([
        'success' => true,
        'product_id' => $productId,
        'product_name' => $product['name'],
        'new_quantity' => $newQuantity,
        'message' => "Stock updated to {$newQuantity}"
    ]);
    
} catch (PDOException $e) {
    error_log("Update stock error: " . $e->getMessage());
    jsonResponse(['error' => 'Database error occurred'], 500);
}
?>