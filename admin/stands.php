<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

// Only Super Admin can manage stands
if (!isSuperAdmin()) {
    header('HTTP/1.0 403 Forbidden');
    echo '<h1>403 - Access Denied</h1><p>Only Super Admin can manage stands.</p>';
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

// Handle stand creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid CSRF token';
    } elseif (isset($_POST['create_stand'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($name)) {
            $error = 'Stand name is required';
        } else {
            $stmt = $pdo->prepare("INSERT INTO stands (name, description, is_active) VALUES (:name, :desc, :active)");
            $stmt->execute(['name' => $name, 'desc' => $description, 'active' => $is_active]);
            $message = 'Stand created successfully';
        }
    } elseif (isset($_POST['add_product'])) {
        $stand_id = (int)$_POST['stand_id'];
        $name = trim($_POST['product_name']);
        $price = (int)$_POST['price'];
        $quantity = (int)$_POST['quantity'];
        
        if (empty($name) || $price <= 0) {
            $error = 'Product name and price are required';
        } else {
            $photo_path = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../assets/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['photo']['tmp_name']);
                finfo_close($finfo);
                
                $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (in_array($mime, $allowed)) {
                    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $filename = generateUUID() . '.' . $ext;
                    $dest = $uploadDir . $filename;
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                        $photo_path = '/assets/uploads/' . $filename;
                    }
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO products (stand_id, name, price, quantity, photo_path) VALUES (:sid, :name, :price, :qty, :photo)");
            $stmt->execute([
                'sid' => $stand_id,
                'name' => $name,
                'price' => $price,
                'qty' => $quantity,
                'photo' => $photo_path
            ]);
            $message = 'Product added successfully';
        }
    } elseif (isset($_POST['update_stock'])) {
        $product_id = (int)$_POST['product_id'];
        $new_quantity = (int)$_POST['quantity'];
        
        $stmt = $pdo->prepare("UPDATE products SET quantity = :qty WHERE id = :id");
        $stmt->execute(['qty' => $new_quantity, 'id' => $product_id]);
        $message = 'Stock updated';
    }
}

// Get all stands with products
$stands = $pdo->query("SELECT * FROM stands ORDER BY name")->fetchAll();
$products = [];
foreach ($stands as $stand) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE stand_id = :sid ORDER BY name");
    $stmt->execute(['sid' => $stand['id']]);
    $products[$stand['id']] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stands Management - Nuit Royale</title>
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
        .stand-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 24px;
            border: 1px solid var(--border);
        }
        .stand-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .stand-name {
            font-size: 20px;
            font-weight: 600;
            color: var(--accent);
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }
        .product-item {
            background: var(--bg);
            border-radius: var(--radius-sm);
            padding: 12px;
            border: 1px solid var(--border);
        }
        .product-photo {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            margin-bottom: 8px;
        }
        .stock-form {
            display: flex;
            gap: 8px;
            margin-top: 8px;
        }
        .stock-input {
            flex: 1;
            padding: 6px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            background: var(--surface);
            color: white;
        }
        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }
        .add-product-form {
            margin-top: 16px;
            padding: 16px;
            background: var(--bg);
            border-radius: var(--radius-sm);
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-bottom: 12px;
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
    </style>
</head>
<body>
    <div class="container">
        <a href="/dashboard.php" class="nav-back">← Back to Dashboard</a>
        <h1>🏪 Stands & Products</h1>
        
        <?php if ($message): ?>
            <div class="toast"><?= sanitize($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="toast toast-error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        
        <!-- Create Stand Form -->
        <div class="stand-card">
            <h3>➕ Create New Stand</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="create_stand" value="1">
                <div class="form-row">
                    <input type="text" name="name" placeholder="Stand Name" class="input" required>
                    <input type="text" name="description" placeholder="Description" class="input">
                    <label style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" name="is_active" checked> Active
                    </label>
                    <button type="submit" class="btn" style="background: var(--accent);">Create Stand</button>
                </div>
            </form>
        </div>
        
        <!-- Stands List -->
        <?php foreach ($stands as $stand): ?>
            <div class="stand-card">
                <div class="stand-header">
                    <div>
                        <div class="stand-name"><?= sanitize($stand['name']) ?></div>
                        <div style="font-size: 13px; color: var(--text-secondary);"><?= sanitize($stand['description']) ?></div>
                        <div style="font-size: 12px; margin-top: 5px;">
                            Status: <?= $stand['is_active'] ? '✅ Active' : '❌ Inactive' ?>
                        </div>
                    </div>
                </div>
                
                <h4>Products</h4>
                <div class="products-grid">
                    <?php foreach ($products[$stand['id']] as $product): ?>
                        <div class="product-item">
                            <?php if ($product['photo_path']): ?>
                                <img src="<?= $product['photo_path'] ?>" class="product-photo" alt="<?= sanitize($product['name']) ?>">
                            <?php endif; ?>
                            <div style="font-weight: 600;"><?= sanitize($product['name']) ?></div>
                            <div style="color: var(--accent);"><?= number_format($product['price'], 0, '', ' ') ?> XAF</div>
                            <div style="font-size: 12px;">Stock: <?= $product['quantity'] ?></div>
                            <form method="POST" class="stock-form">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="update_stock" value="1">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="number" name="quantity" value="<?= $product['quantity'] ?>" class="stock-input" min="0">
                                <button type="submit" class="btn-small" style="background: var(--accent);">Update</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Add Product Form -->
                <div class="add-product-form">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="add_product" value="1">
                        <input type="hidden" name="stand_id" value="<?= $stand['id'] ?>">
                        <div class="form-row">
                            <input type="text" name="product_name" placeholder="Product Name" class="input" required>
                            <input type="number" name="price" placeholder="Price (XAF)" class="input" required>
                            <input type="number" name="quantity" placeholder="Initial Stock" class="input" value="0">
                            <input type="file" name="photo" accept="image/*" class="input">
                            <button type="submit" class="btn-small" style="background: var(--success);">+ Add Product</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <script src="/assets/js/app.js"></script>
</body>
</html>