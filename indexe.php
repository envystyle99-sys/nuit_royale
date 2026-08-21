<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    if (isSuperAdmin()) {
        header('Location: /dashboard.php');
    } else {
        header('Location: /leaderboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuit Royale</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .splash {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--bg);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            cursor: pointer;
        }
        .splash-logo {
            font-family: var(--font-display);
            font-size: 48px;
            font-weight: 700;
            color: var(--accent);
            text-align: center;
            animation: glowPulse 2.5s ease-out;
        }
        .splash-sub {
            font-family: var(--font-body);
            font-size: 14px;
            color: var(--text-secondary);
            margin-top: 20px;
            opacity: 0;
            animation: fadeInUp 0.5s ease-out 1s forwards;
        }
        @keyframes glowPulse {
            0% { opacity: 0; transform: scale(0.9); text-shadow: 0 0 0 var(--accent); }
            50% { opacity: 1; transform: scale(1.05); text-shadow: 0 0 30px var(--accent); }
            100% { opacity: 1; transform: scale(1); text-shadow: 0 0 10px var(--accent); }
        }
        .tap-to-skip {
            position: fixed;
            bottom: 30px;
            left: 0;
            right: 0;
            text-align: center;
            color: var(--text-secondary);
            font-size: 12px;
            opacity: 0;
            animation: fadeInUp 0.5s ease-out 2s forwards;
        }
    </style>
</head>
<body>
    <div class="splash" id="splash">
        <div class="splash-logo">NUIT ROYALE</div>
        <div class="splash-sub">Party Management System</div>
        <div class="tap-to-skip">Tap anywhere to skip</div>
    </div>

    <script>
        const splash = document.getElementById('splash');
        
        function redirect() {
            window.location.href = '/login.php';
        }
        
        // Auto-redirect after 2.5 seconds
        setTimeout(redirect, 2500);
        
        // Tap to skip
        splash.addEventListener('click', redirect);
    </script>
</body>
</html>