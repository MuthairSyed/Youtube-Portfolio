<?php
/**
 * PORTFOLIO - ADMIN PANEL (GAMING STYLE)
 * Author: "Aurora"
 */

// Include helpers first
require_once __DIR__ . '/includes/helpers.php';

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Credentials
define('ADMIN_EMAIL', 'youremail@gmail.com');
define('ADMIN_PASSWORD', 'Adminpassword');

// Paths
$config_file = __DIR__ . '/assets/admin_config.json';
$links_file = __DIR__ . '/youtube_links.txt';

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Logout action
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['admin_logged_in']);
    session_destroy();
    header('Location: admin.php');
    exit;
}

$error_msg = '';
$success_msg = '';

// Handle Login Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === ADMIN_EMAIL && $password === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $error_msg = 'ACCESS DENIED: Invalid credentials.';
    }
}

// Load current configuration
$config = [
    'rig' => [
        'cpu' => 'Ryzen 7 7800',
        'gpu' => 'NVIDIA RTX 3050',
        'mouse' => 'Cosmicbyte Falcon',
        'mouse_sens' => '800 DPI // 0.25 In-Game',
        'keyboard' => 'Ajazz AK680',
        'display' => 'Laptop Display 144Hz'
    ],
    'videos' => [],
    'valorant' => [
        'override_enabled' => false,
        'rank' => 'Diamond 1',
        'peak_rank' => 'Diamond 3',
        'kd' => '0.94',
        'headshot' => '22.3%',
        'winrate' => '49.2%',
        'clan' => 'NA'
    ]
];

// Initialize default videos if JSON is empty/not present
$default_videos = [
    [
        'url' => 'https://www.youtube.com/shorts/keMSywbSIO8',
        'title' => 'HOW TO CRUISE Diamond COMP LOBBIES! 👑 (Valorant Guide)',
        'desc' => 'A complete video detailing the tactical mentality, agent utility plays, and clutch configurations you need to climb and stay in Diamond rank.',
        'tags' => ['Valorant', 'Diamond', 'Guide', 'Strategy']
    ],
    [
        'url' => 'https://www.youtube.com/live/rIoP0n_x8W4?si=IVWMeqY4nDUWd6pP',
        'title' => 'AK-47 RECOIL CONTROL & SPRAY SECRETS! 🔫 (CS2 Tutorial)',
        'desc' => 'A deep dive breakdown showing spray patterns, crosshair placements, and muscle memory training routines for CS2 rifles.',
        'tags' => ['CS2', 'Recoil', 'Rifle', 'Tutorial']
    ],
    [
        'url' => 'https://www.youtube.com/watch?v=XtGqNiiWF_Q',
        'title' => 'CS2 1v5 MIRAGE CLUTCH IN OVERTIME! 🔥',
        'desc' => 'Uncut live compilation match highlight of my overtime 1v5 defuse clutch to win the tournament qualifiers on Mirage B-site.',
        'tags' => ['CS2', '1v5', 'Clutch', 'Stream Clip']
    ],
    [
        'url' => 'https://www.youtube.com/live/i3o5VhdefAk?si=03Y3nd8m6R3NbL1z',
        'title' => 'MY AIM ROUTINE ON AIMLABS FOR 40% HS! 🎯',
        'desc' => 'A complete guide showcasing my daily 30-minute Aimlabs routines for tracking, flicking, and click-timing adjustments.',
        'tags' => ['Aimlabs', 'Aiming', 'Routine', 'Guide']
    ],
    [
        'url' => 'https://www.youtube.com/live/m8n3nrs7sm8?si=q9txb8IIOTNOLTqV',
        'title' => 'RETRACTING WINGS: JETT AIR ACES ON SUNSET! ✈️',
        'desc' => 'A highlights edit featuring aggressive Jett dash mechanics, ultimate knives kills, and mid-air headshots on Sunset map.',
        'tags' => ['Valorant', 'Jett', 'Sunset', 'Aces']
    ],
    [
        'url' => 'https://www.youtube.com/live/rMh1Gbz6t8o?si=ZyHXJZ_IlRXdcfgG',
        'title' => 'VALORANT COMP: REPLENISHING SAGE WALL BOOSTS! 🔮',
        'desc' => 'A comprehensive video showing 10 hidden off-angle Sage wall boost coordinates on Bind, Split, and Ascent maps.',
        'tags' => ['Valorant', 'Sage', 'Boosts', 'Tricks']
    ]
];
$config['videos'] = $default_videos;

$existing = safe_read_json($config_file, []);
if (is_array($existing)) {
    if (isset($existing['rig']) && is_array($existing['rig'])) {
        $config['rig'] = array_merge($config['rig'], $existing['rig']);
    }
    if (isset($existing['videos']) && is_array($existing['videos'])) {
        $config['videos'] = $existing['videos'];
    }
    if (isset($existing['valorant']) && is_array($existing['valorant'])) {
        $config['valorant'] = array_merge($config['valorant'], $existing['valorant']);
    }
}

