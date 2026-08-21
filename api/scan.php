<?php
session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify authentication and permission
requireLogin();
requirePermission('DOOR_SCAN');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$ticketId = trim($input['ticket_id'] ?? '');

if (empty($ticketId)) {
    jsonResponse(['error' => 'Ticket ID required'], 400);
}

try {
    // Check ticket status
    $stmt = $pdo->prepare("
        SELECT id, buyer_name, gender, scanned, scanned_at, price 
        FROM tickets 
        WHERE id = :id 
        LIMIT 1
    ");
    $stmt->execute(['id' => $ticketId]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        jsonResponse([
            'status' => 'INVALID',
            'message' => 'Ticket not recognized'
        ]);
    }
    
    if ($ticket['scanned'] == 1) {
        jsonResponse([
            'status' => 'ALREADY_USED',
            'buyer_name' => $ticket['buyer_name'],
            'gender' => $ticket['gender'],
            'scanned_at' => $ticket['scanned_at'],
            'message' => 'Already admitted'
        ]);
    }
    
    // Mark as scanned
    $update = $pdo->prepare("
        UPDATE tickets 
        SET scanned = 1, scanned_at = NOW() 
        WHERE id = :id
    ");
    $update->execute(['id' => $ticketId]);
    
    jsonResponse([
        'status' => 'VALID',
        'buyer_name' => $ticket['buyer_name'],
        'gender' => $ticket['gender'],
        'price' => $ticket['price'],
        'scanned_at' => date('Y-m-d H:i:s'),
        'message' => 'Admitted - Welcome!'
    ]);
    
} catch (PDOException $e) {
    error_log("Scan error: " . $e->getMessage());
    jsonResponse(['error' => 'Database error occurred'], 500);
}
?>