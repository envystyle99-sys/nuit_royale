<?php
session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify authentication and permission
requireLogin();
requirePermission('TICKET_SELL');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$buyerName = trim($input['buyer_name'] ?? '');
$gender = trim($input['gender'] ?? '');

// Validate input
if (empty($buyerName) || strlen($buyerName) < 2 || strlen($buyerName) > 100) {
    jsonResponse(['error' => 'Buyer name must be between 2 and 100 characters'], 400);
}

if (!in_array($gender, ['male', 'female'])) {
    jsonResponse(['error' => 'Invalid gender selection'], 400);
}

// Calculate price
$price = ($gender === 'male') ? 3000 : 1000;

// Generate UUID v4 ticket ID
$ticketId = generateUUID();

try {
    // Insert ticket
    $stmt = $pdo->prepare("
        INSERT INTO tickets (id, generated_by, buyer_name, gender, price) 
        VALUES (:id, :uid, :name, :gender, :price)
    ");
    $stmt->execute([
        'id' => $ticketId,
        'uid' => $_SESSION['user_id'],
        'name' => $buyerName,
        'gender' => $gender,
        'price' => $price
    ]);
    
    jsonResponse([
        'success' => true,
        'ticket_id' => $ticketId,
        'qr_data' => $ticketId, // QR code data is just the ticket ID
        'buyer_name' => $buyerName,
        'gender' => $gender,
        'price' => $price,
        'message' => 'Ticket generated successfully'
    ]);
    
} catch (PDOException $e) {
    error_log("Ticket generation error: " . $e->getMessage());
    jsonResponse(['error' => 'Failed to generate ticket'], 500);
}
?>