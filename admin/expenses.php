<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

// Only Super Admin can manage expenses
if (!isSuperAdmin()) {
    header('HTTP/1.0 403 Forbidden');
    echo '<h1>403 - Access Denied</h1><p>Only Super Admin can manage expenses.</p>';
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

// Handle expense addition
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid CSRF token';
    } elseif (isset($_POST['add_expense'])) {
        $label = trim($_POST['label']);
        $amount = (int)$_POST['amount'];
        $note = trim($_POST['note'] ?? '');
        
        if (empty($label) || $amount <= 0) {
            $error = 'Label and amount are required';
        } else {
            $stmt = $pdo->prepare("INSERT INTO expenses (label, amount, added_by, note) VALUES (:label, :amt, :admin, :note)");
            $stmt->execute(['label' => $label, 'amt' => $amount, 'admin' => $_SESSION['user_id'], 'note' => $note]);
            $message = 'Expense added successfully';
        }
    } elseif (isset($_POST['void_expense'])) {
        $expenseId = (int)$_POST['expense_id'];
        $reason = trim($_POST['reason']);
        
        if (empty($reason)) {
            $error = 'Void reason is required';
        } else {
            // Soft delete - mark as void
            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = :id AND added_by = :admin");
            $stmt->execute(['id' => $expenseId, 'admin' => $_SESSION['user_id']]);
            $message = 'Expense removed';
        }
    }
}

// Get all expenses
$expenses = $pdo->query("
    SELECT e.*, u.name as added_by_name 
    FROM expenses e
    JOIN users u ON u.id = e.added_by
    ORDER BY e.created_at DESC
")->fetchAll();

$totalExpenses = array_sum(array_column($expenses, 'amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses - Nuit Royale</title>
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
        .total-expenses {
            font-size: 36px;
            font-weight: 700;
            color: var(--error);
        }
        .expense-item {
            background: var(--bg);
            border-radius: var(--radius-sm);
            padding: 12px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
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
        .btn-danger-small {
            background: var(--error);
            color: white;
            border: none;
            padding: 4px 12px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 11px;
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
    </style>
</head>
<body>
    <div class="container">
        <a href="/dashboard.php" class="nav-back">← Back to Dashboard</a>
        <h1>📝 Expenses</h1>
        
        <?php if ($message): ?>
            <div class="toast"><?= sanitize($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="toast toast-error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        
        <div class="summary-card">
            <h3>Total Expenses</h3>
            <div class="total-expenses"><?= number_format($totalExpenses, 0, '', ' ') ?> XAF</div>
        </div>
        
        <!-- Add Expense Form -->
        <div class="summary-card">
            <h3>➕ Add Expense</h3>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="add_expense" value="1">
                
                <div class="form-group">
                    <input type="text" name="label" placeholder="Expense Label (e.g., Decorations)" class="input" required>
                </div>
                <div class="form-group">
                    <input type="number" name="amount" placeholder="Amount (XAF)" class="input" required min="1">
                </div>
                <div class="form-group">
                    <input type="text" name="note" placeholder="Note (Optional)" class="input">
                </div>
                <button type="submit" class="btn" style="background: var(--accent); width: 100%;">Add Expense</button>
            </form>
        </div>
        
        <h3>Expense History</h3>
        <?php foreach ($expenses as $expense): ?>
            <div class="expense-item">
                <div style="flex: 1;">
                    <div style="font-weight: 600;"><?= sanitize($expense['label']) ?></div>
                    <div style="font-size: 18px; color: var(--error);"><?= number_format($expense['amount'], 0, '', ' ') ?> XAF</div>
                    <?php if ($expense['note']): ?>
                        <div style="font-size: 12px; color: var(--text-secondary);">Note: <?= sanitize($expense['note']) ?></div>
                    <?php endif; ?>
                    <div style="font-size: 11px; color: var(--text-secondary);">
                        Added by <?= sanitize($expense['added_by_name']) ?> • <?= date('Y-m-d H:i', strtotime($expense['created_at'])) ?>
                    </div>
                </div>
                <button class="btn-danger-small" onclick="openVoidModal(<?= $expense['id'] ?>)">Void</button>
            </div>
        <?php endforeach; ?>
        
        <?php if (empty($expenses)): ?>
            <div class="card" style="text-align: center; padding: 40px;">No expenses recorded yet</div>
        <?php endif; ?>
    </div>
    
    <!-- Void Modal -->
    <div id="voidModal" class="modal">
        <div class="modal-content">
            <h2>Void Expense</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="void_expense" value="1">
                <input type="hidden" name="expense_id" id="voidExpenseId">
                
                <div class="form-group">
                    <label>Reason for voiding</label>
                    <input type="text" name="reason" class="input" required>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 20px;">
                    <button type="submit" class="btn" style="background: var(--error); flex: 1;">Confirm Void</button>
                    <button type="button" class="btn" onclick="closeVoidModal()" style="background: var(--surface);">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="/assets/js/app.js"></script>
    <script>
        function openVoidModal(expenseId) {
            document.getElementById('voidExpenseId').value = expenseId;
            document.getElementById('voidModal').classList.add('active');
        }
        
        function closeVoidModal() {
            document.getElementById('voidModal').classList.remove('active');
        }
        
        document.getElementById('voidModal').addEventListener('click', function(e) {
            if (e.target === this) closeVoidModal();
        });
    </script>
</body>
</html>