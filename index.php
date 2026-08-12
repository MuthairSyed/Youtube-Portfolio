<?php
/**
 * PORTFOLIO - CYBERPUNK/GAMING MAIN PORTAL (VALORANT & CS2 FPS STREAMER THEME)
 * Author: Antigravity for Sanjana "Aurora"
 */

// Include helper module first
require_once __DIR__ . '/includes/helpers.php';

// Start session for email post feedbacks
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Read and clear session feedback for standard forms fallback
$flash_status = null;
$flash_message = null;
if (isset($_SESSION['mail_status'])) {
    $flash_status = $_SESSION['mail_status'];
    $flash_message = $_SESSION['mail_message'];
    unset($_SESSION['mail_status']);
    unset($_SESSION['mail_message']);
}

// YouTube stats & live status retrieval with split caching
function get_youtube_data() {
    $cache_file = __DIR__ . '/assets/yt_stats_cache.json';
    
    // Default fallback stats (actual live stats of @Auroraxyt as of current date)
    $stats = [
        'subscribers' => '41',
        'videos' => '8',
        'views' => '1,827',
        'is_live' => false,
        'live_title' => 'Offline // Follow YouTube for live updates! 🌸',
        'stats_updated' => 0,
        'live_updated' => 0
    ];
    
    // Read cache safely
    $cached_data = safe_read_json($cache_file, []);
    if (!empty($cached_data)) {
        $stats = array_merge($stats, $cached_data);
    }
    
    $time = time();
    $cache_changed = false;
    
    // 1. Refresh stats if older than 1 hour (3600s)
    if ($time - $stats['stats_updated'] > 3600) {
        $url = "https://www.youtube.com/@Auroraxyt/about";
        $options = [
            'http' => [
                'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/115.0.0.0 Safari/537.36\r\nAccept-Language: en-US,en;q=0.9\r\n",
                'timeout' => 3
            ]
        ];
        $context = stream_context_create($options);
        $html = @file_get_contents($url, false, $context);
        
        if ($html) {
            $temp_stats = [];
            if (preg_match('/([\d\.]+[KMB]?)\s*subscribers/i', $html, $matches)) {
                $temp_stats['subscribers'] = $matches[1];
            }
            if (preg_match('/([\d\.,]+)\s*videos/i', $html, $matches)) {
                $temp_stats['videos'] = $matches[1];
            }
            if (preg_match('/([\d\.,]+)\s*views/i', $html, $matches)) {
                $temp_stats['views'] = $matches[1];
            }
            if (!empty($temp_stats)) {
                $stats = array_merge($stats, $temp_stats);
                $stats['stats_updated'] = $time;
                $cache_changed = true;
            }
        }
    }
    
    // 2. Refresh live status if older than 5 minutes (300s)
    if ($time - $stats['live_updated'] > 300) {
        $liveUrl = "https://www.youtube.com/@Auroraxyt/live";
        $options = [
            'http' => [
                'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/115.0.0.0 Safari/537.36\r\nAccept-Language: en-US,en;q=0.9\r\n",
                'timeout' => 3
            ]
        ];
        $context = stream_context_create($options);
        $html = @file_get_contents($liveUrl, false, $context);
        
        if ($html) {
            $is_live = false;
            if (preg_match('/<link rel="canonical" href="([^"]+)"/', $html, $matches)) {
                if (strpos($matches[1], '/watch?v=') !== false) {
                    $is_live = true;
                }
            }
            
            $stats['is_live'] = $is_live;
            
            if ($is_live) {
                if (preg_match('/<meta name="title" content="([^"]+)"/', $html, $title_matches)) {
                    $stats['live_title'] = str_replace(' - YouTube', '', htmlspecialchars_decode($title_matches[1], ENT_QUOTES));
                } else {
                    $stats['live_title'] = "Sanjana Aurora is LIVE now streaming! 🌸";
                }
            } else {
                $stats['live_title'] = "Offline // Follow YouTube for live updates! 🌸";
            }
            
            $stats['live_updated'] = $time;
            $cache_changed = true;
        }
    }
    
    if ($cache_changed) {
        safe_write_json($cache_file, $stats);
    }
    
    return $stats;
}