// Calculate Valorant sync status for display
$stats_file = __DIR__ . '/assets/valorant_stats.json';
$val_stats = safe_read_json($stats_file, []);
$last_success = isset($val_stats['updated_at']) ? intval($val_stats['updated_at']) : 0;
$last_attempt = isset($val_stats['last_attempt']) ? intval($val_stats['last_attempt']) : 0;

$val_sync_status = "Unknown";
$val_sync_class = "";
if (!empty($config['valorant']['api_key'])) {
    if ($last_success === 0) {
        $val_sync_status = "Syncing (API Enabled)";
        $val_sync_class = "online";
    } elseif ($last_attempt > $last_success) {
        $val_sync_status = "API Error (Check Log)";
        $val_sync_class = "blocked";
    } else {
        $val_sync_status = "Synced via HenrikDev API";
        $val_sync_class = "online";
    }
} elseif (!empty($config['valorant']['override_enabled'])) {
    $val_sync_status = "Manual Override Active";
    $val_sync_class = "online";
} elseif ($last_success === 0) {
    $val_sync_status = "Never Synced";
    $val_sync_class = "blocked";
} elseif ($last_attempt > $last_success) {
    $val_sync_status = "Blocked (Cloudflare 403)";
    $val_sync_class = "blocked";
} else {
    $val_sync_status = "Synced & Connected";
    $val_sync_class = "online";
}

