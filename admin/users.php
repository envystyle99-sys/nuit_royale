<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

// Only Super Admin can manage users
if (!isSuperAdmin()) {
    header('HTTP/1.0 403 Forbidden');
    echo '<h1>403 - Access Denied</h1><p>Only Super Admin can manage users.</p>';
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid CSRF token';
    } elseif ($_POST['action'] === 'create') {
        $name = trim($_POST['name']);
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        if (empty($name) || empty($username) || empty($password)) {
            $error = 'All fields are required';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters';
        } else {
            // Check if username exists
            $check = $pdo->prepare("SELECT id FROM users WHERE username = :username LIMIT 1");
            $check->execute(['username' => $username]);
            if ($check->fetch()) {
                $error = 'Username already exists';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (name, username, password_hash, role) VALUES (:name, :username, :hash, 'admin')");
                $stmt->execute(['name' => $name, 'username' => $username, 'hash' => $hash]);
                $message = 'User created successfully';
            }
        }
    } elseif ($_POST['action'] === 'toggle_permission') {
        $userId = (int)$_POST['user_id'];
        $permission = $_POST['permission'];
        
        // Check if trying to modify super admin
        $check = $pdo->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
        $check->execute(['id' => $userId]);
        $user = $check->fetch();
        
        if ($user && $user['role'] !== 'super_admin') {
            // Check if permission exists
            $checkPerm = $pdo->prepare("SELECT id FROM permissions WHERE user_id = :uid AND permission = :perm LIMIT 1");
            $checkPerm->execute(['uid' => $userId, 'perm' => $permission]);
            
            if ($checkPerm->fetch()) {
                // Remove permission
                $delete = $pdo->prepare("DELETE FROM permissions WHERE user_id = :uid AND permission = :perm");
                $delete->execute(['uid' => $userId, 'perm' => $permission]);
                $message = 'Permission removed';
            } else {
                // Add permission
                $insert = $pdo->prepare("INSERT INTO permissions (user_id, permission, granted_by) VALUES (:uid, :perm, :admin)");
                $insert->execute(['uid' => $userId, 'perm' => $permission, 'admin' => $_SESSION['user_id']]);
                $message = 'Permission granted';
            }
        }
    } elseif ($_POST['action'] === 'toggle_lock') {
        $userId = (int)$_POST['user_id'];
        
        // Check if trying to lock super admin
        $check = $pdo->prepare("SELECT role, is_locked FROM users WHERE id = :id LIMIT 1");
        $check->execute(['id' => $userId]);
        $user = $check->fetch();
        
        if ($user && $user['role'] !== 'super_admin') {
            $newLock = $user['is_locked'] ? 0 : 1;
            $update = $pdo->prepare("UPDATE users SET is_locked = :lock WHERE id = :id");
            $update->execute(['lock' => $newLock, 'id' => $userId]);
            $message = $newLock ? 'User locked' : 'User unlocked';
        } else {
            $error = 'Cannot lock Super Admin';
        }
    }
}

