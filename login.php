<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'super_admin') {
        header('Location: /dashboard.php');
    } else {
        header('Location: /leaderboard.php');
    }
    exit;
}

$error = '';
$expired = isset($_GET['expired']) && $_GET['expired'] === '1';

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password';
    } else {
        // Generate CSRF token
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $error = 'Invalid request';
        } else {
            $stmt = $pdo->prepare("SELECT id, name, username, password_hash, role, is_locked, failed_attempts, locked_until FROM users WHERE username = :username LIMIT 1");
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $error = 'Invalid credentials';
                // Increment generic counter (optional logging)
            } elseif ($user['is_locked'] == 1 && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
                $error = 'Account locked. Try again at ' . date('H:i:s', strtotime($user['locked_until']));
            } elseif (!password_verify($password, $user['password_hash'])) {
                // Increment failed attempts
                $update = $pdo->prepare("UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = :id");
                $update->execute(['id' => $user['id']]);
                
                // Check if we need to lock
                $check = $pdo->prepare("SELECT failed_attempts FROM users WHERE id = :id");
                $check->execute(['id' => $user['id']]);
                $attempts = $check->fetchColumn();
                
                if ($attempts >= 5) {
                    $lock = $pdo->prepare("UPDATE users SET is_locked = 1, locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = :id");
                    $lock->execute(['id' => $user['id']]);
                    $error = 'Too many failed attempts. Account locked for 15 minutes.';
                } else {
                    $error = 'Invalid credentials';
                }
            } else {
                // Successful login
                $update = $pdo->prepare("UPDATE users SET failed_attempts = 0, is_locked = 0, locked_until = NULL, last_login = NOW() WHERE id = :id");
                $update->execute(['id' => $user['id']]);
                
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['last_activity'] = time();
                
                if ($user['role'] === 'super_admin') {
                    header('Location: /dashboard.php');
                } else {
                    header('Location: /leaderboard.php');
                }
                exit;
            }
        }
    }
}

// Generate CSRF token for form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
        }
        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .login-header h1 {
            font-family: var(--font-display);
            font-size: 32px;
            color: var(--accent);
            margin-bottom: 8px;
        }
        .login-header p {
            color: var(--text-secondary);
            font-size: 14px;
        }
        .toast {
            background: rgba(239, 68, 68, 0.95);
            color: white;
            padding: 12px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            text-align: center;
            animation: fadeInUp 0.3s ease-out;
        }
        .toast-expired {
            background: var(--warning);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-secondary);
            font-size: 14px;
        }
        .input {
            width: 100%;
            background: var(--bg);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 12px 16px;
            color: var(--text-primary);
            font-family: var(--font-body);
            font-size: 15px;
        }
        .input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(124,58,237,0.2);
        }
        .btn-login {
            width: 100%;
            min-height: 48px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-family: var(--font-body);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-login:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card login-card">
            <div class="login-header">
                <h1>NUIT ROYALE</h1>
                <p>Party Management System</p>
            </div>
            
            <?php if ($expired): ?>
                <div class="toast toast-expired">Session expired - please log in again</div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="toast"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="input" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="input" required>
                </div>
                <button type="submit" class="btn-login">Login</button>
            </form>
        </div>
    </div>
    
    <script>
        // Enter key submit is handled by browser default
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const form = document.querySelector('form');
                if (form && document.activeElement.tagName === 'INPUT') {
                    form.submit();
                }
            }
        });
    </script>
</body>
</html>