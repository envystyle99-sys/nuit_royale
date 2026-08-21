<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

// Only Super Admin can manage ticket payments
if (!isSuperAdmin()) {
    header('HTTP/1.0 403 Forbidden');
    echo '<h1>403 - Access Denied</h1><p>Only Super Admin can manage ticket payments.</p>';
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';
$selectedUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Handle payment addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid CSRF token';
    } else {
        $user_id = (int)$_POST['user_id'];
        $amount = (int)$_POST['amount'];
        
        if ($user_id <= 0 || $amount <= 0) {
            $error = 'Invalid user or amount';
        } else {
            $stmt = $pdo->prepare("INSERT INTO ticket_payments (user_id, amount, recorded_by) VALUES (:uid, :amt, :admin)");
            $stmt->execute(['uid' => $user_id, 'amt' => $amount, 'admin' => $_SESSION['user_id']]);
            $message = 'Payment recorded successfully';
            $selectedUserId = $user_id;
        }
    }
}

// Get all admins
$admins = $pdo->query("SELECT id, name FROM users WHERE role IN ('admin', 'super_admin') ORDER BY name")->fetchAll();

// Get payments for selected user
$payments = [];
$userInfo = null;
$totalPaid = 0;

if ($selectedUserId > 0) {
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $selectedUserId]);
    $userInfo = $stmt->fetch();
    
    $stmt = $pdo->prepare("
        SELECT tp.*, u.name as recorded_by_name 
        FROM ticket_payments tp
        JOIN users u ON u.id = tp.recorded_by
        WHERE tp.user_id = :uid 
        ORDER BY tp.created_at DESC
    ");
    $stmt->execute(['uid' => $selectedUserId]);
    $payments = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM ticket_payments WHERE user_id = :uid");
    $stmt->execute(['uid' => $selectedUserId]);
    $totalPaid = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Payments - Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .summary-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }
        .total-paid {
            font-size: 36px;
            font-weight: 700;
            color: var(--accent);
        }
        .payment-item {
            background: var(--bg);
            border-radius: var(--radius-sm);
            padding: 12px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        .form-group {
            margin-bottom: 16px;
        }
        select.input, input.input {
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="/dashboard.php" class="nav-back">← Back to Dashboard</a>
        <h1>🎫 Ticket Payments</h1>
        
        <?php if ($message): ?>
            <div class="toast"><?= sanitize($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="toast toast-error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        
        <!-- User Selection and Payment Form -->
        <div class="summary-card">
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="add_payment" value="1">
                
                <div class="form-group">
                    <label>Select Admin</label>
                    <select name="user_id" class="input" required onchange="this.form.submit()">
                        <option value="">-- Select Admin --</option>
                        <?php foreach ($admins as $admin): ?>
                            <option value="<?= $admin['id'] ?>" <?= $selectedUserId == $admin['id'] ? 'selected' : '' ?>>
                                <?= sanitize($admin['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if ($selectedUserId > 0): ?>
                    <div class="form-group">
                        <label>Payment Amount (XAF)</label>
                        <input type="number" name="amount" class="input" required min="1" step="1000">
                    </div>
                    <button type="submit" class="btn" style="background: var(--accent); width: 100%;">Record Payment</button>
                <?php endif; ?>
            </form>
        </div>
        
        <?php if ($selectedUserId > 0 && $userInfo): ?>
            <div class="summary-card">
                <h3><?= sanitize($userInfo['name']) ?></h3>
                <div class="total-paid"><?= number_format($totalPaid, 0, '', ' ') ?> XAF</div>
                <div style="color: var(--text-secondary);">Total Ticket Money Handed Over</div>
            </div>
            
            <h3>Payment History</h3>
            <?php foreach ($payments as $payment): ?>
                <div class="payment-item">
                    <div>
                        <div style="font-weight: 600;"><?= number_format($payment['amount'], 0, '', ' ') ?> XAF</div>
                        <div style="font-size: 11px; color: var(--text-secondary);">
                            Recorded by <?= sanitize($payment['recorded_by_name']) ?> • <?= date('Y-m-d H:i', strtotime($payment['created_at'])) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($payments)): ?>
                <div class="card" style="text-align: center; padding: 40px;">No payments recorded yet</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="/assets/js/app.js"></script>
</body>
</html>