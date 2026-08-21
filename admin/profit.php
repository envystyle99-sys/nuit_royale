<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

// Only Super Admin can view profit split
if (!isSuperAdmin()) {
    header('HTTP/1.0 403 Forbidden');
    echo '<h1>403 - Access Denied</h1><p>Only Super Admin can access profit projection.</p>';
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

// Handle final settlement trigger
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['trigger_settlement'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid CSRF token';
    } else {
        // Log the settlement action (in production, this would generate reports)
        $message = 'Final settlement calculated. Payout projections are ready for review.';
    }
}

// Get finance data
$finance = getFinanceSummary($pdo);
$splitTable = $finance['split_table'];
$netAvailable = $finance['net_available'];
$totalContributions = $finance['total_contributions'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit Split - Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        .summary-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 20px;
        }
        .net-available {
            font-size: 42px;
            font-weight: 700;
            color: var(--success);
            text-align: center;
        }
        .net-negative {
            color: var(--error);
        }
        .warning-banner {
            background: rgba(245, 158, 11, 0.2);
            border: 1px solid var(--warning);
            border-radius: var(--radius);
            padding: 16px;
            margin-bottom: 20px;
            text-align: center;
            color: var(--warning);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        th {
            color: var(--accent);
            font-weight: 600;
        }
        .payout-positive {
            color: var(--success);
            font-weight: 700;
            font-size: 18px;
        }
        .payout-zero {
            color: var(--error);
        }
        .btn-settle {
            background: var(--accent);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: var(--radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
        }
        .btn-settle:active {
            transform: scale(0.98);
        }
        .nav-back {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--accent);
            text-decoration: none;
        }
        .toast {
            background: var(--success);
            color: white;
            padding: 12px;
            border-radius: var(--radius);
            margin-bottom: 20px;
        }
        .toast-error {
            background: var(--error);
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 24px;
            max-width: 400px;
            width: 90%;
        }
        .finance-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .stat-box {
            background: var(--bg);
            padding: 12px;
            border-radius: var(--radius-sm);
            text-align: center;
        }
        .stat-label {
            font-size: 12px;
            color: var(--text-secondary);
        }
        .stat-number {
            font-size: 20px;
            font-weight: 700;
            color: var(--accent);
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="/dashboard.php" class="nav-back">← Back to Dashboard</a>
        <h1>📊 Profit Split Projection</h1>
        
        <?php if ($message): ?>
            <div class="toast"><?= sanitize($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="toast toast-error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        
        <!-- Finance Summary -->
        <div class="summary-card">
            <div class="finance-stats">
                <div class="stat-box">
                    <div class="stat-label">Ticket Revenue</div>
                    <div class="stat-number"><?= number_format($finance['ticket_revenue'], 0, '', ' ') ?> XAF</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Stand Revenue</div>
                    <div class="stat-number"><?= number_format($finance['stand_revenue'], 0, '', ' ') ?> XAF</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Contributions</div>
                    <div class="stat-number"><?= number_format($finance['total_contributions'], 0, '', ' ') ?> XAF</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Expenses</div>
                    <div class="stat-number"><?= number_format($finance['total_expenses'], 0, '', ' ') ?> XAF</div>
                </div>
            </div>
            
            <div class="net-available <?= $netAvailable < 0 ? 'net-negative' : '' ?>">
                <?= number_format($netAvailable, 0, '', ' ') ?> XAF
            </div>
            <div style="text-align: center; color: var(--text-secondary);">Net Available for Distribution</div>
        </div>
        
        <?php if ($netAvailable < 0): ?>
            <div class="warning-banner">
                ⚠️ DEFICIT WARNING: Net available is negative. No profits will be distributed.
            </div>
        <?php endif; ?>
        
        <!-- Split Table -->
        <div class="summary-card">
            <h3>Projected Payout per Admin</h3>
            <table>
                <thead>
                    <tr>
                        <th>Admin</th>
                        <th>Contribution Paid</th>
                        <th>Share %</th>
                        <th>Projected Payout</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($splitTable as $admin): ?>
                        <tr>
                            <td><?= sanitize($admin['name']) ?></td>
                            <td><?= number_format($admin['paid'], 0, '', ' ') ?> XAF</td>
                            <td><?= $admin['share_pct'] ?>%</td>
                            <td class="<?= $admin['payout'] > 0 ? 'payout-positive' : ($admin['payout'] < 0 ? 'payout-zero' : '') ?>">
                                <?= number_format($admin['payout'], 0, '', ' ') ?> XAF
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; font-weight: 700;">
                    <span>Total Distributed:</span>
                    <span class="payout-positive"><?= number_format(array_sum(array_column($splitTable, 'payout')), 0, '', ' ') ?> XAF</span>
                </div>
                <?php if ($totalContributions > 0): ?>
                    <div style="font-size: 12px; color: var(--text-secondary); margin-top: 8px;">
                        * Payouts are proportional to contributions paid. Total contributions: <?= number_format($totalContributions, 0, '', ' ') ?> XAF
                    </div>
                <?php endif; ?>
            </div>
            
            <form method="POST" id="settlementForm">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="trigger_settlement" value="1">
                <button type="button" class="btn-settle" onclick="confirmSettlement()">💰 Trigger Final Settlement</button>
            </form>
        </div>
    </div>
    
    <!-- Confirmation Modal -->
    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <h2>⚠️ Confirm Final Settlement</h2>
            <p style="margin: 16px 0;">This action will finalize the profit distribution. This cannot be undone. Are you sure you want to proceed?</p>
            <div style="display: flex; gap: 12px;">
                <button class="btn" onclick="submitSettlement()" style="background: var(--accent); flex: 1;">Confirm</button>
                <button class="btn" onclick="closeConfirmModal()" style="background: var(--error); flex: 1;">Cancel</button>
            </div>
        </div>
    </div>
    
    <script src="/assets/js/app.js"></script>
    <script>
        function confirmSettlement() {
            document.getElementById('confirmModal').classList.add('active');
        }
        
        function closeConfirmModal() {
            document.getElementById('confirmModal').classList.remove('active');
        }
        
        function submitSettlement() {
            closeConfirmModal();
            document.getElementById('settlementForm').submit();
        }
        
        document.getElementById('confirmModal').addEventListener('click', function(e) {
            if (e.target === this) closeConfirmModal();
        });
    </script>
</body>
</html>