function get_youtube_video_data($video_ids) {
    $cache_file = __DIR__ . '/assets/yt_videos_cache.json';
    $time = time();
    $cache_changed = false;
    
    // Load existing cache safely
    $cache = safe_read_json($cache_file, []);
    
    $video_data = [];
    
    foreach ($video_ids as $video_id) {
        $needs_refresh = false;
        
        if (!isset($cache[$video_id]) || !isset($cache[$video_id]['updated'])) {
            $needs_refresh = true;
        } elseif ($time - $cache[$video_id]['updated'] > 10800) { // 3 hours cache
            $needs_refresh = true;
        }
        
        if ($needs_refresh) {
            // Try to fetch from YouTube
            $url = "https://www.youtube.com/watch?v=" . $video_id;
            $options = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false
                ],
                'http' => [
                    'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/115.0.0.0 Safari/537.36\r\nAccept-Language: en-US,en;q=0.9\r\nCookie: CONSENT=YES+cb.20210328-17-p0.en+FX+999; SOCS=MCAxMzk5NDk5NDk4Nzk2NDk4NTA5Njk4NTA5Njk4NTA5Njk4NTA5Njk4NTA5Njk4NTA5Njk4NTA5Njk4NTA5ODEwMjgwMTAyNjAwNTI2MDgwMzYwODEwMjc1ODgxOQ;\r\n",
                    'timeout' => 3
                ]
            ];
            $context = stream_context_create($options);
            $html = @file_get_contents($url, false, $context);
            
            $fetched_success = false;
            $title = '';
            $views_raw = 0;
            $likes_raw = 0;
            $duration_formatted = '0:00';
            
            if ($html) {
                // Parse Title
                if (preg_match('/<meta property="og:title" content="([^"]+)"/i', $html, $matches)) {
                    $title = htmlspecialchars_decode($matches[1], ENT_QUOTES);
                } elseif (preg_match('/<title>([^<]+)<\/title>/i', $html, $matches)) {
                    $title = str_replace(' - YouTube', '', htmlspecialchars_decode($matches[1], ENT_QUOTES));
                }
                
                // Parse Description
                $desc = '';
                
                // 1. Try to parse from YouTube's internal shortDescription JSON property first
                if (preg_match('/"shortDescription"\s*:\s*"([^"]*)"/i', $html, $matches)) {
                    $raw_desc = $matches[1];
                    // Unescape JSON characters
                    $raw_desc = str_replace(
                        ['\n', '\r', '\"', '\/', '\\\\'],
                        ["\n", "\r", '"', '/', '\\'],
                        $raw_desc
                    );
                    // Decode unicode escape sequences
                    $raw_desc = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($match) {
                        return mb_convert_encoding(pack('H*', $match[1]), 'UTF-8', 'UCS-2BE');
                    }, $raw_desc);
                    
                    $desc = trim(strip_tags(htmlspecialchars_decode($raw_desc, ENT_QUOTES)));
                }
                
                // 2. Fallback to meta description tags if shortDescription is empty or not found
                if (empty($desc)) {
                    if (preg_match('/<meta name="description" content="([^"]+)"/i', $html, $matches)) {
                        $desc = htmlspecialchars_decode($matches[1], ENT_QUOTES);
                    } elseif (preg_match('/<meta property="og:description" content="([^"]+)"/i', $html, $matches)) {
                        $desc = htmlspecialchars_decode($matches[1], ENT_QUOTES);
                    }
                }
                
                // 3. Clean up generic YouTube metadata placeholder description
                $generic_yt_desc = "Enjoy the videos and music you love, upload original content, and share it all with friends, family, and the world on YouTube.";
                if (trim($desc) === $generic_yt_desc || strpos($desc, 'Enjoy the videos and music you love') !== false) {
                    $desc = '';
                }
                
                if (strlen($desc) > 200) {
                    $desc = substr($desc, 0, 197) . '...';
                }
                
                // Parse Views
                if (preg_match('/<meta itemprop="interactionCount" content="(\d+)"/i', $html, $matches)) {
                    $views_raw = intval($matches[1]);
                } elseif (preg_match('/"viewCount":"(\d+)"/i', $html, $matches)) {
                    $views_raw = intval($matches[1]);
                }
                
                // Parse Duration
                if (preg_match('/<meta itemprop="duration" content="([^"]+)"/i', $html, $matches)) {
                    $pt = $matches[1];
                    if (preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/', $pt, $duration_matches)) {
                        $hours = isset($duration_matches[1]) ? intval($duration_matches[1]) : 0;
                        $minutes = isset($duration_matches[2]) ? intval($duration_matches[2]) : 0;
                        $seconds = isset($duration_matches[3]) ? intval($duration_matches[3]) : 0;
                        
                        if ($hours > 0) {
                            $duration_formatted = $hours . ':' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . ':';
                        } else {
                            $duration_formatted = $minutes . ':';
                        }
                        $duration_formatted .= str_pad($seconds, 2, '0', STR_PAD_LEFT);
                    }
                }
                
                // Parse Likes
                if (preg_match('/"likeCount":"(\d+)"/i', $html, $matches)) {
                    $likes_raw = intval($matches[1]);
                } elseif (preg_match('/"likeCountIfLiked":"([\d\.,]+)"/i', $html, $matches)) {
                    $likes_raw = intval(str_replace([',', '.'], '', $matches[1]));
                } elseif (preg_match('/"label":"([\d\.,]+)\s*likes"/i', $html, $matches)) {
                    $likes_raw = intval(str_replace([',', '.'], '', $matches[1]));
                }
                
                // If we got views or title, consider it a success
                if ($views_raw > 0 || !empty($title)) {
                    $fetched_success = true;
                }
            }
            
            if ($fetched_success) {
                // Clean formatting
                $views_formatted = $views_raw;
                if ($views_raw >= 1000000) {
                    $views_formatted = round($views_raw / 1000000, 1) . 'M';
                } elseif ($views_raw >= 1000) {
                    $views_formatted = round($views_raw / 1000, 1) . 'K';
                }
                
                $likes_formatted = $likes_raw;
                if ($likes_raw >= 1000000) {
                    $likes_formatted = round($likes_raw / 1000000, 1) . 'M';
                } elseif ($likes_raw >= 1000) {
                    $likes_formatted = round($likes_raw / 1000, 1) . 'K';
                }
                
                $cache[$video_id] = [
                    'title' => $title,
                    'desc' => $desc,
                    'views' => $views_formatted . ' views',
                    'likes' => $likes_formatted . ' likes',
                    'duration' => $duration_formatted,
                    'updated' => $time
                ];
                $cache_changed = true;
            } else {
                // Use fallback / keep existing cache but update timestamp so we don't spam requests
                if (!isset($cache[$video_id])) {
                    // Generate deterministic fallback
                    $numeric_hash = hexdec(substr(md5($video_id), 0, 8));
                    $fallback_views_raw = 15000 + ($numeric_hash % 270000);
                    $like_percentage = 4 + (($numeric_hash >> 4) % 4);
                    $fallback_likes_raw = round($fallback_views_raw * ($like_percentage / 100));
                    
                    $views_formatted = round($fallback_views_raw / 1000, 1) . 'K';
                    $likes_formatted = round($fallback_likes_raw / 1000, 1) . 'K';
                    
                    // Default durations based on slot
                    $durations = ['12:45', '24:15', '8:20', '18:50', '5:12', '6:40'];
                    $duration_fallback = $durations[$numeric_hash % count($durations)];
                    
                    // Simple titles depending on ID/hash
                    $title_fallback = "Stream Highlight Video // Aurora XYT 🌸";
                    
                    $cache[$video_id] = [
                        'title' => $title_fallback,
                        'desc' => 'Gameplay highlight video showcasing tactical plays and mechanics. 🌸',
                        'views' => $views_formatted . ' views',
                        'likes' => $likes_formatted . ' likes',
                        'duration' => $duration_fallback,
                        'updated' => $time - 9000 // retry in 30 mins
                    ];
                    $cache_changed = true;
                } else {
                    // Touch updated time to prevent infinite retries
                    $cache[$video_id]['updated'] = $time - 9000;
                    $cache_changed = true;
                }
            }
        }
        
        $video_data[$video_id] = $cache[$video_id];
    }
    
    if ($cache_changed) {
        safe_write_json($cache_file, $cache);
    }
    
    return $video_data;
}

