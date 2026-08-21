<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

// Only Super Admin can manage contributions
if (!isSuperAdmin()) {
    header('HTTP/1.0 403 Forbidden');
    echo '<h1>403 - Access Denied</h1><p>Only Super Admin can manage contributions.</p>';
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';
$selectedUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Handle contribution addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_contribution'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid CSRF token';
    } else {
        $user_id = (int)$_POST['user_id'];
        $amount = (int)$_POST['amount'];
        $note = trim($_POST['note'] ?? '');
        
        if ($user_id <= 0 || $amount <= 0) {
            $error = 'Invalid user or amount';
        } else {
            $stmt = $pdo->prepare("INSERT INTO contributions (user_id, amount, recorded_by, note) VALUES (:uid, :amt, :admin, :note)");
            $stmt->execute(['uid' => $user_id, 'amt' => $amount, 'admin' => $_SESSION['user_id'], 'note' => $note]);
            $message = 'Contribution recorded successfully';
            $selectedUserId = $user_id;
        }
    }
}

// Get all admins
$admins = $pdo->query("SELECT id, name FROM users WHERE role IN ('admin', 'super_admin') ORDER BY name")->fetchAll();

// Get contributions for selected user
$contributions = [];
$userInfo = null;
$totalPaid = 0;
$targetAmount = 45000; // 45,000 XAF target per admin

if ($selectedUserId > 0) {
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $selectedUserId]);
    $userInfo = $stmt->fetch();
    
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as recorded_by_name 
        FROM contributions c
        JOIN users u ON u.id = c.recorded_by
        WHERE c.user_id = :uid 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute(['uid' => $selectedUserId]);
    $contributions = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM contributions WHERE user_id = :uid");
    $stmt->execute(['uid' => $selectedUserId]);
    $totalPaid = $stmt->fetchColumn();
}

$remaining = max(0, $targetAmount - $totalPaid);
$status = $totalPaid >= $targetAmount ? '✅ Complete' : '⏳ Pending';
$statusClass = $totalPaid >= $targetAmount ? 'success' : 'warning';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contributions - Nuit Royale</title>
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
        .target {
            font-size: 18px;
            color: var(--text-secondary);
            margin-top: 5px;
        }
        .progress-bar {
            background: var(--bg);
            border-radius: 99px;
            height: 20px;
            margin-top: 15px;
            overflow: hidden;
        }
        .progress-fill {
            background: var(--accent);
            height: 100%;
            transition: width 0.3s ease;
        }
        .contribution-item {
            background: var(--bg);
            border-radius: var(--radius-sm);
            padding: 12px;
            margin-bottom: 8px;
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
        .badge-success {
            background: var(--success);
            color: white;
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 12px;
        }
        .badge-warning {
            background: var(--warning);
            color: #000;
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="/dashboard.php" class="nav-back">← Back to Dashboard</a>
        <h1>💰 Committee Contributions</h1>
        <p style="margin-bottom: 20px;">Target: <?= number_format($targetAmount, 0, '', ' ') ?> XAF per person</p>
        
        <?php if ($message): ?>
            <div class="toast"><?= sanitize($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="toast toast-error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        
        <!-- User Selection and Contribution Form -->
        <div class="summary-card">
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="add_contribution" value="1">
                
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
                        <label>Contribution Amount (XAF)</label>
                        <input type="number" name="amount" class="input" required min="1" step="1000">
                    </div>
                    <div class="form-group">
                        <label>Note (Optional)</label>
                        <input type="text" name="note" class="input" placeholder="e.g., Cash payment">
                    </div>
                    <button type="submit" class="btn" style="background: var(--accent); width: 100%;">Record Contribution</button>
                <?php endif; ?>
            </form>
        </div>
        
        <?php if ($selectedUserId > 0 && $userInfo): ?>
            <div class="summary-card">
                <h3><?= sanitize($userInfo['name']) ?></h3>
                <div class="total-paid"><?= number_format($totalPaid, 0, '', ' ') ?> XAF</div>
                <div class="target">Target: <?= number_format($targetAmount, 0, '', ' ') ?> XAF</div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= min(100, ($totalPaid / $targetAmount) * 100) ?>%"></div>
                </div>
                <div style="margin-top: 15px;">
                    <span class="badge-<?= $statusClass ?>"><?= $status ?></span>
                    <?php if ($remaining > 0): ?>
                        <div style="margin-top: 10px;">Remaining: <?= number_format($remaining, 0, '', ' ') ?> XAF</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <h3>Contribution History</h3>
            <?php foreach ($contributions as $contribution): ?>
                <div class="contribution-item">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 600;"><?= number_format($contribution['amount'], 0, '', ' ') ?> XAF</div>
                            <?php if ($contribution['note']): ?>
                                <div style="font-size: 12px; color: var(--text-secondary);">Note: <?= sanitize($contribution['note']) ?></div>
                            <?php endif; ?>
                            <div style="font-size: 11px; color: var(--text-secondary);">
                                Recorded by <?= sanitize($contribution['recorded_by_name']) ?> • <?= date('Y-m-d H:i', strtotime($contribution['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($contributions)): ?>
                <div class="card" style="text-align: center; padding: 40px;">No contributions recorded yet</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script src="/assets/js/app.js"></script>
</body>
</html>