<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$isSuper = isSuperAdmin();

// Query leaderboard data
$stmt = $pdo->prepare("
    SELECT 
        u.id, 
        u.name,
        COUNT(t.id) AS tickets_sold,
        COALESCE(SUM(t.price), 0) AS expected_xaf,
        COALESCE(SUM(tp.amount), 0) AS handed_over
    FROM users u
    LEFT JOIN tickets t ON t.generated_by = u.id
    LEFT JOIN ticket_payments tp ON tp.user_id = u.id
    WHERE u.role IN ('admin', 'super_admin')
    GROUP BY u.id, u.name
    ORDER BY tickets_sold DESC
");
$stmt->execute();
$sellers = $stmt->fetchAll();

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .leaderboard-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 24px;
        }
        .header h1 {
            font-family: var(--font-display);
            color: var(--accent);
            font-size: 28px;
        }
        .seller-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid var(--border);
            transition: all 0.15s ease;
        }
        .seller-card:active {
            transform: scale(0.99);
        }
        .seller-rank {
            display: inline-block;
            width: 30px;
            height: 30px;
            background: var(--accent);
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            font-weight: bold;
            font-size: 14px;
            margin-right: 12px;
        }
        .seller-name {
            font-weight: 600;
            font-size: 16px;
        }
        .seller-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
        }
        .stat {
            text-align: center;
        }
        .stat-label {
            font-size: 11px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-value {
            font-size: 18px;
            font-weight: 700;
            margin-top: 4px;
        }
        .balance-positive {
            color: var(--error);
        }
        .balance-negative {
            color: var(--success);
        }
        .badge-1 {
            background: gold;
            color: #000;
        }
        .badge-2 {
            background: silver;
            color: #000;
        }
        .badge-3 {
            background: #cd7f32;
            color: #000;
        }
        .nav-back {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--accent);
            text-decoration: none;
        }
        .update-payment-btn {
            background: var(--accent);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            font-size: 12px;
            cursor: pointer;
            margin-top: 8px;
        }
    </style>
</head>
<body>
    <div class="leaderboard-container">
        <a href="<?= $isSuper ? '/dashboard.php' : '/logout.php' ?>" class="nav-back">← Back</a>
        
        <div class="header">
            <h1>🏆 LEADERBOARD</h1>
            <p>Ticket Sales Performance</p>
        </div>
        
        <div id="leaderboard">
            <?php $rank = 1; foreach ($sellers as $seller): 
                $balance = $seller['expected_xaf'] - $seller['handed_over'];
                $balanceClass = $balance > 0 ? 'balance-positive' : ($balance < 0 ? 'balance-negative' : '');
            ?>
                <div class="seller-card" data-id="<?= $seller['id'] ?>">
                    <div>
                        <span class="seller-rank <?= $rank <= 3 ? 'badge-' . $rank : '' ?>"><?= $rank ?></span>
                        <span class="seller-name"><?= sanitize($seller['name']) ?></span>
                    </div>
                    <div class="seller-stats">
                        <div class="stat">
                            <div class="stat-label">Tickets</div>
                            <div class="stat-value odometer-number" data-target="<?= $seller['tickets_sold'] ?>">0</div>
                        </div>
                        <div class="stat">
                            <div class="stat-label">Expected</div>
                            <div class="stat-value odometer-number" data-target="<?= $seller['expected_xaf'] ?>">0 XAF</div>
                        </div>
                        <div class="stat">
                            <div class="stat-label">Handed Over</div>
                            <div class="stat-value odometer-number" data-target="<?= $seller['handed_over'] ?>">0 XAF</div>
                        </div>
                    </div>
                    <div class="stat" style="margin-top: 8px;">
                        <div class="stat-label">Balance</div>
                        <div class="stat-value <?= $balanceClass ?>"><?= formatXAF($balance) ?></div>
                    </div>
                    <?php if ($isSuper): ?>
                        <button class="update-payment-btn" onclick="location.href='/admin/ticket-payments.php?user_id=<?= $seller['id'] ?>'">Update Payment</button>
                    <?php endif; ?>
                </div>
            <?php $rank++; endforeach; ?>
            
            <?php if (empty($sellers)): ?>
                <div class="card" style="text-align: center; padding: 40px;">No sellers found</div>
            <?php endif; ?>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script>
        // Odometer animation
        function animateOdometer() {
            const elements = document.querySelectorAll('.odometer-number');
            
            elements.forEach(el => {
                const target = parseInt(el.getAttribute('data-target'));
                if (isNaN(target)) return;
                
                let current = 0;
                const duration = 800;
                const startTime = performance.now();
                
                function update(currentTime) {
                    const elapsed = currentTime - startTime;
                    let progress = Math.min(1, elapsed / duration);
                    // Ease out cubic
                    const easeOut = 1 - Math.pow(1 - progress, 3);
                    current = Math.floor(target * easeOut);
                    
                    if (el.innerHTML.includes('XAF')) {
                        el.innerHTML = current.toLocaleString('fr-FR') + ' XAF';
                    } else {
                        el.innerHTML = current;
                    }
                    
                    if (progress < 1) {
                        requestAnimationFrame(update);
                    } else {
                        if (el.innerHTML.includes('XAF')) {
                            el.innerHTML = target.toLocaleString('fr-FR') + ' XAF';
                        } else {
                            el.innerHTML = target;
                        }
                    }
                }
                
                requestAnimationFrame(update);
            });
        }
        
        // Start animations when page loads
        document.addEventListener('DOMContentLoaded', animateOdometer);
    </script>
</body>
</html>