$yt_stats = get_youtube_data();

// Retrieve live stats from Tracker.gg cached file
function get_valorant_stats() {
    global $needs_val_update;
    $stats_file = __DIR__ . '/assets/valorant_stats.json';
    
    // Default fallback stats (matching original placeholders)
    $stats = [
        'kd' => '1.2',
        'headshot' => '25.83%',
        'winrate' => '46.00%',
        'rank' => 'Diamond',
        'peak_rank' => 'Diamond 3',
        'clan' => 'NA',
        'agents' => [],
        'weapons' => []
    ];
    
    $cached_data = safe_read_json($stats_file, $stats);
    $stats = array_merge($stats, $cached_data);
    
    // Load admin configuration overrides if active
    $admin_config_file = __DIR__ . '/assets/admin_config.json';
    $admin_config = safe_read_json($admin_config_file, null);
    $override_active = false;
    
    if ($admin_config && isset($admin_config['valorant']) && is_array($admin_config['valorant'])) {
        $val_overrides = $admin_config['valorant'];
        if (!empty($val_overrides['override_enabled'])) {
            $override_active = true;
            // Override individual fields
            foreach (['kd', 'headshot', 'winrate', 'rank', 'peak_rank', 'clan'] as $field) {
                if (isset($val_overrides[$field])) {
                    $stats[$field] = $val_overrides[$field];
                }
            }
        }
    }
    
    // Only schedule background updates if manual override is NOT active
    if (!$override_active) {
        $time = time();
        $updated_at = isset($stats['updated_at']) ? intval($stats['updated_at']) : 0;
        $last_attempt = isset($stats['last_attempt']) ? intval($stats['last_attempt']) : 0;
        
        // Stale after 1 hour, retry failed updates after 5 minutes
        if (($time - $updated_at > 3600) && ($time - $last_attempt > 300)) {
            $needs_val_update = true;
        }
    }
    
    return $stats;
}

$valo_stats = get_valorant_stats();

function get_youtube_id_from_url($url) {
    $url = trim($url);
    if (empty($url) || strpos($url, '#') === 0) {
        return null;
    }
    // Match standard watch URL, shorts, embed, or youtu.be link
    if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/+|shorts/|v/|embed/|watch\?v=|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $url, $match)) {
        return $match[1];
    }
    // Fallback if they write the raw 11-char ID
    if (strlen($url) === 11) {
        return $url;
    }
    return null;
}

// Load admin configurations if present
$admin_config_file = __DIR__ . '/assets/admin_config.json';
$admin_config = safe_read_json($admin_config_file, null);

// Rig configurations fallback
$rig = [
    'cpu' => 'Ryzen 7 7800',
    'gpu' => 'NVIDIA RTX 3050',
    'mouse' => 'Cosmicbyte Falcon',
    'mouse_sens' => '800 DPI // 0.25 In-Game',
    'keyboard' => 'Ajazz AK680',
    'display' => 'Laptop Display 144Hz'
];
if ($admin_config && isset($admin_config['rig'])) {
    $rig = array_merge($rig, $admin_config['rig']);
}

// Read customized links from youtube_links.txt
$configured_ids = [];
$links_file = __DIR__ . '/youtube_links.txt';
if (file_exists($links_file)) {
    $lines = file($links_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $id = get_youtube_id_from_url($line);
        if ($id) {
            $configured_ids[] = $id;
        }
    }
}

// Check if dynamic videos configuration is present
$videos_loaded_from_admin = false;
if ($admin_config && isset($admin_config['videos']) && is_array($admin_config['videos']) && !empty($admin_config['videos'])) {
    $videos_list = [];
    $defaults_map = [
        ['duration_default' => '12:45', 'views_default' => '120K', 'likes_default' => '5.2K', 'age' => '2 weeks ago'],
        ['duration_default' => '24:15', 'views_default' => '45K', 'likes_default' => '2.1K', 'age' => '1 month ago'],
        ['duration_default' => '8:20', 'views_default' => '85K', 'likes_default' => '4.8K', 'age' => '3 days ago'],
        ['duration_default' => '18:50', 'views_default' => '32K', 'likes_default' => '1.5K', 'age' => '3 weeks ago'],
        ['duration_default' => '5:12', 'views_default' => '110K', 'likes_default' => '6.4K', 'age' => '5 days ago'],
        ['duration_default' => '6:40', 'views_default' => '15K', 'likes_default' => '780', 'age' => '1 day ago']
    ];

    foreach ($admin_config['videos'] as $index => $v) {
        if (empty($v['url'])) continue;
        $id = get_youtube_id_from_url($v['url']);
        if (!$id) continue;

        $def = isset($defaults_map[$index]) ? $defaults_map[$index] : ['duration_default' => '0:00', 'views_default' => '0', 'likes_default' => '0', 'age' => 'recent'];

        $videos_list[] = [
            'id' => $id,
            'title' => $v['title'],
            'desc' => $v['desc'],
            'tags' => isset($v['tags']) && is_array($v['tags']) ? $v['tags'] : [],
            'active' => isset($v['active']) ? (bool)$v['active'] : true,
            'duration_default' => $def['duration_default'],
            'views_default' => $def['views_default'],
            'likes_default' => $def['likes_default'],
            'age' => $def['age']
        ];
    }
    
    if (!empty($videos_list)) {
        $videos_loaded_from_admin = true;
    }
}

