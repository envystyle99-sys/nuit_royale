<?php
session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify authentication
requireLogin();

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$productId = (int)($input['product_id'] ?? 0);
$quantity = (int)($input['quantity'] ?? 0);

if ($productId <= 0 || $quantity <= 0) {
    jsonResponse(['error' => 'Invalid product or quantity'], 400);
}

// Get product details to verify stand permission
$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.price, p.quantity, p.stand_id, s.name as stand_name
    FROM products p
    JOIN stands s ON s.id = p.stand_id
    WHERE p.id = :pid AND s.is_active = 1
    LIMIT 1
");
$stmt->execute(['pid' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    jsonResponse(['error' => 'Product not found or inactive'], 404);
}

// Verify user has permission for this stand
if (!hasPermission('STAND_ACCESS:' . $product['stand_id'])) {
    jsonResponse(['error' => 'You do not have permission for this stand'], 403);
}

// Atomic stock decrement with transaction
try {
    $pdo->beginTransaction();
    
    // Select for update to lock the row
    $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id = :pid FOR UPDATE");
    $stmt->execute(['pid' => $productId]);
    $currentStock = $stmt->fetchColumn();
    
    if ($currentStock < $quantity) {
        $pdo->rollBack();
        jsonResponse(['error' => 'Insufficient stock', 'available' => $currentStock], 409);
    }
    
    // Update stock
    $update = $pdo->prepare("UPDATE products SET quantity = quantity - :qty WHERE id = :pid");
    $update->execute(['qty' => $quantity, 'pid' => $productId]);
    
    $totalPrice = $product['price'] * $quantity;
    
    // Record sale
    $insert = $pdo->prepare("
        INSERT INTO sales (product_id, sold_by, quantity, unit_price, total_price) 
        VALUES (:pid, :uid, :qty, :price, :total)
    ");
    $insert->execute([
        'pid' => $productId,
        'uid' => $_SESSION['user_id'],
        'qty' => $quantity,
        'price' => $product['price'],
        'total' => $totalPrice
    ]);
    
    $saleId = $pdo->lastInsertId();
    
    $pdo->commit();
    
    jsonResponse([
        'success' => true,
        'sale_id' => $saleId,
        'product_name' => $product['name'],
        'quantity' => $quantity,
        'unit_price' => $product['price'],
        'total_price' => $totalPrice,
        'new_stock' => $currentStock - $quantity,
        'message' => "Sold {$quantity} x {$product['name']}"
    ]);
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Sale error: " . $e->getMessage());
    jsonResponse(['error' => 'Database error occurred'], 500);
}
?>