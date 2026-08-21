/* Nuit Royale - Main JavaScript File
   All frontend functionality in one file
*/

// ============================================
// GLOBAL VARIABLES
// ============================================
let soundEnabled = true;
let audioCtx = null;
let scannerBusy = false;
let currentStream = null;

// ============================================
// WEB AUDIO API SOUND ENGINE
// ============================================
function initAudio() {
    if (!audioCtx) {
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
}

function playTone(frequency, duration, type = 'sine', volume = 0.3) {
    if (!soundEnabled) return;
    
    try {
        initAudio();
        
        // Resume context if suspended (browser policy)
        if (audioCtx.state === 'suspended') {
            audioCtx.resume();
        }
        
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        
        osc.type = type;
        osc.frequency.setValueAtTime(frequency, audioCtx.currentTime);
        
        gain.gain.setValueAtTime(volume, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + duration / 1000);
        
        osc.start();
        osc.stop(audioCtx.currentTime + duration / 1000);
    } catch (e) {
        console.warn('Audio playback failed:', e);
    }
}

// Play success sound (valid scan, sale confirmed)
function playSuccessSound() {
    playTone(880, 200, 'sine', 0.3);
}

// Play error sound (invalid scan)
function playErrorSound() {
    playTone(220, 300, 'sawtooth', 0.4);
}

// Play confirm sound (sale completed)
function playConfirmSound() {
    playTone(660, 100, 'sine', 0.2);
}

// ============================================
// AJAX HELPER (fetchJSON wrapper)
// ============================================
async function fetchJSON(url, method = 'GET', body = null) {
    const opts = {
        method: method,
        headers: {
            'Content-Type': 'application/json'
        }
    };
    
    if (body) {
        opts.body = JSON.stringify(body);
    }
    
    const response = await fetch(url, opts);
    
    if (!response.ok) {
        const error = await response.json().catch(() => ({ error: `HTTP ${response.status}` }));
        throw new Error(error.error || `Request failed with status ${response.status}`);
    }
    
    return response.json();
}

// ============================================
// QR SCANNER FUNCTIONALITY
// ============================================
async function initScanner() {
    const video = document.getElementById('cameraFeed');
    if (!video) return;
    
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' }
        });
        
        currentStream = stream;
        video.srcObject = stream;
        video.play();
        
        // Start scanning loop
        requestAnimationFrame(scanLoop);
    } catch (error) {
        console.error('Camera access denied or error:', error);
        showToast('Camera access required for scanning', true);
    }
}

function stopScanner() {
    if (currentStream) {
        currentStream.getTracks().forEach(track => track.stop());
        currentStream = null;
    }
}

function scanLoop() {
    const video = document.getElementById('cameraFeed');
    const canvas = document.getElementById('scanCanvas');
    
    if (!video || !canvas || scannerBusy) {
        requestAnimationFrame(scanLoop);
        return;
    }
    
    if (video.readyState === video.HAVE_ENOUGH_DATA) {
        const ctx = canvas.getContext('2d');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        
        // jsQR must be loaded globally
        if (typeof jsQR !== 'undefined') {
            const code = jsQR(imageData.data, imageData.width, imageData.height, {
                inversionAttempts: 'dontInvert'
            });
            
            if (code && !scannerBusy) {
                handleScan(code.data);
                return;
            }
        }
    }
    
    requestAnimationFrame(scanLoop);
}

async function handleScan(ticketId) {
    if (scannerBusy) return;
    
    scannerBusy = true;
    
    try {
        const result = await fetchJSON('/api/scan.php', 'POST', { ticket_id: ticketId });
        showScanOverlay(result);
    } catch (error) {
        console.error('Scan error:', error);
        showScanOverlay({ status: 'INVALID', message: 'Network error' });
    }
    
    // Auto-dismiss after 3 seconds and resume scanning
    setTimeout(() => {
        hideScanOverlay();
        scannerBusy = false;
        requestAnimationFrame(scanLoop);
    }, 3000);
}

function showScanOverlay(result) {
    const overlay = document.getElementById('scanOverlay');
    if (!overlay) return;
    
    let statusClass = '';
    let icon = '';
    let title = '';
    let details = '';
    
    switch (result.status) {
        case 'VALID':
            statusClass = 'valid';
            icon = '✅';
            title = 'ADMITTED';
            details = `${result.buyer_name}<br><span class="badge badge-${result.gender}">${result.gender === 'male' ? 'Male' : 'Female'}</span><br>Entry: ${new Date().toLocaleTimeString()}`;
            playSuccessSound();
            break;
        case 'ALREADY_USED':
            statusClass = 'warning';
            icon = '⚠️';
            title = 'ALREADY ADMITTED';
            details = `${result.buyer_name}<br>Scanned at: ${new Date(result.scanned_at).toLocaleTimeString()}`;
            break;
        default:
            statusClass = 'error';
            icon = '❌';
            title = 'INVALID TICKET';
            details = result.message || 'Ticket not recognized';
            playErrorSound();
            break;
    }
    
    overlay.className = `scan-overlay ${statusClass}`;
    overlay.innerHTML = `
        <div style="text-align: center; padding: 40px;">
            <div style="font-size: 64px; margin-bottom: 20px;">${icon}</div>
            <h2>${title}</h2>
            <p>${details}</p>
        </div>
        <div class="progress-bar"></div>
    `;
    overlay.style.display = 'flex';
}