// Get all admins (excluding super admin for the main list)
$stmt = $pdo->prepare("
    SELECT id, name, username, role, is_locked, last_login, created_at 
    FROM users 
    WHERE role = 'admin'
    ORDER BY name
");
$stmt->execute();
$admins = $stmt->fetchAll();

// Get all permissions for each admin
$permissions = [];
$stmt = $pdo->prepare("SELECT user_id, permission FROM permissions");
$stmt->execute();
while ($row = $stmt->fetch()) {
    $permissions[$row['user_id']][] = $row['permission'];
}

// Get all stands for permission list
$stands = $pdo->query("SELECT id, name FROM stands WHERE is_active = 1 ORDER BY name")->fetchAll();

// Permission options
$permOptions = [
    'TICKET_SELL' => 'Sell Tickets',
    'DOOR_SCAN' => 'Door Scan'
];

// Add stand permissions
foreach ($stands as $stand) {
    $permOptions['STAND_ACCESS:' . $stand['id']] = 'Stand: ' . $stand['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }
        .btn-add {
            background: var(--accent);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: var(--radius);
            cursor: pointer;
        }
        .user-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 16px;
            border: 1px solid var(--border);
        }
        .user-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .user-name {
            font-size: 18px;
            font-weight: 600;
        }
        .user-username {
            color: var(--text-secondary);
            font-size: 14px;
        }
        .user-meta {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        .badge-locked {
            background: var(--error);
            color: white;
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
        }
        .permissions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }
        .permission-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }
        .permission-item input {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .action-buttons {
            display: flex;
            gap: 8px;
            margin-top: 16px;
        }
        .btn-lock, .btn-unlock {
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            border: none;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-lock {
            background: var(--warning);
            color: #000;
        }
        .btn-unlock {
            background: var(--success);
            color: white;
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
        .toast {
            background: var(--success);
            color: white;
            padding: 12px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            text-align: center;
        }
        .toast-error {
            background: var(--error);
        }
        .nav-back {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--accent);
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="/dashboard.php" class="nav-back">← Back to Dashboard</a>
        
        <div class="header">
            <h1>👥 User Management</h1>
            <button class="btn-add" onclick="openModal()">+ Add Admin</button>
        </div>
        
        <?php if ($message): ?>
            <div class="toast"><?= sanitize($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="toast toast-error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        
        <?php foreach ($admins as $admin): ?>
            <div class="user-card">
                <div class="user-header">
                    <div>
                        <div class="user-name"><?= sanitize($admin['name']) ?></div>
                        <div class="user-username">@<?= sanitize($admin['username']) ?></div>
                        <div class="user-username" style="font-size: 11px;">
                            Last login: <?= $admin['last_login'] ? date('Y-m-d H:i', strtotime($admin['last_login'])) : 'Never' ?>
                        </div>
                    </div>
                    <div class="user-meta">
                        <?php if ($admin['is_locked']): ?>
                            <span class="badge-locked">🔒 Locked</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="permissions-grid">
                    <?php foreach ($permOptions as $permKey => $permLabel): ?>
                        <label class="permission-item">
                            <input type="checkbox" 
                                   data-user-id="<?= $admin['id'] ?>"
                                   data-permission="<?= $permKey ?>"
                                   class="perm-checkbox"
                                   <?= isset($permissions[$admin['id']]) && in_array($permKey, $permissions[$admin['id']]) ? 'checked' : '' ?>>
                            <span><?= sanitize($permLabel) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                
                <div class="action-buttons">
                    <?php if ($admin['is_locked']): ?>
                        <button class="btn-unlock" onclick="toggleLock(<?= $admin['id'] ?>, 0)">Unlock User</button>
                    <?php else: ?>
                        <button class="btn-lock" onclick="toggleLock(<?= $admin['id'] ?>, 1)">Lock User</button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if (empty($admins)): ?>
            <div class="card" style="text-align: center; padding: 40px;">No admin users found</div>
        <?php endif; ?>
    </div>
    
    <!-- Add User Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h2>Add New Admin</h2>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="action" value="create">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" class="input" required>
                </div>
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="input" required>
                </div>
                
                <div class="form-group">
                    <label>Password (min 6 characters)</label>
                    <input type="password" name="password" class="input" required minlength="6">
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 20px;">
                    <button type="submit" class="btn" style="background: var(--accent); flex: 1;">Create</button>
                    <button type="button" class="btn" onclick="closeModal()" style="background: var(--error);">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="/assets/js/app.js"></script>
    <script>
        async function toggleLock(userId, lock) {
            const formData = new FormData();
            formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
            formData.append('action', 'toggle_lock');
            formData.append('user_id', userId);
            
            const res = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });
            
            if (res.ok) {
                window.location.reload();
            } else {
                alert('Failed to toggle lock');
            }
        }
        
        document.querySelectorAll('.perm-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', async function() {
                const formData = new FormData();
                formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
                formData.append('action', 'toggle_permission');
                formData.append('user_id', this.dataset.userId);
                formData.append('permission', this.dataset.permission);
                
                const res = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });
                
                if (!res.ok) {
                    this.checked = !this.checked;
                    alert('Failed to update permission');
                }
            });
        });
        
        function openModal() {
            document.getElementById('addModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('addModal').classList.remove('active');
        }
        
        // Close modal on outside click
        document.getElementById('addModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>