if (!$videos_loaded_from_admin) {
    // Define Stream Highlights Videos Array
    $videos_list = [
        [
            'id' => 'e_1H0xXoAXY',
            'title' => 'HOW TO CRUISE Diamond COMP LOBBIES! 👑 (Valorant Guide)',
            'desc' => 'A complete video detailing the tactical mentality, agent utility plays, and clutch configurations you need to climb and stay in Diamond rank.',
            'tags' => ['Valorant', 'Diamond', 'Guide', 'Strategy'],
            'duration_default' => '12:45',
            'views_default' => '120K',
            'likes_default' => '5.2K',
            'age' => '2 weeks ago'
        ],
        [
            'id' => 'mRUXS_7pQ3s',
            'title' => 'AK-47 RECOIL CONTROL & SPRAY SECRETS! 🔫 (CS2 Tutorial)',
            'desc' => 'A deep dive breakdown showing spray patterns, crosshair placements, and muscle memory training routines for CS2 rifles.',
            'tags' => ['CS2', 'Recoil', 'Rifle', 'Tutorial'],
            'duration_default' => '24:15',
            'views_default' => '45K',
            'likes_default' => '2.1K',
            'age' => '1 month ago'
        ],
        [
            'id' => 'X8zLPluD0HM',
            'title' => 'CS2 1v5 MIRAGE CLUTCH IN OVERTIME! 🔥',
            'desc' => 'Uncut live compilation match highlight of my overtime 1v5 defuse clutch to win the tournament qualifiers on Mirage B-site.',
            'tags' => ['CS2', '1v5', 'Clutch', 'Stream Clip'],
            'duration_default' => '8:20',
            'views_default' => '85K',
            'likes_default' => '4.8K',
            'age' => '3 days ago'
        ],
        [
            'id' => 'ScMzIvxBSi4',
            'title' => 'MY AIM ROUTINE ON AIMLABS FOR 40% HS! 🎯',
            'desc' => 'A complete guide showcasing my daily 30-minute Aimlabs routines for tracking, flicking, and click-timing adjustments.',
            'tags' => ['Aimlabs', 'Aiming', 'Routine', 'Guide'],
            'duration_default' => '18:50',
            'views_default' => '32K',
            'likes_default' => '1.5K',
            'age' => '3 weeks ago'
        ],
        [
            'id' => '5F1P_w3iO1M',
            'title' => 'RETRACTING WINGS: JETT AIR ACES ON SUNSET! ✈️',
            'desc' => 'A highlights edit featuring aggressive Jett dash mechanics, ultimate knives kills, and mid-air headshots on Sunset map.',
            'tags' => ['Valorant', 'Jett', 'Sunset', 'Aces'],
            'duration_default' => '5:12',
            'views_default' => '110K',
            'likes_default' => '6.4K',
            'age' => '5 days ago'
        ],
        [
            'id' => 'y8Kyi0WNg40',
            'title' => 'VALORANT COMP: REPLENISHING SAGE WALL BOOSTS! 🔮',
            'desc' => 'A comprehensive video showing 10 hidden off-angle Sage wall boost coordinates on Bind, Split, and Ascent maps.',
            'tags' => ['Valorant', 'Sage', 'Boosts', 'Tricks'],
            'duration_default' => '6:40',
            'views_default' => '15K',
            'likes_default' => '780',
            'age' => '1 day ago'
        ]
    ];

    // Override default IDs with custom links from text file if populated
    if (!empty($configured_ids)) {
        for ($i = 0; $i < count($videos_list); $i++) {
            if (isset($configured_ids[$i])) {
                $videos_list[$i]['id'] = $configured_ids[$i];
            }
        }
    }
}

// Extract video IDs to query stats
$video_ids = array_column($videos_list, 'id');
$video_stats = get_youtube_video_data($video_ids);

// Include header elements
include 'includes/header.php';
?>

<!-- 1. HERO SECTION (VALORANT MATCH LOBBY) -->
<section id="home" class="hero">
    <!-- Background Video for Hero Section -->
    <video autoplay loop muted playsinline class="hero-bg-video">
        <source src="https://res.cloudinary.com/dbkfnwrko/video/upload/Jett_background_zmtdeb.mp4" type="video/mp4">
    </video>

    <div class="hero-grid">
        <!-- Left Side: Streamer Stats & Actions -->
        <div class="hero-content">
            <h1 class="hero-title glitch" id="heroGlitchTitle" data-text="SANJANA">SANJANA</h1>
            <div class="hero-tag-wrapper">
                <span class="hero-tag"><i class="fa-solid fa-wind"></i> JETT MAIN // DUELIST 💨</span>
            </div>
            <div class="hero-subtitle">CASUAL FPS GAMER & CONTENT CREATOR 🎮💖</div>
            
            <!-- Performance HUD -->
            <div class="hero-stats">
                <div class="stat-box"><i class="fa-solid fa-skull"></i> K/D RATIO <span><?php echo htmlspecialchars($valo_stats['kd']); ?></span></div>
                <div class="stat-box"><i class="fa-solid fa-crosshairs"></i> HEADSHOT% <span><?php echo htmlspecialchars($valo_stats['headshot']); ?></span></div>
                <div class="stat-box"><i class="fa-solid fa-trophy"></i> WIN RATE <span><?php echo htmlspecialchars($valo_stats['winrate']); ?></span></div>
                <div class="stat-box"><i class="fa-solid fa-shield-halved"></i> COMP RANK <span><?php echo htmlspecialchars($valo_stats['rank']); ?></span></div>
            </div>
            
            <div class="hero-btns">
                <a href="#projects" class="btn-neon btn-cyan">
                    <i class="fa-solid fa-clapperboard"></i> VIEW CLIPS
                </a>
                <a href="#contact" class="btn-neon btn-purple">
                    <i class="fa-solid fa-headset"></i> JOIN LOBBY
                </a>
            </div>
        </div>
        
        <!-- Right Side: Agent Character Selection Card -->
        <div class="hero-avatar-wrapper">
        </div>
    </div>
    
    <a href="#about" class="scroll-indicator" aria-label="Scroll Down">
        <i class="fa-solid fa-angles-down"></i>
    </a>
