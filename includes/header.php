<?php
require_once dirname(__DIR__) . '/includes/helpers.php';

if (!isset($yt_stats)) {
    $cache_file = dirname(__DIR__) . '/assets/yt_stats_cache.json';
    $yt_stats = safe_read_json($cache_file, ['is_live' => false]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sanjana 'Aurora' - FPS Streamer & CASUAL PC Gamer.">  
    <title>Aurora | FPS Streamer & CASUAL Gamer</title>

    <!-- Favicon -->
    <link rel="icon" type="images/png" href="https://i.postimg.cc/X7X1SkbM/favicon.png">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;900&display=swap" rel="stylesheet">

    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Background Canvas for Interactive Particles -->
    <canvas id="cyber-particles"></canvas>
    
    <!-- Grid Overlay and Scanlines for Theme -->
    <div class="cyber-grid"></div>
    <div class="scanlines"></div>
 
    <!-- Navigation Header -->
    <header class="cyber-header">
        <div class="header-container">
            <a href="#home" class="logo">
                <img src="https://i.postimg.cc/vmyvBWp1/weblogotrans.png" alt="AURORAXYT Logo" class="logo-img">
            </a>
            
            <!-- Mobile Menu Toggle -->
            <button class="nav-toggle" aria-label="toggle navigation" id="navToggle">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </button>
 
            <!-- Navigation Links -->
            <nav class="nav-menu" id="navMenu">
                <ul>
                    <li><a href="#home" class="nav-link active"><i class="fa-solid fa-wind"></i> HOME</a></li>
                    <li><a href="#about" class="nav-link"><i class="fa-solid fa-user-ninja"></i> AGENT DOSSIER</a></li>
                    <li><a href="#skills" class="nav-link"><i class="fa-solid fa-crosshairs"></i> LOADOUT</a></li>
                    <li><a href="#projects" class="nav-link"><i class="fa-solid fa-clapperboard"></i> CLIPS</a></li>
                    <li><a href="#contact" class="nav-link"><i class="fa-solid fa-headset"></i> PARTY LOBBY</a></li>
                </ul>
            </nav>
        </div>
    </header>
 
    <!-- UI Visual Status HUD -->
    <div class="hud-status">
        <div class="status-item"><span class="status-indicator <?php echo $yt_stats['is_live'] ? 'live' : 'offline'; ?>"></span> <i class="fa-solid fa-tower-broadcast"></i> STATUS: <?php echo $yt_stats['is_live'] ? 'LIVE 🔴' : 'OFFLINE'; ?></div>
        <div class="status-item"><span class="status-indicator"></span> <i class="fa-solid fa-bolt"></i> AGENT: JETT 💨</div>
    </div>
