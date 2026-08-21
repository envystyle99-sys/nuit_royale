<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

// Only Super Admin can access dashboard
if (!isSuperAdmin()) {
    header('HTTP/1.0 403 Forbidden');
    echo '<h1>403 - Access Denied</h1><p>Only Super Admin can access the dashboard.</p>';
    exit;
}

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
    <title>Dashboard - Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .dashboard-grid {
            display: grid;
            gap: 20px;
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .stat-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 20px;
            border: 1px solid var(--border);
        }
        .stat-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }
        .stat-row:last-child {
            border-bottom: none;
        }
        .stat-label {
            color: var(--text-secondary);
        }
        .stat-value {
            font-weight: 600;
            color: var(--accent);
        }
        .stat-total {
            font-size: 18px;
            font-weight: 700;
            color: var(--success);
        }
        .admin-list {
            margin-top: 10px;
        }
        .admin-item {
            padding: 10px;
            background: var(--bg);
            border-radius: var(--radius-sm);
            margin-bottom: 8px;
        }
        .admin-name {
            font-weight: 600;
        }
        .admin-paid {
            color: var(--success);
            font-size: 14px;
        }
        .loading {
            text-align: center;
            padding: 40px;
            color: var(--text-secondary);
        }
        .recent-item {
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }
        .recent-item:last-child {
            border-bottom: none;
        }
        .recent-time {
            color: var(--text-secondary);
            font-size: 12px;
        }
        .nav-links {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .nav-link {
            background: var(--surface);
            padding: 10px 16px;
            border-radius: var(--radius-sm);
            text-decoration: none;
            color: var(--text-primary);
            font-size: 14px;
            transition: all 0.15s ease;
        }
        .nav-link:active {
            transform: scale(0.96);
        }
    </style>
</head>
<body>
    <div class="nav-links">
        <a href="/admin/users.php" class="nav-link">👥 Users</a>
        <a href="/admin/stands.php" class="nav-link">🏪 Stands</a>
        <a href="/admin/ticket-payments.php" class="nav-link">🎫 Ticket Payments</a>
        <a href="/admin/contributions.php" class="nav-link">💰 Contributions</a>
        <a href="/admin/expenses.php" class="nav-link">📝 Expenses</a>
        <a href="/admin/profit.php" class="nav-link">📊 Profit Split</a>
        <a href="/leaderboard.php" class="nav-link">🏆 Leaderboard</a>
        <a href="/logout.php" class="nav-link">🚪 Logout</a>
    </div>
    
    <div class="dashboard-grid">
        <div class="stat-card">
            <h2>Financial Summary</h2>
            <div id="financeSummary" class="loading">Loading...</div>
        </div>
        
        <div class="stat-card">
            <h2>Recent Activity</h2>
            <div id="recentActivity" class="loading">Loading...</div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script>
        async function loadDashboard() {
            try {
                const data = await fetchJSON('/api/finance.php', 'GET');
                
                const summaryHtml = `
                    <div class="stat-row">
                        <span class="stat-label">Ticket Revenue</span>
                        <span class="stat-value">${formatXAF(data.ticket_revenue)}</span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Stand Revenue</span>
                        <span class="stat-value">${formatXAF(data.stand_revenue)}</span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Total Revenue</span>
                        <span class="stat-value stat-total">${formatXAF(data.total_revenue)}</span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Contributions</span>
                        <span class="stat-value">${formatXAF(data.total_contributions)}</span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Total Cash In</span>
                        <span class="stat-value">${formatXAF(data.total_cash_in)}</span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Expenses</span>
                        <span class="stat-value">${formatXAF(data.total_expenses)}</span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Net Available</span>
                        <span class="stat-value stat-total">${formatXAF(data.net_available)}</span>
                    </div>
                `;
                
                document.getElementById('financeSummary').innerHTML = summaryHtml;
                
                // Load recent activity (last 10 sales + ticket sales)
                const recentHtml = await loadRecentActivity();
                document.getElementById('recentActivity').innerHTML = recentHtml;
                
            } catch (error) {
                document.getElementById('financeSummary').innerHTML = '<div class="toast">Error loading data</div>';
            }
        }
        
        async function loadRecentActivity() {
            try {
                // Fetch recent sales
                const salesRes = await fetch('/api/recent.php');
                const sales = await salesRes.json();
                
                if (!sales.length) {
                    return '<div class="recent-item">No recent activity</div>';
                }
                
                return sales.map(s => `
                    <div class="recent-item">
                        <div>${s.description}</div>
                        <div class="recent-time">${s.time_ago} • ${formatXAF(s.amount)}</div>
                    </div>
                `).join('');
            } catch (error) {
                return '<div class="recent-item">Unable to load recent activity</div>';
            }
        }
        
        function formatXAF(amount) {
            return Number(amount).toLocaleString('fr-FR') + ' XAF';
        }
        
        loadDashboard();
    </script>
</body>
</html>