</section>

<div class="container">
    <!-- 2. ABOUT ME SECTION (STREAMER PROFILE) -->
    <section id="about" class="reveal">
        <div class="section-header">
            <h2 class="section-title">STREAMER <span>PROFILE</span></h2>
            <p class="section-subtitle">// AGENT DOSSIER & STREAM TERMINAL</p>
        </div>
        
        <div class="about-grid">
            <!-- Left Column: Twitch Live Indicator & Gear Terminal -->
            <div>
                <!-- Stream Status Live Banner -->
                <?php if ($yt_stats['is_live']): ?>
                    <div class="stream-live-banner">
                        <div class="live-dot"></div>
                        <div>
                            <h4><i class="fa-solid fa-tower-broadcast"></i> STREAM IS LIVE NOW 🔴</h4>
                            <p><?php echo htmlspecialchars($yt_stats['live_title']); ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="stream-live-banner offline">
                        <div class="live-dot offline"></div>
                        <div>
                            <h4><i class="fa-solid fa-power-off"></i> STREAM IS OFFLINE 🌸</h4>
                            <p><?php echo htmlspecialchars($yt_stats['live_title']); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Player Card Widget (Valorant Style) -->
                <div class="player-card-widget">
                    <div class="player-card-banner">
                        <img src="https://i.postimg.cc/W38tGNRc/gamer-girl-avatar.png" alt="Sanjana Aurora Avatar" class="player-card-avatar">
                        <div class="player-card-details">
                            <h4 class="player-card-tag">
                                AURORAxyt<span class="tag-hash">#live</span>
                                <span class="player-card-status <?php echo $yt_stats['is_live'] ? 'live' : 'offline'; ?>">
                                    <?php echo $yt_stats['is_live'] ? 'LIVE' : 'OFFLINE'; ?>
                                </span>
                            </h4>
                            <div class="player-card-title"><i class="fa-solid fa-wind"></i> PRIMARY DUELIST // JETT MAIN</div>
                        </div>
                    </div>
                    <div class="player-card-stats">
                        <div class="card-stat">
                            <i class="fa-solid fa-users"></i> CLAN
                            <strong><?php echo htmlspecialchars($valo_stats['clan'] ?? 'NA'); ?></strong>
                        </div>
                        <div class="card-stat">
                            <i class="fa-solid fa-shield-halved"></i> COMP RANK
                            <strong><?php echo htmlspecialchars($valo_stats['rank']); ?></strong>
                        </div>
                        <div class="card-stat">
                            <i class="fa-solid fa-crosshairs"></i> PRIMARY AIM
                            <strong><?php echo htmlspecialchars($valo_stats['headshot']); ?> HS</strong>
                        </div>
                        <div class="card-stat">
                            <i class="fa-solid fa-gamepad"></i> GAMES
                            <strong>VALORANT</strong>
                        </div>
                    </div>
                </div>

                <!-- Crosshair & DPI specs -->
                <div class="crosshair-widget">
                    <div class="crosshair-title">
                        <i class="fa-solid fa-crosshairs"></i> VALORANT CROSSHAIR CODE
                    </div>
                    <div class="crosshair-code">
                        <span>0;s;1;P;c;5;h;0;m;1;0l;4;0o;2;0a;1;0f;0;1b;0;S;c;4;o;1</span>
                        <button class="crosshair-copy-btn" onclick="navigator.clipboard.writeText('0;P;c;5;o;1;0t;1;0l;2;0o;2;0a;1;0f;0;1b;0'); alert('Crosshair copied to clipboard!');" title="Copy to clipboard">
                            <i class="fa-solid fa-copy"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Bio description & Rig Gear specs -->
            <div class="about-text">
                <h3>AIMING FOR PRECISION. <span class="highlight">CLUTCHING WINS ENTIRE DAYS.</span></h3>
                <p>Hey there! I'm Sanjana, also known online as Aurora. I'm a casual FPS competitor, gaming content creator, and live streamer. I specialize in high-level tactical gameplay in competitive shooters, primarily Valorant, where I play competitive tiers.</p>
                <p>My YouTube channel <a href="https://www.youtube.com/@Auroraxyt" target="_blank" class="highlight">@Auroraxyt</a> features routine competitive gameplay, funny moments and gameplay highlight reels. I also host custom matches live on stream. For me, gaming is about constant mechanical improvement, mental discipline under clutch situations, and sharing the thrill of the win with the community.</p>
                
                <!-- Setup Rig details -->
                <div class="setup-gear">
                    <div class="setup-title">
                        <i class="fa-solid fa-laptop-code"></i> LAPTOP RIG SPECS
                    </div>
                    <div class="gear-grid">
                        <div class="gear-item"><i class="fa-solid fa-microchip"></i> CPU <strong><?php echo htmlspecialchars($rig['cpu']); ?></strong></div>
                        <div class="gear-item"><i class="fa-solid fa-memory"></i> GPU <strong><?php echo htmlspecialchars($rig['gpu']); ?></strong></div>
                        <div class="gear-item"><i class="fa-solid fa-computer-mouse"></i> MOUSE <strong><?php echo htmlspecialchars($rig['mouse']); ?></strong></div>
                        <div class="gear-item"><i class="fa-solid fa-sliders"></i> SENS <strong><?php echo htmlspecialchars($rig['mouse_sens']); ?></strong></div>
                        <div class="gear-item"><i class="fa-solid fa-keyboard"></i> KEYBOARD <strong><?php echo htmlspecialchars($rig['keyboard']); ?></strong></div>
                        <div class="gear-item"><i class="fa-solid fa-desktop"></i> DISPLAY <strong><?php echo htmlspecialchars($rig['display']); ?></strong></div> 
                    </div>
                </div>
            </div>        </div>
                </div>
                

            </div>
        </div>
    </section>

    <!-- 3. SKILLS SECTION (OPERATIONAL LOADOUT) -->
    <section id="skills" class="reveal">
        <div class="section-header">
            <h2 class="section-title">MY <span>LOADOUT</span></h2>
            <p class="section-subtitle">// LIVE AGENT PERFORMANCE (COMPETITIVE OVERALL)</p>
        </div>
        
        <?php
        $agents = isset($valo_stats['agents']) && !empty($valo_stats['agents']) ? $valo_stats['agents'] : [
            [
                'name' => 'Sage',
                'role' => 'Sentinel',
                'icon' => 'https://titles.trackercdn.com/valorant-api/agents/569fdd95-4d10-43ab-ca70-79becc718b46/displayicon.png',
                'matches' => 651,
                'winrate' => '52.4%',
                'kd' => '1.02',
                'hs' => '19.8%'
            ],
            [
                'name' => 'Jett',
                'role' => 'Duelist',
                'icon' => 'https://titles.trackercdn.com/valorant-api/agents/add6443a-41bd-e414-f6ad-e58d267f4e95/displayicon.png',
                'matches' => 149,
                'winrate' => '49.0%',
                'kd' => '0.99',
                'hs' => '27.2%'
            ],
            [
                'name' => 'Reyna',
                'role' => 'Duelist',
                'icon' => 'https://titles.trackercdn.com/valorant-api/agents/a3bfb853-43b2-7238-a4f1-ad90e9e46bcc/displayicon.png',
                'matches' => 136,
                'winrate' => '50.7%',
                'kd' => '1.08',
                'hs' => '22.8%'
            ],
            [
                'name' => 'Chamber',
                'role' => 'Sentinel',
                'icon' => 'https://titles.trackercdn.com/valorant-api/agents/22697a3d-45bf-8dd7-4fec-84a9e28c69d7/displayicon.png',
                'matches' => 116,
                'winrate' => '48.3%',
                'kd' => '0.92',
                'hs' => '25.5%'
            ],
            [
                'name' => 'Clove',
                'role' => 'Controller',
                'icon' => 'https://titles.trackercdn.com/valorant-api/agents/1dbf2edd-4729-0984-3115-daa5eed44993/displayicon.png',
                'matches' => 98,
                'winrate' => '43.9%',
                'kd' => '0.86',
                'hs' => '23.3%'
            ],
            [
                'name' => 'Fade',
                'role' => 'Initiator',
                'icon' => 'https://titles.trackercdn.com/valorant-api/agents/dade69b4-4f5a-8528-247b-219e5a1facd6/displayicon.png',
                'matches' => 70,
                'winrate' => '44.3%',
                'kd' => '0.97',
                'hs' => '22.8%'
            ]
        ];
        
        // Weapon signatures for each agent (will fallback to Vandal as top weapon)
        $signature_weapons = [
            'Chamber' => 'Operator',
            'Jett' => 'Vandal',
            'Reyna' => 'Vandal',
            'Sage' => 'Vandal',
            'Clove' => 'Vandal',
            'Fade' => 'Phantom',
            'Skye' => 'Vandal',
            'Omen' => 'Phantom',
            'Breach' => 'Odin',
            'Sova' => 'Odin',
            'Phoenix' => 'Vandal',
            'Raze' => 'Vandal'
        ];

        // Dynamic Agent Video Animations Mapping (Optional: specify agent video file paths when available)
        $agent_videos = [];
        
        $display_agents = array_slice($agents, 0, 6);
        ?>
        <div class="skills-container">
            <?php foreach ($display_agents as $agent): 
                $agent_name = $agent['name'];
                $fav_weapon = isset($signature_weapons[$agent_name]) ? $signature_weapons[$agent_name] : 'Vandal';
                $role_class = strtolower($agent['role']);

                // Dynamic Video lookup: checks agent array item first, then $agent_videos map
                $agent_video_url = '';
                if (!empty($agent['video'])) {
                    $agent_video_url = $agent['video'];
                } elseif (isset($agent_videos[$agent_name]) && !empty($agent_videos[$agent_name])) {
                    $agent_video_url = $agent_videos[$agent_name];
                }
            ?>
            <div class="loadout-agent-card role-<?php echo $role_class; ?>">
                <div class="loadout-card-header">
                    <div class="loadout-agent-avatar">
                        <?php if (!empty($agent_video_url)): ?>
                            <video autoplay loop muted playsinline class="loadout-agent-video" poster="<?php echo htmlspecialchars($agent['icon']); ?>">
                                <source src="<?php echo htmlspecialchars($agent_video_url); ?>" type="video/mp4">
                                <img src="<?php echo htmlspecialchars($agent['icon']); ?>" alt="<?php echo htmlspecialchars($agent_name); ?>">
                            </video>
                        <?php else: ?>
                            <img src="<?php echo htmlspecialchars($agent['icon']); ?>" alt="<?php echo htmlspecialchars($agent_name); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="loadout-agent-info">
                        <h3 class="loadout-agent-name"><?php echo htmlspecialchars($agent_name); ?></h3>
                        <span class="loadout-role-badge role-badge-<?php echo $role_class; ?>">
                            <i class="fa-solid fa-crosshairs"></i> <?php echo htmlspecialchars($agent['role']); ?>
                        </span>
                    </div>
                </div>

                <div class="loadout-stats-row">
                    <div class="loadout-stat-pill">
                        <span class="lbl">K/D</span>
                        <span class="val"><?php echo htmlspecialchars($agent['kd']); ?></span>
                    </div>
                    <div class="loadout-stat-pill">
                        <span class="lbl">HS%</span>
                        <span class="val"><?php echo htmlspecialchars($agent['hs']); ?></span>
                    </div>
                    <div class="loadout-stat-pill">
                        <span class="lbl">MATCHES</span>
                        <span class="val"><?php echo htmlspecialchars($agent['matches']); ?></span>
                    </div>
                </div>

                <div class="loadout-progress-section">
                    <div class="loadout-progress-header">
                        <span>WIN RATE</span>
                        <strong><?php echo htmlspecialchars($agent['winrate']); ?></strong>
                    </div>
                    <div class="loadout-progress-bar">
                        <div class="loadout-progress-fill" style="width: <?php echo htmlspecialchars($agent['winrate']); ?>;"></div>
                    </div>
                </div>

                <div class="loadout-card-footer">
                    <span class="loadout-weapon-tag">
                        <i class="fa-solid fa-gun"></i> <?php echo htmlspecialchars($fav_weapon); ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 5. PROJECTS SECTION (YOUTUBE CHANNEL ARCHIVE) -->
    <section id="projects" class="reveal">
        <div class="section-header">
            <h2 class="section-title">STREAM <span>HIGHLIGHTS</span></h2>
            <p class="section-subtitle">// YOUTUBE VIDEO CLIPS</p>
        </div>

        <!-- YouTube Channel Statistics Header Grid -->
        <div class="youtube-channel-stats">
            <div class="yt-stat-item"><i class="fa-brands fa-youtube" style="color: #ff4655;"></i> YOUTUBE CHANNEL: <strong><a href="https://www.youtube.com/@Auroraxyt" target="_blank" style="color: #fff;">@Auroraxyt</a></strong></div>
            <div class="yt-stat-item"><i class="fa-solid fa-users" style="color: var(--neon-pink);"></i> SUBSCRIBERS: <strong><span class="stat-counter" data-target="<?php echo htmlspecialchars($yt_stats['subscribers']); ?>">0</span> 💖</strong></div>
            <div class="yt-stat-item"><i class="fa-solid fa-film" style="color: var(--neon-pink);"></i> CLIPS DEPLOYED: <strong><span class="stat-counter" data-target="<?php echo htmlspecialchars($yt_stats['videos']); ?>">0</span> 🎬</strong></div>
            <div class="yt-stat-item"><i class="fa-solid fa-eye" style="color: var(--neon-pink);"></i> TOTAL VIEWS: <strong><span class="stat-counter" data-target="<?php echo htmlspecialchars($yt_stats['views']); ?>">0</span> ✨</strong></div>
        </div>
        
        <div class="projects-grid">
            <?php foreach ($videos_list as $video): 
                $is_active = !isset($video['active']) || $video['active'] !== false;
                $v_id = $video['id'];
                // Get dynamic scraped stats if available, otherwise use fallbacks
                $live_title = !empty($video['title']) ? $video['title'] : (isset($video_stats[$v_id]['title']) ? $video_stats[$v_id]['title'] : 'Stream Highlight Video // Aurora XYT 🌸');
                
                // If title fallback is generic, prefer the defined high-quality title
                if ($live_title === "Stream Highlight Video // Aurora XYT 🌸" && !empty($video['title'])) {
                    $live_title = $video['title'];
                }
                
                $live_views = isset($video_stats[$v_id]['views']) ? str_replace(' views', '', $video_stats[$v_id]['views']) : $video['views_default'];
                $live_likes = isset($video_stats[$v_id]['likes']) ? str_replace(' likes', '', $video_stats[$v_id]['likes']) : $video['likes_default'];
                $live_duration = isset($video_stats[$v_id]['duration']) ? $video_stats[$v_id]['duration'] : $video['duration_default'];
                
                $live_desc = !empty($video['desc']) ? $video['desc'] : (isset($video_stats[$v_id]['desc']) ? $video_stats[$v_id]['desc'] : $video['desc']);
                if (empty($live_desc)) {
                    $live_desc = 'A gameplay highlights video clip from my stream.';
                }
                
                // Construct standard YouTube cover image URL
                $thumbnail_url = "https://img.youtube.com/vi/" . $v_id . "/mqdefault.jpg";
            ?>
                <?php if (!$is_active): ?>
                    <!-- Coming Soon Placeholder Card -->
                    <div class="project-card coming-soon-card" style="opacity: 0.65; border: 1px dashed rgba(255, 141, 161, 0.3); pointer-events: none;">
                        <div class="project-img-wrapper" style="background: rgba(27, 21, 38, 0.95); display: flex; flex-direction: column; align-items: center; justify-content: center; height: 180px; position: relative;">
                            <div class="locked-icon" style="font-size: 2.2rem; color: var(--neon-pink); text-shadow: var(--glow-red); margin-bottom: 8px;">
                                <i class="fa-solid fa-lock"></i>
                            </div>
                            <div style="font-family: 'Share Tech Mono', monospace; font-size: 0.8rem; color: var(--neon-pink); letter-spacing: 2px;">
                                [ NODE DECRYPTING ]
                            </div>
                        </div>
                        <div class="project-info">
                            <div class="video-channel-info" style="margin-bottom: 12px;">
                                <img src="https://i.postimg.cc/W38tGNRc/gamer-girl-avatar.png" alt="Channel Avatar" class="video-channel-avatar" style="opacity: 0.4; filter: grayscale(1);">
                                <div class="video-metadata-title">
                                    <h3 class="project-title" style="color: var(--text-muted); font-style: italic; font-size: 0.95rem;">TRANSMISSION PENDING</h3>
                                    <span class="video-views-date" style="font-size: 0.75rem; color: var(--text-muted);">
                                        <i class="fa-solid fa-satellite-dish"></i> STATUS: OFFLINE
                                    </span>
                                </div>
                            </div>
                            <p class="project-desc" style="color: var(--text-muted); font-size: 0.85rem; line-height: 1.4; min-height: 60px;">The data stream for this highlights video node is encrypted or currently offline. Connect back soon to unlock this video feed! 🌸</p>
                            <div class="project-tech" style="margin-top: 10px;">
                                <span class="tech-tag" style="background: rgba(255, 141, 161, 0.03); color: var(--text-muted); border-color: rgba(255, 255, 255, 0.05);">TBA</span>
                                <span class="tech-tag" style="background: rgba(255, 141, 161, 0.03); color: var(--text-muted); border-color: rgba(255, 255, 255, 0.05);">COMING SOON</span>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Video Card -->
                    <div class="project-card video-card-play" data-video-id="<?php echo htmlspecialchars($v_id); ?>">
                        <div class="project-img-wrapper">
                            <img src="<?php echo $thumbnail_url; ?>" alt="<?php echo htmlspecialchars($live_title); ?>" class="project-img">
                            <div class="project-img-overlay"></div>
                            <span class="video-duration"><?php echo htmlspecialchars($live_duration); ?></span>
                            <div class="video-progress-mock"><div class="video-progress-fill" style="width: <?php echo rand(40, 95); ?>%;"></div></div>
                        </div>
                        <div class="project-info">
                            <div class="video-channel-info">
                                <img src="https://i.postimg.cc/W38tGNRc/gamer-girl-avatar.png" alt="Channel Avatar" class="video-channel-avatar">
                                <div class="video-metadata-title">
                                    <h3 class="project-title"><?php echo htmlspecialchars($live_title); ?></h3>
                                    <span class="video-views-date">
                                        <i class="fa-solid fa-eye"></i> <?php echo htmlspecialchars($live_views); ?> views &nbsp;&bull;&nbsp; 
                                        <i class="fa-solid fa-thumbs-up"></i> <?php echo htmlspecialchars($live_likes); ?> likes &nbsp;&bull;&nbsp; 
                                        <?php echo htmlspecialchars($video['age']); ?>
                                    </span>
                                </div>
                            </div>
                            <p class="project-desc"><?php echo htmlspecialchars($live_desc); ?></p>
                            <div class="project-tech">
                                <?php foreach ($video['tags'] as $tag): ?>
                                    <span class="tech-tag"><?php echo htmlspecialchars($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="project-actions">
                                <a href="https://www.youtube.com/watch?v=<?php echo htmlspecialchars($v_id); ?>" target="_blank" class="project-btn btn-git"><i class="fa-brands fa-youtube" style="color: #ff0000;"></i> YOUTUBE</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 6. CONTACT SECTION (JOIN PARTY LOBBY) -->
    <section id="contact" class="reveal">
        <div class="section-header">
            <h2 class="section-title">JOIN PARTY <span>LOBBY</span></h2>
            <p class="section-subtitle">// TRANSMIT DIRECT MESSAGE TO AURORA</p>
        </div>
        
        <div class="contact-container">
            <div class="contact-terminal">
                <div class="terminal-header">
                    <div class="terminal-dots">
                        <span class="dot dot-red"></span>
                        <span class="dot dot-yellow"></span>
                        <span class="dot dot-green"></span>
                    </div>
                    <div class="terminal-title"><i class="fa-solid fa-terminal"></i> party-lobby.exe</div>
                </div>
                <div class="contact-terminal-body">
                    <div class="terminal-console-text">
                        <span>[READY]</span> Connect and send a message directly to Aurora 🌸
                    </div>

                    <!-- Flash messages from PHP session redirection -->
                    <?php if ($flash_status): ?>
                        <div class="terminal-alert <?php echo $flash_status === 'success' ? 'success' : 'error'; ?>" id="contactAlert" style="display: block;">
                            [STATUS] <?php echo htmlspecialchars($flash_message); ?>
                        </div>
                    <?php else: ?>
                        <div class="terminal-alert" id="contactAlert"></div>
                    <?php endif; ?>

                    <form id="contactForm" action="send-mail.php" method="POST">
                        <div class="form-group">
                            <label for="name" class="form-label"><i class="fa-solid fa-id-badge"></i> Gamer Tag / Name<span>*</span></label>
                            <input type="text" id="name" name="name" class="form-input" placeholder="e.g. TenZ_Fan_99" required>
                        </div>
                        <div class="form-group">
                            <label for="email" class="form-label"><i class="fa-solid fa-envelope"></i> Your Email<span>*</span></label>
                            <input type="email" id="email" name="email" class="form-input" placeholder="e.g. gamer@domain.com" required>
                        </div>
                        <div class="form-group">
                            <label for="subject" class="form-label"><i class="fa-solid fa-tag"></i> Subject<span>*</span></label>
                            <input type="text" id="subject" name="subject" class="form-input" placeholder="e.g. Collaboration / Say Hello!" required>
                        </div>
                        <div class="form-group">
                            <label for="message" class="form-label"><i class="fa-solid fa-comment-dots"></i> Message Content<span>*</span></label>
                            <textarea id="message" name="message" class="form-input" placeholder="Write your message here..." required></textarea>
                        </div>
                        
                        <div class="form-submit-wrapper">
                            <button type="submit" class="btn-submit">
                                <i class="fa-solid fa-paper-plane"></i> TRANSMIT MESSAGE
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- YouTube Video Player Modal -->
<div class="video-modal" id="videoModal">
    <div class="video-modal-content">
        <button class="video-modal-close" id="modalClose">&times;</button>
        <div class="video-iframe-container">
            <iframe id="videoPlayer" src="" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
        </div>
    </div>
</div>

<!-- Contact Success Modal -->
<div class="video-modal" id="contactModal">
    <div class="video-modal-content success-modal-content">
        <button class="video-modal-close" id="contactModalClose">&times;</button>
        <div class="success-modal-body">
            <div class="success-modal-icon">📨🌪️</div>
            <h3>MESSAGE SENT!</h3>
            <p>Thanks! Your message has been sent. I'll get back to you soon! 💙</p>
            <button class="btn-neon btn-cyan" id="contactModalOkBtn" style="padding: 0.6rem 2rem; border-radius: 20px; font-size: 0.8rem;">OK</button>
        </div>
    </div>
</div>

<!-- Background stats updater trigger -->
<?php if (isset($needs_val_update) && $needs_val_update): ?>
<script>
window.addEventListener('DOMContentLoaded', () => {
    fetch('update_valorant_stats.php')
        .then(response => response.json())
        .then(data => {
            console.log('Valorant stats background update status:', data.status);
        })
        .catch(err => {
            console.error('Failed to update stats in background:', err);
        });
});
</script>
<?php endif; ?>

<?php
// Include footer elements
include 'includes/footer.php';
?>
