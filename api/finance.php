<?php
session_start();
header("Content-Type: application/json");

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify authentication (all logged-in users can view finance)
requireLogin();

// Get finance summary using the shared function
$summary = getFinanceSummary($pdo);

// Add split table for profit calculation
$totalPaid = (int)($summary['total_contributions'] ?? 0);
$netAvailable = (int)($summary['net_available'] ?? 0);

// Get all admins with their contributions
$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.name,
        COALESCE(SUM(c.amount), 0) as paid
    FROM users u
    LEFT JOIN contributions c ON c.user_id = u.id
    WHERE u.role IN ('admin', 'super_admin')
    GROUP BY u.id, u.name
    ORDER BY u.name
");
$stmt->execute();
$admins = $stmt->fetchAll();

$adminCount = count($admins);
$splitTable = [];

foreach ($admins as $admin) {
    if ($totalPaid === 0 || $adminCount === 0) {
        $sharePct = $adminCount > 0 ? round(100 / $adminCount, 2) : 0;
        $payout = $adminCount > 0 ? round($netAvailable / $adminCount) : 0;
    } else {
        $sharePct = round(($admin['paid'] / $totalPaid) * 100, 2);
        $payout = $netAvailable > 0 ? round(($admin['paid'] / $totalPaid) * $netAvailable) : 0;
    }
    
    $splitTable[] = [
        'user_id' => $admin['id'],
        'name' => $admin['name'],
        'paid' => (int)$admin['paid'],
        'share_pct' => $sharePct,
        'payout' => $payout
    ];
}

$summary['split_table'] = $splitTable;

// Return JSON response
jsonResponse($summary);
?>