// Handle Form Submission (Save config)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_config'])) {
    // CSRF Check
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        safe_log_error("admin.php: CSRF validation failed.");
        $error_msg = 'DEPLOYMENT FAILED: CSRF validation failed.';
    } else {
        // Check auth
        if (empty($_SESSION['admin_logged_in'])) {
            header('Location: admin.php');
            exit;
        }

        // Process Rig Specs with sanitization
        $config['rig']['cpu'] = isset($_POST['cpu']) ? filter_var(trim($_POST['cpu']), FILTER_SANITIZE_SPECIAL_CHARS) : '';
        $config['rig']['gpu'] = isset($_POST['gpu']) ? filter_var(trim($_POST['gpu']), FILTER_SANITIZE_SPECIAL_CHARS) : '';
        $config['rig']['mouse'] = isset($_POST['mouse']) ? filter_var(trim($_POST['mouse']), FILTER_SANITIZE_SPECIAL_CHARS) : '';
        $config['rig']['mouse_sens'] = isset($_POST['mouse_sens']) ? filter_var(trim($_POST['mouse_sens']), FILTER_SANITIZE_SPECIAL_CHARS) : '';
        $config['rig']['keyboard'] = isset($_POST['keyboard']) ? filter_var(trim($_POST['keyboard']), FILTER_SANITIZE_SPECIAL_CHARS) : '';
        $config['rig']['display'] = isset($_POST['display']) ? filter_var(trim($_POST['display']), FILTER_SANITIZE_SPECIAL_CHARS) : '';

        // Process Valorant Stats Override with sanitization
        $config['valorant']['override_enabled'] = isset($_POST['val_override']) ? true : false;
        $config['valorant']['rank'] = isset($_POST['val_rank']) ? filter_var(trim($_POST['val_rank']), FILTER_SANITIZE_SPECIAL_CHARS) : 'Diamond 1';
        $config['valorant']['peak_rank'] = isset($_POST['val_peak_rank']) ? filter_var(trim($_POST['val_peak_rank']), FILTER_SANITIZE_SPECIAL_CHARS) : 'Diamond 3';
        $config['valorant']['kd'] = isset($_POST['val_kd']) ? filter_var(trim($_POST['val_kd']), FILTER_SANITIZE_SPECIAL_CHARS) : '0.94';
        $config['valorant']['headshot'] = isset($_POST['val_headshot']) ? filter_var(trim($_POST['val_headshot']), FILTER_SANITIZE_SPECIAL_CHARS) : '22.3%';
        $config['valorant']['winrate'] = isset($_POST['val_winrate']) ? filter_var(trim($_POST['val_winrate']), FILTER_SANITIZE_SPECIAL_CHARS) : '49.2%';
        $config['valorant']['clan'] = isset($_POST['val_clan']) ? filter_var(trim($_POST['val_clan']), FILTER_SANITIZE_SPECIAL_CHARS) : 'NA';
        $config['valorant']['api_key'] = isset($_POST['val_api_key']) ? trim($_POST['val_api_key']) : '';
        $config['valorant']['riot_name'] = isset($_POST['val_riot_name']) ? filter_var(trim($_POST['val_riot_name']), FILTER_SANITIZE_SPECIAL_CHARS) : 'Auroraxyt';
        $config['valorant']['riot_tag'] = isset($_POST['val_riot_tag']) ? filter_var(trim($_POST['val_riot_tag']), FILTER_SANITIZE_SPECIAL_CHARS) : 'live';
        $config['valorant']['region'] = isset($_POST['val_region']) ? filter_var(trim($_POST['val_region']), FILTER_SANITIZE_SPECIAL_CHARS) : 'ap';

        // Process Videos
        $updated_videos = [];
        $yt_links_text = "# =========================================================================\n";
        $yt_links_text .= "# SANJANA \"AURORA\" PORTFOLIO - YOUTUBE VIDEO LINKS CONFIGURATION\n";
        $yt_links_text .= "# =========================================================================\n";
        $yt_links_text .= "# Auto-generated from Admin Panel\n\n";

        $validation_failed = false;

        for ($i = 0; $i < 6; $i++) {
            $video_url = isset($_POST['video_url'][$i]) ? trim($_POST['video_url'][$i]) : '';
            
            // Validate URL format if provided
            if (!empty($video_url) && filter_var($video_url, FILTER_VALIDATE_URL) === false) {
                $error_msg = 'DEPLOYMENT FAILED: Invalid URL in video slot ' . ($i + 1) . '.';
                $validation_failed = true;
                break;
            }

            $video_title = isset($_POST['video_title'][$i]) ? filter_var(trim($_POST['video_title'][$i]), FILTER_SANITIZE_SPECIAL_CHARS) : '';
            $video_desc = isset($_POST['video_desc'][$i]) ? filter_var(trim($_POST['video_desc'][$i]), FILTER_SANITIZE_SPECIAL_CHARS) : '';
            $video_active = isset($_POST['video_active'][$i]) ? true : false;
            
            $tags_raw = isset($_POST['video_tags'][$i]) ? trim($_POST['video_tags'][$i]) : '';
            $video_tags = [];
            if (!empty($tags_raw)) {
                $video_tags = array_map(function($t) {
                    return filter_var(trim($t), FILTER_SANITIZE_SPECIAL_CHARS);
                }, explode(',', $tags_raw));
            }

            $updated_videos[] = [
                'url' => $video_url,
                'title' => $video_title,
                'desc' => $video_desc,
                'tags' => $video_tags,
                'active' => $video_active
            ];

            // Collect URL for youtube_links.txt sync
            if (!empty($video_url)) {
                $yt_links_text .= $video_url . "\n";
            }
        }
        
        if (!$validation_failed) {
            $config['videos'] = $updated_videos;

            // Save JSON config atomically
            if (safe_write_json($config_file, $config)) {
                // Sync to youtube_links.txt atomically
                $write_ok = false;
                $temp_links = $links_file . '.' . uniqid('', true) . '.tmp';
                if (@file_put_contents($temp_links, $yt_links_text) !== false) {
                    if (@rename($temp_links, $links_file)) {
                        @chmod($links_file, 0644);
                        $write_ok = true;
                    } else {
                        @unlink($temp_links);
                    }
                }
                
                if (!$write_ok) {
                    safe_log_error("admin.php: Failed to write youtube_links.txt atomically.");
                }


                // Invalidate caching triggers by deleting the yt cache files so changes reflect instantly!
                $yt_stats_cache = __DIR__ . '/assets/yt_stats_cache.json';
                $yt_videos_cache = __DIR__ . '/assets/yt_videos_cache.json';
                if (file_exists($yt_stats_cache) && is_file($yt_stats_cache)) { @unlink($yt_stats_cache); }
                if (file_exists($yt_videos_cache) && is_file($yt_videos_cache)) { @unlink($yt_videos_cache); }
                
                $success_msg = 'CONFIGURATION DEPLOYED: Data saved and synchronized successfully.';
            } else {
                $error_msg = 'DEPLOYMENT FAILED: Could not write configuration to storage.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aurora | Admin Console</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --dark-bg: #050508;
            --cyber-dark: #0d0e15;
            --cyber-darker: #07070a;
            --neon-cyan: #00f0ff;
            --neon-pink: #ff007f;
            --neon-purple: #9d00ff;
            --neon-green: #39ff14;
            --text-light: #e0e6ed;
            --text-dim: #8b9bb4;
            --glass-bg: rgba(13, 14, 21, 0.7);
            --glass-border: rgba(0, 240, 255, 0.15);
            --glass-glow: rgba(0, 240, 255, 0.05);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', 'Outfit', sans-serif;
        }

        body {
            background-color: var(--dark-bg);
            color: var(--text-light);
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        /* Scanlines and Cyber grid overlays for branding continuity */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(rgba(18, 16, 16, 0) 50%, rgba(0, 0, 0, 0.25) 50%), linear-gradient(90deg, rgba(255, 0, 0, 0.06), rgba(0, 255, 0, 0.02), rgba(0, 0, 255, 0.06));
            background-size: 100% 4px, 6px 100%;
            z-index: 999;
            pointer-events: none;
            opacity: 0.3;
        }

        /* Cyberpunk Ambient Grid */
        .cyber-grid {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(0, 240, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 240, 255, 0.03) 1px, transparent 1px);
            background-size: 40px 40px;
            z-index: -1;
            pointer-events: none;
        }

        /* Login Screen */
        .login-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        .login-card {
            background: var(--glass-bg);
            border: 1px solid var(--neon-pink);
            border-radius: 12px;
            box-shadow: 0 0 25px rgba(255, 0, 127, 0.2), inset 0 0 15px rgba(255, 0, 127, 0.05);
            width: 100%;
            max-width: 450px;
            padding: 40px;
            position: relative;
            backdrop-filter: blur(10px);
        }

        .login-logo {
            text-align: center;
            margin-bottom: 30px;
            font-family: 'Outfit', sans-serif;
            font-weight: 900;
            font-size: 2.2rem;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 2px;
            text-shadow: 0 0 10px var(--neon-pink), 0 0 20px rgba(255, 0, 127, 0.5);
        }

        .login-logo span {
            color: var(--neon-cyan);
            text-shadow: 0 0 10px var(--neon-cyan);
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--neon-cyan);
        }

        .form-input {
            width: 100%;
            background: rgba(7, 7, 10, 0.8);
            border: 1px solid var(--glass-border);
            border-radius: 6px;
            color: #fff;
            padding: 12px 16px;
            font-size: 1rem;
            outline: none;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            border-color: var(--neon-pink);
            box-shadow: 0 0 10px rgba(255, 0, 127, 0.3);
        }

        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, var(--neon-pink), var(--neon-purple));
            border: none;
            border-radius: 6px;
            color: #fff;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 0, 127, 0.4);
            margin-top: 10px;
        }

        .btn-submit:hover {
            filter: brightness(1.2);
            box-shadow: 0 0 20px var(--neon-pink);
            transform: translateY(-2px);
        }

        /* Alert Banners */
        .alert {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.4s ease-out;
        }

        .alert-error {
            background: rgba(255, 0, 0, 0.15);
            border: 1px solid #ff3333;
            color: #ffcccc;
            box-shadow: 0 0 15px rgba(255, 51, 51, 0.2);
        }

        .alert-success {
            background: rgba(57, 255, 20, 0.1);
            border: 1px solid var(--neon-green);
            color: #d4ffd1;
            box-shadow: 0 0 15px rgba(57, 255, 20, 0.15);
        }

        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Dashboard Layout */
        .dashboard-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .header-panel {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 20px 30px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(10px);
        }

        .header-title h1 {
            font-family: 'Outfit', sans-serif;
            font-weight: 900;
            font-size: 1.8rem;
            letter-spacing: 1px;
            color: #fff;
            text-shadow: 0 0 10px rgba(255,255,255,0.1);
        }

        .header-title h1 span {
            color: var(--neon-cyan);
            text-shadow: 0 0 10px var(--neon-cyan);
        }

        .header-title p {
            font-size: 0.75rem;
            color: var(--text-dim);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-top: 4px;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            border-radius: 6px;
            color: #fff;
            padding: 10px 18px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: rgba(255, 0, 127, 0.2);
            border-color: var(--neon-pink);
            box-shadow: 0 0 12px var(--neon-pink);
        }

        .grid-layout {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }

        @media (min-width: 900px) {
            .grid-layout {
                grid-template-columns: 350px 1fr;
            }
        }

        /* Sidebar Cards */
        .dashboard-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(10px);
            margin-bottom: 30px;
        }

        .card-header-title {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 1.2rem;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid rgba(0, 240, 255, 0.1);
            padding-bottom: 10px;
        }

        .card-header-title i {
            color: var(--neon-cyan);
            text-shadow: 0 0 8px var(--neon-cyan);
        }

        /* System Info Status list */
        .sys-info {
            list-style: none;
        }

        .sys-info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 0.85rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sys-info-item:last-child {
            border-bottom: none;
        }

        .sys-info-label {
            color: var(--text-dim);
            text-transform: uppercase;
        }

        .sys-info-value {
            color: #fff;
            font-weight: 600;
        }

        .sys-info-value.online {
            color: var(--neon-green);
        }
        .sys-info-value.blocked {
            color: var(--neon-pink);
            text-shadow: 0 0 5px rgba(255, 0, 127, 0.4);
        }

        /* YouTube Clip Slots Accordion */
        .video-slots-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .video-accordion {
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            overflow: hidden;
            background: rgba(7, 7, 10, 0.4);
            transition: all 0.3s ease;
        }

        .video-accordion.active {
            border-color: var(--neon-purple);
            box-shadow: 0 0 15px rgba(157, 0, 255, 0.15);
        }

        .accordion-header {
            background: rgba(255, 255, 255, 0.02);
            padding: 16px 20px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            user-select: none;
            transition: background 0.3s ease;
        }

        .accordion-header:hover {
            background: rgba(0, 240, 255, 0.05);
        }

        .accordion-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            color: #fff;
        }

        .accordion-index {
            background: rgba(255, 0, 127, 0.1);
            color: var(--neon-pink);
            border: 1px solid var(--neon-pink);
            width: 24px;
            height: 24px;
            border-radius: 4px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .accordion-header-text {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 350px;
        }

        .accordion-icon {
            font-size: 0.85rem;
            transition: transform 0.3s ease;
            color: var(--text-dim);
        }

        .video-accordion.active .accordion-icon {
            transform: rotate(180deg);
            color: var(--neon-purple);
        }

        .accordion-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease-out;
            background: rgba(5, 5, 8, 0.8);
        }

        .accordion-body {
            padding: 24px 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* Action bar */
        .action-bar {
            display: flex;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .btn-save {
            background: linear-gradient(135deg, var(--neon-cyan), var(--neon-purple));
            border: none;
            border-radius: 6px;
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 16px 36px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 240, 255, 0.3);
        }

        .btn-save:hover {
            box-shadow: 0 0 20px var(--neon-cyan);
            filter: brightness(1.15);
            transform: translateY(-2px);
        }

        .btn-view-site {
            background: rgba(0, 240, 255, 0.1);
            border: 1px solid var(--neon-cyan);
            color: var(--neon-cyan);
            padding: 10px 18px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border-radius: 6px;
        }
        
        .btn-view-site:hover {
            background: var(--neon-cyan);
            color: var(--cyber-darker);
            box-shadow: 0 0 15px var(--neon-cyan);
        }

        /* Cyberpunk Neon Switch Toggle */
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
            margin-left: 10px;
        }
        .switch input { 
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(255, 255, 255, 0.05);
            transition: .4s;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 24px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 3px;
            bottom: 3px;
            background-color: var(--text-dim);
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider {
            background-color: rgba(0, 240, 255, 0.15);
            border-color: var(--neon-cyan);
            box-shadow: 0 0 10px rgba(0, 240, 255, 0.3);
        }
        input:checked + .slider:before {
            background-color: var(--neon-cyan);
            transform: translateX(26px);
            box-shadow: 0 0 8px var(--neon-cyan);
        }
    </style>
</head>
<body>
    <div class="cyber-grid"></div>

    <?php if (empty($_SESSION['admin_logged_in'])): ?>
        <!-- LOGIN SCREEN -->
        <div class="login-wrapper">
            <div class="login-card">
                <div class="login-logo">AURORA<span>ADMIN</span></div>
                
                <?php if ($error_msg): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_msg); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="admin.php">
                    <input type="hidden" name="login_submit" value="1">
                    
                    <div class="form-group">
                        <label class="form-label" for="email">Admin Email</label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="Enter admin email..." required autocomplete="username">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-input" placeholder="Enter password..." required autocomplete="current-password">
                    </div>

                    <button type="submit" class="btn-submit">Initialize Session</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <!-- ADMIN DASHBOARD -->
        <div class="dashboard-wrapper">
            
            <!-- HEADER -->
            <div class="header-panel">
                <div class="header-title">
                    <h1>AURORA <span>CONSOLE</span></h1>
                    <p>// Dynamic Portfolio Configuration System</p>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a href="index.php" target="_blank" class="btn-view-site"><i class="fa-solid fa-eye"></i> VISIT SITE</a>
                    <a href="admin.php?action=logout" class="btn-secondary"><i class="fa-solid fa-power-off"></i> DISCONNECT</a>
                </div>
            </div>

            <!-- FEEDBACK ALERTS -->
            <?php if ($success_msg): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_msg); ?>
                </div>
            <?php elseif ($error_msg): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_msg); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="admin.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="save_config" value="1">

                <div class="grid-layout">
                    <!-- LEFT COLUMN (RIG CONFIG & STATS) -->
                    <div>
                        <!-- Rig Config Card -->
                        <div class="dashboard-card">
                            <div class="card-header-title">
                                <i class="fa-solid fa-computer"></i> Rig Specifications
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="cpu">CPU Specs</label>
                                <input type="text" id="cpu" name="cpu" class="form-input" value="<?php echo htmlspecialchars($config['rig']['cpu']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="gpu">GPU Specs</label>
                                <input type="text" id="gpu" name="gpu" class="form-input" value="<?php echo htmlspecialchars($config['rig']['gpu']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="mouse">Mouse Type</label>
                                <input type="text" id="mouse" name="mouse" class="form-input" value="<?php echo htmlspecialchars($config['rig']['mouse']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="mouse_sens">Sensitivity / DPI</label>
                                <input type="text" id="mouse_sens" name="mouse_sens" class="form-input" value="<?php echo htmlspecialchars($config['rig']['mouse_sens']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="keyboard">Keyboard Specs</label>
                                <input type="text" id="keyboard" name="keyboard" class="form-input" value="<?php echo htmlspecialchars($config['rig']['keyboard']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="display">Display Spec</label>
                                <input type="text" id="display" name="display" class="form-input" value="<?php echo htmlspecialchars($config['rig']['display']); ?>" required>
                            </div>
                        </div>

                        <!-- Valorant Configuration Card -->
                        <div class="dashboard-card">
                            <div class="card-header-title">
                                <i class="fa-solid fa-crosshairs"></i> Valorant Configuration
                            </div>
                            
                            <!-- HenrikDev API Settings -->
                            <div style="margin-bottom: 25px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); padding-bottom: 20px;">
                                <div style="font-weight: 600; font-size: 0.9rem; color: var(--neon-cyan); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-key"></i> Auto-Sync (HenrikDev API)
                                </div>
                                <p style="color: var(--text-dim); font-size: 0.75rem; margin-bottom: 15px; line-height: 1.4;">
                                    Get your free, instant API key by joining the <a href="https://discord.com/invite/X3GaVkX2YN" target="_blank" style="color: var(--neon-cyan); text-decoration: underline;">HenrikDev Discord</a>. Paste the key below to auto-sync your current rank and peak rank.
                                </p>
                                <div class="form-group">
                                    <label class="form-label" for="val_api_key">HenrikDev API Key</label>
                                    <input type="password" id="val_api_key" name="val_api_key" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['api_key'] ?? ''); ?>" placeholder="HDEV-XXXXXX-XXXXXX...">
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div class="form-group">
                                        <label class="form-label" for="val_riot_name">Riot ID Name</label>
                                        <input type="text" id="val_riot_name" name="val_riot_name" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['riot_name'] ?? 'Auroraxyt'); ?>" placeholder="e.g. Auroraxyt">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="val_riot_tag">Riot Tag</label>
                                        <input type="text" id="val_riot_tag" name="val_riot_tag" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['riot_tag'] ?? 'live'); ?>" placeholder="e.g. live">
                                    </div>
                                </div>
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="val_region">Region</label>
                                    <select id="val_region" name="val_region" class="form-input" style="background: var(--cyber-darker); border: 1px solid rgba(255, 255, 255, 0.15); color: #fff; cursor: pointer; height: auto; padding: 10px 14px;">
                                        <?php 
                                        $regions = ['ap' => 'Asia Pacific (ap)', 'na' => 'North America (na)', 'eu' => 'Europe (eu)', 'kr' => 'Korea (kr)', 'latam' => 'Latin America (latam)', 'br' => 'Brazil (br)'];
                                        $selected_region = $config['valorant']['region'] ?? 'ap';
                                        foreach ($regions as $key => $name): 
                                        ?>
                                            <option value="<?php echo $key; ?>" <?php echo $selected_region === $key ? 'selected' : ''; ?>><?php echo $name; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Manual Overrides -->
                            <div class="form-group" style="display: flex; align-items: center; justify-content: space-between; background: rgba(0, 240, 255, 0.03); padding: 12px 18px; border-radius: 6px; border: 1px solid rgba(0, 240, 255, 0.1); margin-bottom: 20px;">
                                <span class="form-label" style="margin-bottom: 0; color: var(--neon-cyan);">Override (Manual Mode)</span>
                                <label class="switch">
                                    <input type="checkbox" name="val_override" id="val_override" value="1" <?php echo !empty($config['valorant']['override_enabled']) ? 'checked' : ''; ?> onchange="toggleValorantFields()">
                                    <span class="slider"></span>
                                </label>
                            </div>

                            <div id="valorant-override-fields" style="<?php echo empty($config['valorant']['override_enabled']) ? 'display: none;' : ''; ?>">
                                <div class="form-group">
                                    <label class="form-label" for="val_rank">Current Rank</label>
                                    <input type="text" id="val_rank" name="val_rank" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['rank'] ?? 'Diamond 1'); ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="val_peak_rank">Peak Rank</label>
                                    <input type="text" id="val_peak_rank" name="val_peak_rank" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['peak_rank'] ?? 'Diamond 3'); ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="val_kd">K/D Ratio</label>
                                    <input type="text" id="val_kd" name="val_kd" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['kd'] ?? '0.94'); ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="val_headshot">Headshot %</label>
                                    <input type="text" id="val_headshot" name="val_headshot" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['headshot'] ?? '22.3%'); ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="val_winrate">Win Rate</label>
                                    <input type="text" id="val_winrate" name="val_winrate" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['winrate'] ?? '49.2%'); ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="val_clan">Clan / Team Name</label>
                                    <input type="text" id="val_clan" name="val_clan" class="form-input" value="<?php echo htmlspecialchars($config['valorant']['clan'] ?? 'NA'); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- System Specs Info Card -->
                        <div class="dashboard-card">
                            <div class="card-header-title">
                                <i class="fa-solid fa-server"></i> System Node
                            </div>
                            <ul class="sys-info">
                                <li class="sys-info-item">
                                    <span class="sys-info-label">Environment</span>
                                    <span class="sys-info-value">Production PHP</span>
                                </li>
                                <li class="sys-info-item">
                                    <span class="sys-info-label">Config Storage</span>
                                    <span class="sys-info-value">JSON File DB</span>
                                </li>
                                <li class="sys-info-item">
                                    <span class="sys-info-label">Link Sync Status</span>
                                    <span class="sys-info-value online">SYNCHRONIZED</span>
                                </li>
                                <li class="sys-info-item" style="display: block;">
                                    <div style="display: flex; justify-content: space-between; width: 100%;">
                                        <span class="sys-info-label">Valorant Tracker Sync</span>
                                        <span class="sys-info-value <?php echo $val_sync_class; ?>"><?php echo $val_sync_status; ?></span>
                                    </div>
                                    <?php if ($val_sync_status === "Blocked (Cloudflare 403)"): ?>
                                        <div style="font-size: 0.75rem; color: #ff5577; margin-top: 8px; line-height: 1.4; text-align: left; padding: 6px 10px; background: rgba(255, 85, 119, 0.08); border-radius: 4px; border: 1px solid rgba(255, 85, 119, 0.15);">
                                            <i class="fa-solid fa-circle-info" style="margin-right: 4px;"></i> 
                                            Auto-sync with Tracker.gg is blocked. Configure a free <strong>HenrikDev API Key</strong> or enable <strong>Manual Mode</strong> below to update.
                                        </div>
                                    <?php elseif ($val_sync_status === "API Error (Check Log)"): ?>
                                        <div style="font-size: 0.75rem; color: #ff5577; margin-top: 8px; line-height: 1.4; text-align: left; padding: 6px 10px; background: rgba(255, 85, 119, 0.08); border-radius: 4px; border: 1px solid rgba(255, 85, 119, 0.15);">
                                            <i class="fa-solid fa-circle-info" style="margin-right: 4px;"></i> 
                                            HenrikDev API request failed. Please check your API key, Riot ID, and Region below.
                                        </div>
                                    <?php elseif ($val_sync_status === "Synced via HenrikDev API"): ?>
                                        <div style="font-size: 0.75rem; color: var(--neon-cyan); margin-top: 8px; line-height: 1.4; text-align: left; padding: 6px 10px; background: rgba(0, 240, 255, 0.05); border-radius: 4px; border: 1px solid rgba(0, 240, 255, 0.15);">
                                            <i class="fa-solid fa-circle-check" style="margin-right: 4px;"></i> 
                                            Rank is automatically syncing from HenrikDev API. Other stats can be adjusted manually.
                                        </div>
                                    <?php elseif ($val_sync_status === "Manual Override Active"): ?>
                                        <div style="font-size: 0.75rem; color: var(--neon-cyan); margin-top: 8px; line-height: 1.4; text-align: left; padding: 6px 10px; background: rgba(0, 240, 255, 0.05); border-radius: 4px; border: 1px solid rgba(0, 240, 255, 0.15);">
                                            <i class="fa-solid fa-circle-check" style="margin-right: 4px;"></i> 
                                            Displaying custom stats specified in the override card below.
                                        </div>
                                    <?php endif; ?>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN (YOUTUBE VIDEOS CONFIG) -->
                    <div>
                        <div class="dashboard-card">
                            <div class="card-header-title">
                                <i class="fa-brands fa-youtube"></i> YouTube Clips Configuration
                            </div>
                            <p style="color: var(--text-dim); font-size: 0.85rem; margin-bottom: 25px; line-height: 1.4;">
                                You can configure up to 6 video clips. Paste full URLs (e.g. <code>https://www.youtube.com/watch?v=...</code>, <code>https://www.youtube.com/shorts/...</code> or live links). The portal will extract video stats automatically.
                            </p>

                            <div class="video-slots-container">
                                <?php for ($i = 0; $i < 6; $i++): 
                                    $video = isset($config['videos'][$i]) ? $config['videos'][$i] : ['url' => '', 'title' => '', 'desc' => '', 'tags' => []];
                                    $tags_str = implode(', ', $video['tags']);
                                    $active_title = !empty($video['title']) ? $video['title'] : 'Empty Video Slot';
                                ?>
                                    <!-- Video Slot Accordion -->
                                    <div class="video-accordion" id="accordion-<?php echo $i; ?>">
                                        <div class="accordion-header" onclick="toggleAccordion(<?php echo $i; ?>)">
                                            <div class="accordion-title">
                                                <span class="accordion-index"><?php echo $i + 1; ?></span>
                                                <span class="accordion-header-text" id="header-text-<?php echo $i; ?>"><?php echo htmlspecialchars($active_title); ?></span>
                                            </div>
                                            <span class="accordion-icon"><i class="fa-solid fa-chevron-down"></i></span>
                                        </div>
                                        <div class="accordion-content" id="content-<?php echo $i; ?>">
                                            <div class="accordion-body">
                                                <div class="form-group" style="display: flex; align-items: center; justify-content: space-between; background: rgba(0, 240, 255, 0.03); padding: 12px 18px; border-radius: 6px; border: 1px solid rgba(0, 240, 255, 0.1); margin-bottom: 20px;">
                                                    <span class="form-label" style="margin-bottom: 0; color: var(--neon-cyan);">Slot Status (ON / OFF)</span>
                                                    <label class="switch">
                                                        <input type="checkbox" name="video_active[<?php echo $i; ?>]" value="1" <?php echo (!isset($video['active']) || $video['active'] !== false) ? 'checked' : ''; ?>>
                                                        <span class="slider"></span>
                                                    </label>
                                                </div>

                                                <div class="form-group">
                                                    <label class="form-label">Video URL</label>
                                                    <input type="url" name="video_url[<?php echo $i; ?>]" class="form-input" placeholder="https://www.youtube.com/watch?v=..." value="<?php echo htmlspecialchars($video['url']); ?>" oninput="updateAccordionTitle(this, <?php echo $i; ?>)">
                                                </div>

                                                <div class="form-group">
                                                    <label class="form-label">Display Title (Leave blank to use YouTube title)</label>
                                                    <input type="text" name="video_title[<?php echo $i; ?>]" class="form-input" placeholder="e.g. MIRAGE CLUTCH IN OVERTIME! 🔥" value="<?php echo htmlspecialchars($video['title']); ?>" oninput="updateAccordionTitle(this, <?php echo $i; ?>)">
                                                </div>

                                                <div class="form-group">
                                                    <label class="form-label">Description (Leave blank to use YouTube description)</label>
                                                    <textarea name="video_desc[<?php echo $i; ?>]" class="form-input" rows="3" placeholder="Describe the gameplay highlights..." style="resize: vertical; min-height: 60px;"><?php echo htmlspecialchars($video['desc']); ?></textarea>
                                                </div>

                                                <div class="form-group" style="margin-bottom: 0;">
                                                    <label class="form-label">Tags (comma-separated)</label>
                                                    <input type="text" name="video_tags[<?php echo $i; ?>]" class="form-input" placeholder="Valorant, Diamond, Guide, Jett" value="<?php echo htmlspecialchars($tags_str); ?>">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>

                            <div class="action-bar">
                                <button type="submit" class="btn-save">
                                    <i class="fa-solid fa-cloud-arrow-up"></i> Deploy Configuration
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <script>
            // Simple accordion toggle logic
            function toggleAccordion(index) {
                const accordion = document.getElementById('accordion-' + index);
                const content = document.getElementById('content-' + index);
                const isActive = accordion.classList.contains('active');
                
                // Close all accordions first
                document.querySelectorAll('.video-accordion').forEach((el) => {
                    el.classList.remove('active');
                });
                document.querySelectorAll('.accordion-content').forEach((el) => {
                    el.style.maxHeight = null;
                });
                
                // If the clicked one wasn't active, open it
                if (!isActive) {
                    accordion.classList.add('active');
                    content.style.maxHeight = content.scrollHeight + "px";
                }
            }

            // Sync accordion display header text with input
            function updateAccordionTitle(input, index) {
                const titleInput = document.querySelector(`input[name="video_title[${index}]"]`);
                const urlInput = document.querySelector(`input[name="video_url[${index}]"]`);
                const headerText = document.getElementById('header-text-' + index);
                
                if (titleInput.value.trim() !== '') {
                    headerText.textContent = titleInput.value;
                } else if (urlInput.value.trim() !== '') {
                    headerText.textContent = urlInput.value;
                } else {
                    headerText.textContent = "Empty Video Slot";
                }
            }

            // Toggle visibility of manual Valorant overrides
            function toggleValorantFields() {
                const switchEl = document.getElementById('val_override');
                const fieldsEl = document.getElementById('valorant-override-fields');
                if (switchEl.checked) {
                    fieldsEl.style.display = 'block';
                } else {
                    fieldsEl.style.display = 'none';
                }
            }

            // Open the first accordion by default
            window.addEventListener('DOMContentLoaded', () => {
                toggleAccordion(0);
            });
        </script>
    <?php endif; ?>
</body>
</html>