function hideScanOverlay() {
    const overlay = document.getElementById('scanOverlay');
    if (overlay) {
        overlay.style.display = 'none';
    }
}

// ============================================
// SOUND TOGGLE
// ============================================
function toggleSound() {
    soundEnabled = !soundEnabled;
    const soundBtn = document.getElementById('soundToggle');
    if (soundBtn) {
        soundBtn.textContent = soundEnabled ? '🔊' : '🔇';
    }
    
    // Initialize audio on first user interaction
    if (soundEnabled && audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume();
    }
}

// ============================================
// TOAST NOTIFICATIONS
// ============================================
let toastTimeout = null;

function showToast(message, isError = false) {
    let toast = document.getElementById('globalToast');
    
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'globalToast';
        toast.className = 'toast';
        document.body.appendChild(toast);
    }
    
    if (toastTimeout) {
        clearTimeout(toastTimeout);
    }
    
    toast.textContent = message;
    toast.className = isError ? 'toast toast-error' : 'toast';
    toast.style.display = 'block';
    
    toastTimeout = setTimeout(() => {
        toast.style.display = 'none';
    }, 3000);
}

// ============================================
// FORM HELPERS
// ============================================
function setupEnterKeySubmit(formId) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    form.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                e.preventDefault();
                submitBtn.click();
            }
        }
    });
}

function showButtonSpinner(button, show, buttonText = null) {
    if (show) {
        button.dataset.originalText = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<div class="spinner"></div>';
        if (buttonText) button.innerHTML = `<div class="spinner"></div> ${buttonText}`;
    } else {
        button.disabled = false;
        button.innerHTML = button.dataset.originalText || (buttonText || 'Submit');
    }
}

// ============================================
// LEADERBOARD ODOMETER ANIMATION
// ============================================
function animateOdometer() {
    const elements = document.querySelectorAll('.odometer-number');
    
    elements.forEach(el => {
        const target = parseInt(el.getAttribute('data-target'));
        if (isNaN(target)) return;
        
        let current = 0;
        const duration = 800;
        const startTime = performance.now();
        const hasXAF = el.innerHTML.includes('XAF');
        
        function update(currentTime) {
            const elapsed = currentTime - startTime;
            let progress = Math.min(1, elapsed / duration);
            // Ease out cubic
            const easeOut = 1 - Math.pow(1 - progress, 3);
            current = Math.floor(target * easeOut);
            
            if (hasXAF) {
                el.innerHTML = current.toLocaleString('fr-FR') + ' XAF';
            } else {
                el.innerHTML = current;
            }
            
            if (progress < 1) {
                requestAnimationFrame(update);
            } else {
                if (hasXAF) {
                    el.innerHTML = target.toLocaleString('fr-FR') + ' XAF';
                } else {
                    el.innerHTML = target;
                }
            }
        }
        
        requestAnimationFrame(update);
    });
}

// ============================================
// MODAL HANDLERS
// ============================================
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}

function setupModalCloseOnOutside(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal(modalId);
        }
    });
    
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.classList.contains('active')) {
            closeModal(modalId);
        }
    });
}

// ============================================
// UTILITY FUNCTIONS
// ============================================
function formatXAF(amount) {
    return Number(amount).toLocaleString('fr-FR') + ' XAF';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard!');
    }).catch(() => {
        showToast('Failed to copy', true);
    });
}

// ============================================
// INITIALIZATION
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    // Initialize scanner if on scanner page
    if (document.getElementById('cameraFeed')) {
        initScanner();
    }
    
    // Initialize sound toggle button
    const soundBtn = document.getElementById('soundToggle');
    if (soundBtn) {
        soundBtn.addEventListener('click', toggleSound);
        soundBtn.textContent = soundEnabled ? '🔊' : '🔇';
    }
    
    // Animate odometer numbers
    if (document.querySelector('.odometer-number')) {
        animateOdometer();
    }
    
    // Setup modal close on outside
    document.querySelectorAll('.modal').forEach(modal => {
        const modalId = modal.id;
        if (modalId) {
            setupModalCloseOnOutside(modalId);
        }
    });
});

// Clean up scanner on page unload
window.addEventListener('beforeunload', () => {
    if (currentStream) {
        currentStream.getTracks().forEach(track => track.stop());
    }
});

// ============================================
// EXPOSE GLOBALS (for inline event handlers)
// ============================================
window.fetchJSON = fetchJSON;
window.showToast = showToast;
window.playTone = playTone;
window.playSuccessSound = playSuccessSound;
window.playErrorSound = playErrorSound;
window.playConfirmSound = playConfirmSound;
window.toggleSound = toggleSound;
window.formatXAF = formatXAF;
window.escapeHtml = escapeHtml;
window.copyToClipboard = copyToClipboard;
window.openModal = openModal;
window.closeModal = closeModal;