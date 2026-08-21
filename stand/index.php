<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$standId = (int)($_GET['id'] ?? 0);

if ($standId <= 0) {
    die('Invalid stand ID');
}

// Check permission for this specific stand
requirePermission('STAND_ACCESS:' . $standId);

// Get stand info
$stmt = $pdo->prepare("SELECT id, name, description, is_active FROM stands WHERE id = :id AND is_active = 1 LIMIT 1");
$stmt->execute(['id' => $standId]);
$stand = $stmt->fetch();

if (!$stand) {
    die('Stand not found or inactive');
}

// Get products for this stand
$stmt = $pdo->prepare("SELECT id, name, price, quantity, photo_path FROM products WHERE stand_id = :sid ORDER BY name ASC");
$stmt->execute(['sid' => $standId]);
$products = $stmt->fetchAll();

// Get user's multiple stand permissions for switcher
$userPerms = getUserPermissions($_SESSION['user_id']);
$standPerms = [];
foreach ($userPerms as $perm) {
    if (strpos($perm, 'STAND_ACCESS:') === 0) {
        $standPerms[] = (int)str_replace('STAND_ACCESS:', '', $perm);
    }
}

// Get all stands for switcher
$otherStands = [];
if (count($standPerms) > 1) {
    $placeholders = implode(',', array_fill(0, count($standPerms), '?'));
    $stmt = $pdo->prepare("SELECT id, name FROM stands WHERE id IN ($placeholders) AND is_active = 1");
    $stmt->execute($standPerms);
    $otherStands = $stmt->fetchAll();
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title><?= sanitize($stand['name']) ?> - Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 16px;
            min-height: 100vh;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            font-family: var(--font-display);
            color: var(--accent);
            font-size: 24px;
        }
        .stand-description {
            color: var(--text-secondary);
            font-size: 14px;
            margin-top: 4px;
        }
        .stand-switcher {
            display: flex;
            overflow-x: auto;
            gap: 8px;
            margin-bottom: 20px;
            padding-bottom: 8px;
            -webkit-overflow-scrolling: touch;
        }
        .stand-tab {
            background: var(--surface);
            padding: 10px 16px;
            border-radius: var(--radius);
            text-decoration: none;
            color: var(--text-primary);
            font-size: 14px;
            white-space: nowrap;
            border: 1px solid var(--border);
        }
        .stand-tab.active {
            background: var(--accent);
            border-color: var(--accent);
            color: white;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        .product-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 12px;
            cursor: pointer;
            transition: all 0.15s ease;
            border: 1px solid var(--border);
            position: relative;
        }
        .product-card:active {
            transform: scale(0.97);
        }
        .product-card.low-stock {
            border: 2px solid transparent;
            animation: pulseAmber 1.5s infinite;
        }
        .product-photo {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            margin-bottom: 8px;
            background: var(--bg);
        }
        .product-name {
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 4px;
        }
        .product-price {
            color: var(--accent);
            font-weight: 600;
            font-size: 14px;
        }
        .product-stock {
            font-size: 11px;
            color: var(--text-secondary);
            margin-top: 6px;
        }
        .product-stock.low {
            color: var(--warning);
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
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
            max-width: 320px;
            width: 90%;
            text-align: center;
        }
        .quantity-stepper {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin: 20px 0;
        }
        .stepper-btn {
            width: 48px;
            height: 48px;
            background: var(--accent);
            border: none;
            border-radius: var(--radius);
            color: white;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
        }
        .quantity-value {
            font-size: 28px;
            font-weight: 700;
            min-width: 60px;
            text-align: center;
        }
        .modal-total {
            margin: 16px 0;
            font-size: 20px;
            font-weight: 700;
            color: var(--accent);
        }
        .btn-confirm {
            width: 100%;
            min-height: 48px;
            background: var(--success);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
        }
        .btn-cancel {
            width: 100%;
            min-height: 48px;
            background: var(--error);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
        }
        .nav-back {
            display: inline-block;
            margin-bottom: 16px;
            color: var(--accent);
            text-decoration: none;
        }
        .toast {
            position: fixed;
            bottom: 20px;
            left: 20px;
            right: 20px;
            background: var(--success);
            color: white;
            padding: 12px 20px;
            border-radius: var(--radius);
            text-align: center;
            z-index: 1001;
            animation: fadeInUp 0.3s ease-out;
        }
        .toast-error {
            background: var(--error);
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="/leaderboard.php" class="nav-back">← Back</a>
        
        <?php if (count($otherStands) > 1): ?>
            <div class="stand-switcher">
                <?php foreach ($otherStands as $s): ?>
                    <a href="/stand/?id=<?= $s['id'] ?>" class="stand-tab <?= $s['id'] == $standId ? 'active' : '' ?>">
                        <?= sanitize($s['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="header">
            <h1>🏪 <?= sanitize($stand['name']) ?></h1>
            <?php if ($stand['description']): ?>
                <div class="stand-description"><?= sanitize($stand['description']) ?></div>
            <?php endif; ?>
        </div>
        
        <div class="products-grid" id="productsGrid">
            <?php foreach ($products as $product): ?>
                <div class="product-card <?= $product['quantity'] < 5 ? 'low-stock' : '' ?>" 
                     data-id="<?= $product['id'] ?>"
                     data-name="<?= sanitize($product['name']) ?>"
                     data-price="<?= $product['price'] ?>"
                     data-stock="<?= $product['quantity'] ?>">
                    <?php if ($product['photo_path']): ?>
                        <img src="<?= $product['photo_path'] ?>" class="product-photo" alt="<?= sanitize($product['name']) ?>">
                    <?php else: ?>
                        <div class="product-photo" style="background: var(--bg); display: flex; align-items: center; justify-content: center; font-size: 40px;">🍽️</div>
                    <?php endif; ?>
                    <div class="product-name"><?= sanitize($product['name']) ?></div>
                    <div class="product-price"><?= number_format($product['price'], 0, '', ' ') ?> XAF</div>
                    <div class="product-stock <?= $product['quantity'] < 5 ? 'low' : '' ?>">
                        📦 <?= $product['quantity'] ?> left
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($products)): ?>
            <div class="card" style="text-align: center; padding: 40px;">No products available for this stand</div>
        <?php endif; ?>
    </div>
    
    <!-- Quantity Modal -->
    <div id="quantityModal" class="modal">
        <div class="modal-content">
            <h3 id="modalProductName"></h3>
            <div class="quantity-stepper">
                <button class="stepper-btn" id="decrementBtn">−</button>
                <span class="quantity-value" id="quantityValue">1</span>
                <button class="stepper-btn" id="incrementBtn">+</button>
            </div>
            <div class="modal-total" id="modalTotal">0 XAF</div>
            <button class="btn-confirm" id="confirmBtn">Confirm Sale</button>
            <button class="btn-cancel" id="cancelBtn">Cancel</button>
        </div>
    </div>
    
    <div id="toast" class="toast" style="display: none;"></div>
    
    <script src="/assets/js/app.js"></script>
    <script>
        let currentProduct = null;
        let currentQuantity = 1;
        let maxStock = 0;
        let unitPrice = 0;
        
        const modal = document.getElementById('quantityModal');
        const modalProductName = document.getElementById('modalProductName');
        const quantityValue = document.getElementById('quantityValue');
        const decrementBtn = document.getElementById('decrementBtn');
        const incrementBtn = document.getElementById('incrementBtn');
        const modalTotal = document.getElementById('modalTotal');
        const confirmBtn = document.getElementById('confirmBtn');
        const cancelBtn = document.getElementById('cancelBtn');
        const toast = document.getElementById('toast');
        
        function showToast(message, isError = false) {
            toast.textContent = message;
            toast.className = 'toast' + (isError ? ' toast-error' : '');
            toast.style.display = 'block';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }
        
        function updateModalTotal() {
            const total = currentQuantity * unitPrice;
            modalTotal.textContent = total.toLocaleString('fr-FR') + ' XAF';
        }
        
        function openModal(product) {
            currentProduct = product;
            maxStock = product.stock;
            unitPrice = product.price;
            currentQuantity = 1;
            quantityValue.textContent = '1';
            modalProductName.textContent = product.name;
            updateModalTotal();
            
            // Update stepper buttons state
            decrementBtn.disabled = currentQuantity <= 1;
            incrementBtn.disabled = currentQuantity >= maxStock;
            
            modal.classList.add('active');
        }
        
        function closeModal() {
            modal.classList.remove('active');
            currentProduct = null;
        }
        
        decrementBtn.addEventListener('click', () => {
            if (currentQuantity > 1) {
                currentQuantity--;
                quantityValue.textContent = currentQuantity;
                updateModalTotal();
                decrementBtn.disabled = currentQuantity <= 1;
                incrementBtn.disabled = false;
            }
        });
        
        incrementBtn.addEventListener('click', () => {
            if (currentQuantity < maxStock) {
                currentQuantity++;
                quantityValue.textContent = currentQuantity;
                updateModalTotal();
                incrementBtn.disabled = currentQuantity >= maxStock;
                decrementBtn.disabled = false;
            }
        });
        
        async function confirmSale() {
            if (!currentProduct) return;
            
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Processing...';
            
            try {
                const response = await fetchJSON('/api/sale.php', 'POST', {
                    product_id: currentProduct.id,
                    quantity: currentQuantity
                });
                
                if (response.success) {
                    showToast(response.message);
                    playSaleSound();
                    
                    // Update stock display
                    const productCard = document.querySelector(`.product-card[data-id="${currentProduct.id}"]`);
                    if (productCard) {
                        const newStock = response.new_stock;
                        const stockSpan = productCard.querySelector('.product-stock');
                        if (stockSpan) {
                            stockSpan.textContent = `📦 ${newStock} left`;
                            if (newStock < 5) {
                                productCard.classList.add('low-stock');
                                stockSpan.classList.add('low');
                            } else {
                                productCard.classList.remove('low-stock');
                                stockSpan.classList.remove('low');
                            }
                        }
                        productCard.setAttribute('data-stock', newStock);
                    }
                    
                    closeModal();
                } else {
                    showToast(response.error || 'Sale failed', true);
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('Network error. Please try again.', true);
            } finally {
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Confirm Sale';
            }
        }
        
        function playSaleSound() {
            if (typeof playTone === 'function') {
                playTone(660, 100, 'sine', 0.2);
            }
        }
        
        // Attach click handlers to product cards
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('click', () => {
                const stock = parseInt(card.getAttribute('data-stock'));
                if (stock <= 0) {
                    showToast('Out of stock!', true);
                    return;
                }
                
                openModal({
                    id: parseInt(card.getAttribute('data-id')),
                    name: card.getAttribute('data-name'),
                    price: parseInt(card.getAttribute('data-price')),
                    stock: stock
                });
            });
        });
        
        confirmBtn.addEventListener('click', confirmSale);
        cancelBtn.addEventListener('click', closeModal);
        
        // Close modal on outside click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        
        // Escape key to close
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('active')) {
                closeModal();
            }
        });
    </script>
</body>
</html>