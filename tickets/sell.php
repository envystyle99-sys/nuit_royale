<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
requirePermission('TICKET_SELL');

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
    <title>Sell Ticket - Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        .container {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            min-height: 100vh;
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
        .form-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid var(--border);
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
            padding: 14px 16px;
            color: var(--text-primary);
            font-family: var(--font-body);
            font-size: 15px;
        }
        .input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(124,58,237,0.2);
        }
        .gender-toggle {
            display: flex;
            gap: 12px;
            margin-top: 8px;
        }
        .gender-btn {
            flex: 1;
            min-height: 56px;
            background: var(--bg);
            border: 2px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-primary);
            font-family: var(--font-body);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .gender-btn:active {
            transform: scale(0.96);
        }
        .gender-btn.selected {
            background: var(--accent);
            border-color: var(--accent);
            color: white;
            box-shadow: var(--shadow-glow);
        }
        .price-display {
            background: var(--bg);
            border-radius: var(--radius);
            padding: 16px;
            text-align: center;
            margin: 20px 0;
        }
        .price-label {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 4px;
        }
        .price-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--accent);
        }
        .btn-generate {
            width: 100%;
            min-height: 56px;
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
        .btn-generate:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .btn-generate:active:not(:disabled) {
            transform: scale(0.98);
        }
        .ticket-result {
            margin-top: 20px;
            animation: fadeInUp 0.3s ease-out;
        }
        .ticket-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            border: 2px solid var(--accent);
            margin-bottom: 16px;
        }
        .ticket-header {
            font-family: var(--font-display);
            font-size: 20px;
            color: var(--accent);
            margin-bottom: 20px;
        }
        #qrcode {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }
        .ticket-info {
            margin-top: 16px;
        }
        .ticket-name {
            font-size: 18px;
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
        }
        .ticket-id {
            font-size: 10px;
            color: var(--text-secondary);
            margin-top: 12px;
            word-break: break-all;
        }
        .btn-download {
            width: 100%;
            min-height: 48px;
            background: var(--success);
            color: white;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
        }
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }
        .toast {
            position: fixed;
            bottom: 20px;
            left: 20px;
            right: 20px;
            background: var(--error);
            color: white;
            padding: 12px 20px;
            border-radius: var(--radius);
            text-align: center;
            z-index: 1000;
            animation: fadeInUp 0.3s ease-out;
        }
        .nav-back {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--accent);
            text-decoration: none;
        }
        .badge-male, .badge-female {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-male {
            background: rgba(59,130,246,0.2);
            color: #60A5FA;
        }
        .badge-female {
            background: rgba(236,72,153,0.2);
            color: #F472B6;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="/leaderboard.php" class="nav-back">← Back to Leaderboard</a>
        
        <div class="header">
            <h1>🎫 Sell Ticket</h1>
        </div>
        
        <div class="form-card">
            <div class="form-group">
                <label>Buyer Full Name</label>
                <input type="text" id="buyerName" class="input" placeholder="Enter full name" maxlength="100" autocomplete="off">
            </div>
            
            <div class="form-group">
                <label>Gender</label>
                <div class="gender-toggle">
                    <button type="button" id="genderMale" class="gender-btn" data-gender="male">👨 Male</button>
                    <button type="button" id="genderFemale" class="gender-btn" data-gender="female">👩 Female</button>
                </div>
            </div>
            
            <div id="priceDisplay" class="price-display" style="display: none;">
                <div class="price-label">Ticket Price</div>
                <div class="price-value" id="priceValue">0 XAF</div>
            </div>
            
            <button id="generateBtn" class="btn-generate" disabled>Generate Ticket</button>
        </div>
        
        <div id="ticketResult" class="ticket-result"></div>
    </div>
    
    <div id="errorToast" class="toast" style="display: none;"></div>
    
    <script src="/assets/js/app.js"></script>
    <script>
        let selectedGender = null;
        let isGenerating = false;
        
        const buyerNameInput = document.getElementById('buyerName');
        const genderMale = document.getElementById('genderMale');
        const genderFemale = document.getElementById('genderFemale');
        const priceDisplay = document.getElementById('priceDisplay');
        const priceValue = document.getElementById('priceValue');
        const generateBtn = document.getElementById('generateBtn');
        const ticketResult = document.getElementById('ticketResult');
        const errorToast = document.getElementById('errorToast');
        
        function showError(message) {
            errorToast.textContent = message;
            errorToast.style.display = 'block';
            setTimeout(() => {
                errorToast.style.display = 'none';
            }, 3000);
        }
        
        function updatePrice() {
            if (selectedGender === 'male') {
                priceValue.textContent = '3,000 XAF';
                priceDisplay.style.display = 'block';
            } else if (selectedGender === 'female') {
                priceValue.textContent = '1,000 XAF';
                priceDisplay.style.display = 'block';
            } else {
                priceDisplay.style.display = 'none';
            }
            
            // Update generate button state
            const nameValid = buyerNameInput.value.trim().length >= 2;
            generateBtn.disabled = !(selectedGender && nameValid);
        }
        
        function setGender(gender) {
            selectedGender = gender;
            if (gender === 'male') {
                genderMale.classList.add('selected');
                genderFemale.classList.remove('selected');
            } else {
                genderFemale.classList.add('selected');
                genderMale.classList.remove('selected');
            }
            updatePrice();
        }
        
        genderMale.addEventListener('click', () => setGender('male'));
        genderFemale.addEventListener('click', () => setGender('female'));
        
        buyerNameInput.addEventListener('input', () => {
            const nameValid = buyerNameInput.value.trim().length >= 2;
            generateBtn.disabled = !(selectedGender && nameValid);
        });
        
        async function generateTicket() {
            if (isGenerating) return;
            
            const buyerName = buyerNameInput.value.trim();
            if (buyerName.length < 2) {
                showError('Please enter a valid name (min 2 characters)');
                return;
            }
            
            if (!selectedGender) {
                showError('Please select gender');
                return;
            }
            
            isGenerating = true;
            generateBtn.disabled = true;
            generateBtn.innerHTML = '<div class="spinner"></div> Generating...';
            
            try {
                const response = await fetchJSON('/api/ticket.php', 'POST', {
                    buyer_name: buyerName,
                    gender: selectedGender
                });
                
                if (response.success) {
                    renderTicket(response);
                    playSaleSound();
                } else {
                    showError(response.error || 'Failed to generate ticket');
                }
            } catch (error) {
                console.error('Error:', error);
                showError('Network error. Please try again.');
            } finally {
                isGenerating = false;
                generateBtn.disabled = false;
                generateBtn.innerHTML = 'Generate Ticket';
            }
        }
        
        function renderTicket(ticket) {
            const genderLabel = ticket.gender === 'male' ? 'Male' : 'Female';
            const genderClass = ticket.gender === 'male' ? 'badge-male' : 'badge-female';
            const priceFormatted = Number(ticket.price).toLocaleString('fr-FR') + ' XAF';
            
            ticketResult.innerHTML = `
                <div class="ticket-card">
                    <div class="ticket-header">NUIT ROYALE</div>
                    <div id="qrcode-${ticket.ticket_id}"></div>
                    <div class="ticket-info">
                        <div class="ticket-name">${escapeHtml(ticket.buyer_name)}</div>
                        <div><span class="${genderClass}">${genderLabel}</span></div>
                        <div style="margin-top: 8px; font-size: 18px; font-weight: 600; color: var(--accent);">${priceFormatted}</div>
                    </div>
                    <div class="ticket-id">ID: ${ticket.ticket_id}</div>
                </div>
                <button class="btn-download" onclick="downloadPDF('${ticket.ticket_id}')">📄 Download PDF Ticket</button>
            `;
            
            // Generate QR code
            new QRCode(document.getElementById(`qrcode-${ticket.ticket_id}`), {
                text: ticket.qr_data,
                width: 200,
                height: 200,
                colorDark: "#7C3AED",
                colorLight: "#1A1A2E",
                correctLevel: QRCode.CorrectLevel.M
            });
            
            // Reset form
            buyerNameInput.value = '';
            selectedGender = null;
            genderMale.classList.remove('selected');
            genderFemale.classList.remove('selected');
            updatePrice();
            
            // Scroll to result
            ticketResult.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        
        function downloadPDF(ticketId) {
            window.open(`/tickets/download.php?id=${ticketId}`, '_blank');
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function playSaleSound() {
            if (typeof playTone === 'function') {
                playTone(660, 100, 'sine', 0.2);
            }
        }
        
        generateBtn.addEventListener('click', generateTicket);
        
        // Enter key support
        buyerNameInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !generateBtn.disabled) {
                generateTicket();
            }
        });
    </script>
</body>
</html>