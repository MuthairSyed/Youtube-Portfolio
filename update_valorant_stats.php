<?php
/**
 * SANJANA "AURORA" PORTFOLIO - VALORANT STATS UPDATER
 * Author: Antigravity
 */

require_once __DIR__ . '/includes/helpers.php';

// Prevent direct execution or limit rate
$stats_file = __DIR__ . '/assets/valorant_stats.json';
$now = time();

// Default fallback structure
$fallback_stats = [
    'kd' => '1.2',
    'headshot' => '25.8%',
    'winrate' => '46.0%',
    'rank' => 'Diamond 2',
    'peak_rank' => 'Diamond 3',
    'clan' => 'NA',
    'agents' => [],
    'weapons' => [],
    'updated_at' => 0,
    'last_attempt' => 0
];

$cache = safe_read_json($stats_file, $fallback_stats);

// Merge missing fields with fallback values
$cache = array_merge($fallback_stats, $cache);

// Check if manual override is active in admin configuration
$admin_config_file = __DIR__ . '/assets/admin_config.json';
$admin_config = safe_read_json($admin_config_file, null);

if ($admin_config && isset($admin_config['valorant']) && is_array($admin_config['valorant'])) {
    $val_overrides = $admin_config['valorant'];
    if (!empty($val_overrides['override_enabled'])) {
        foreach (['kd', 'headshot', 'winrate', 'rank', 'peak_rank', 'clan'] as $field) {
            if (isset($val_overrides[$field])) {
                $cache[$field] = $val_overrides[$field];
            }
        }

        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'message' => 'Manual override active. Stats fetched from local admin configuration.',
            'data' => $cache
        ]);
        exit;
    }
}

$last_update = intval($cache['updated_at']);
$last_attempt = intval($cache['last_attempt'] ?? 0);

$force = (isset($_GET['force']) && $_GET['force'] == 1) || (isset($argv) && in_array('--force', $argv));

// Only update if stale (1 hour) AND last attempt was more than 5 minutes ago (unless forced)
if (!$force && ($now - $last_update < 3600)) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'message' => 'Cache is fresh.', 'data' => $cache]);
    exit;
}

if (!$force && ($now - $last_attempt < 300)) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'throttled', 'message' => 'Rate limit on updates. Try again later.', 'data' => $cache]);
    exit;
}

// Update last attempt immediately to prevent concurrent requests
$cache['last_attempt'] = $now;
safe_write_json($stats_file, $cache);

/**
 * Query Tracker.gg URL using cURL with appropriate headers
 *
 * @param string $url
 * @return string|null
 */
function fetch_tracker_api($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8); // 8 seconds timeout
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Accept: application/json, text/plain, */*',
        'Accept-Language: en-US,en;q=0.9',
        'Referer: https://tracker.gg/valorant',
        'Origin: https://tracker.gg'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        safe_log_error("fetch_tracker_api: HTTP Error $http_code for URL: $url");
        return null;
    }
    return $response;
}

// Check if HenrikDev API config is set
$api_key = $admin_config['valorant']['api_key'] ?? '';
$riot_name = $admin_config['valorant']['riot_name'] ?? 'Auroraxyt';
$riot_tag = $admin_config['valorant']['riot_tag'] ?? 'live';
$region = $admin_config['valorant']['region'] ?? 'ap';

if (!empty($api_key)) {
    // Normalize region for HenrikDev API requirements (ap, na, eu, kr, latam, br)
    $region_map = [
        'apac' => 'ap',
        'asia' => 'ap',
        'asia pacific' => 'ap',
        'north america' => 'na',
        'europe' => 'eu',
        'korea' => 'kr',
        'brazil' => 'br'
    ];
    $normalized_region = strtolower(trim($region));
    if (isset($region_map[$normalized_region])) {
        $normalized_region = $region_map[$normalized_region];
    }

    function fetch_henrik_api($url, $api_key) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: ' . $api_key,
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code !== 200) {
            safe_log_error("fetch_henrik_api: HTTP Error $http_code for URL: $url");
            return null;
        }
        return $response;
    }

    $mmr_url = "https://api.henrikdev.xyz/valorant/v2/mmr/" . urlencode($normalized_region) . "/" . urlencode($riot_name) . "/" . urlencode($riot_tag);
    $response = fetch_henrik_api($mmr_url, $api_key);
    
    if ($response) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && isset($data['data']['current_data'])) {
            $current_data = $data['data']['current_data'];
            $highest_rank = $data['data']['highest_rank'] ?? [];
            
            $rank = $current_data['currenttierpatched'] ?? $cache['rank'];
            $peak_rank = $highest_rank['patched_tier'] ?? $cache['peak_rank'];
            
            $cache['rank'] = $rank;
            $cache['peak_rank'] = $peak_rank;
            
            // Fetch recent competitive matches to aggregate statistics
            $matches_url = "https://api.henrikdev.xyz/valorant/v3/matches/" . urlencode($normalized_region) . "/" . urlencode($riot_name) . "/" . urlencode($riot_tag) . "?mode=competitive";
            $matches_resp = fetch_henrik_api($matches_url, $api_key);
            
            if ($matches_resp) {
                $matches_json = json_decode($matches_resp, true);
                if (json_last_error() === JSON_ERROR_NONE && isset($matches_json['data']) && is_array($matches_json['data'])) {
                    $matches_data = $matches_json['data'];
                    
                    $total_kills = 0;
                    $total_deaths = 0;
                    $total_assists = 0;
                    $total_headshots = 0;
                    $total_bodyshots = 0;
                    $total_legshots = 0;
                    $wins = 0;
                    $played = 0;
                    
                    $agents_map = [];
                    $weapons_map = [];
                    
                    foreach ($matches_data as $match) {
                        $all_players = $match['players']['all_players'] ?? [];
                        $teams = $match['teams'] ?? [];
                        
                        // Find our target player
                        $me = null;
                        foreach ($all_players as $p) {
                            if (strcasecmp($p['name'], $riot_name) === 0 && strcasecmp($p['tag'], $riot_tag) === 0) {
                                $me = $p;
                                break;
                            }
                        }
                        
                        if ($me) {
                            $player_puuid = $me['puuid'];
                            $played++;
                            
                            $stats = $me['stats'] ?? [];
                            $kills = intval($stats['kills'] ?? 0);
                            $deaths = intval($stats['deaths'] ?? 0);
                            $assists = intval($stats['assists'] ?? 0);
                            $hs = intval($stats['headshots'] ?? 0);
                            $bs = intval($stats['bodyshots'] ?? 0);
                            $ls = intval($stats['legshots'] ?? 0);
                            
                            $total_kills += $kills;
                            $total_deaths += $deaths;
                            $total_assists += $assists;
                            $total_headshots += $hs;
                            $total_bodyshots += $bs;
                            $total_legshots += $ls;
                            
                            // Win status
                            $my_team = strtolower($me['team'] ?? '');
                            $has_won = false;
                            if (isset($teams[$my_team]['has_won'])) {
                                $has_won = (bool)$teams[$my_team]['has_won'];
                            }
                            if ($has_won) {
                                $wins++;
                            }
                            
                            // Agent grouping
                            $agent_name = $me['character'] ?? '';
                            $agent_icon = $me['assets']['agent']['small'] ?? '';
                            if (!empty($agent_name)) {
                                if (!isset($agents_map[$agent_name])) {
                                    $agents_map[$agent_name] = [
                                        'name' => $agent_name,
                                        'icon' => $agent_icon,
                                        'matches' => 0,
                                        'wins' => 0,
                                        'kills' => 0,
                                        'deaths' => 0,
                                        'hs' => 0,
                                        'bs' => 0,
                                        'ls' => 0
                                    ];
                                }
                                $agents_map[$agent_name]['matches']++;
                                if ($has_won) {
                                    $agents_map[$agent_name]['wins']++;
                                }
                                $agents_map[$agent_name]['kills'] += $kills;
                                $agents_map[$agent_name]['deaths'] += $deaths;
                                $agents_map[$agent_name]['hs'] += $hs;
                                $agents_map[$agent_name]['bs'] += $bs;
                                $agents_map[$agent_name]['ls'] += $ls;
                            }
                            
                            // Weapon grouping from round kills
                            $kills_feed = $match['kills'] ?? [];
                            foreach ($kills_feed as $k) {
                                if (isset($k['killer_puuid']) && $k['killer_puuid'] === $player_puuid) {
                                    $weapon_name = $k['damage_weapon_name'] ?? 'Melee';
                                    $weapon_icon = $k['damage_weapon_assets']['display_icon'] ?? '';
                                    if (!empty($weapon_name) && strtolower($weapon_name) !== 'unknown') {
                                        if (!isset($weapons_map[$weapon_name])) {
                                            $weapons_map[$weapon_name] = [
                                                'name' => $weapon_name,
                                                'kills' => 0,
                                                'icon' => $weapon_icon
                                            ];
                                        }
                                        $weapons_map[$weapon_name]['kills']++;
                                    }
                                }
                            }
                        }
                    }
                    
                    if ($played > 0) {
                        // Calculate K/D
                        $avg_kd = $total_deaths > 0 ? round($total_kills / $total_deaths, 2) : $total_kills;
                        // Calculate HS %
                        $total_shots = $total_headshots + $total_bodyshots + $total_legshots;
                        $avg_hs = $total_shots > 0 ? round(($total_headshots / $total_shots) * 100, 1) . '%' : '0.0%';
                        // Calculate Win Rate
                        $avg_winrate = round(($wins / $played) * 100, 1) . '%';
                        
                        // Format Agents
                        $agent_list = [];
                        $agent_roles = [
                            'Sage' => 'Sentinel', 'Jett' => 'Duelist', 'Reyna' => 'Duelist', 'Chamber' => 'Sentinel',
                            'Clove' => 'Controller', 'Fade' => 'Initiator', 'Skye' => 'Initiator', 'Omen' => 'Controller',
                            'Breach' => 'Initiator', 'Gekko' => 'Initiator', 'Vyse' => 'Sentinel', 'Raze' => 'Duelist',
                            'Sova' => 'Initiator', 'Phoenix' => 'Duelist', 'Harbor' => 'Controller', 'Killjoy' => 'Sentinel',
                            'Iso' => 'Duelist', 'Neon' => 'Duelist', 'KAY/O' => 'Initiator', 'Yoru' => 'Duelist',
                            'Astra' => 'Controller', 'Deadlock' => 'Sentinel', 'Viper' => 'Controller', 'Brimstone' => 'Controller',
                            'Cypher' => 'Sentinel'
                        ];
                        
                        foreach ($agents_map as $name => $a) {
                            $agent_total_shots = $a['hs'] + $a['bs'] + $a['ls'];
                            $agent_hs = $agent_total_shots > 0 ? round(($a['hs'] / $agent_total_shots) * 100, 1) . '%' : '0%';
                            $agent_kd = $a['deaths'] > 0 ? round($a['kills'] / $a['deaths'], 2) : $a['kills'];
                            $agent_winrate = round(($a['wins'] / $a['matches']) * 100, 1) . '%';
                            
                            $agent_list[] = [
                                'name' => $name,
                                'role' => $agent_roles[$name] ?? 'Agent',
                                'icon' => $a['icon'],
                                'matches' => $a['matches'],
                                'winrate' => $agent_winrate,
                                'kd' => strval($agent_kd),
                                'hs' => $agent_hs
                            ];
                        }
                        
                        usort($agent_list, function($x, $y) {
                            return $y['matches'] <=> $x['matches'];
                        });
                        
                        // Format Weapons
                        $weapon_list = [];
                        $weapon_categories = [
                            'Vandal' => 'Assault Rifles', 'Phantom' => 'Assault Rifles', 'Spectre' => 'SMGs',
                            'Classic' => 'Sidearms', 'Ghost' => 'Sidearms', 'Odin' => 'Heavy Weapons',
                            'Operator' => 'Sniper Rifles', 'Sheriff' => 'Sidearms', 'Ares' => 'Heavy Weapons',
                            'Bulldog' => 'Assault Rifles', 'Guardian' => 'Assault Rifles', 'Stinger' => 'SMGs',
                            'Judge' => 'Shotguns', 'Bucky' => 'Shotguns', 'Outlaw' => 'Sniper Rifles',
                            'Marshal' => 'Sniper Rifles', 'Frenzy' => 'Sidearms', 'Shorty' => 'Sidearms'
                        ];
                        
                        foreach ($weapons_map as $name => $w) {
                            $weapon_list[] = [
                                'name' => $name,
                                'category' => $weapon_categories[$name] ?? 'Weapons',
                                'kills' => $w['kills'],
                                'icon' => $w['icon']
                            ];
                        }
                        
                        usort($weapon_list, function($x, $y) {
                            return $y['kills'] <=> $x['kills'];
                        });
                        
                        $cache['kd'] = strval($avg_kd);
                        $cache['headshot'] = $avg_hs;
                        $cache['winrate'] = $avg_winrate;
                        $cache['agents'] = $agent_list;
                        $cache['weapons'] = $weapon_list;
                    }
                }
            }
            
            $cache['updated_at'] = $now;
            $cache['last_attempt'] = $now;
            
            if (safe_write_json($stats_file, $cache)) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'message' => 'All stats updated successfully via HenrikDev API.', 'data' => $cache]);
                exit;
            }
        }
    }
    
    // If we reach here, it failed
    safe_log_error("update_valorant_stats.php: HenrikDev API sync failed.");
    $cache['last_attempt'] = $now;
    safe_write_json($stats_file, $cache);
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Failed to update stats via HenrikDev API. Using cached data.', 'data' => $cache]);
    exit;
}

$profile_url = "https://api.tracker.gg/api/v2/valorant/standard/profile/riot/Auroraxyt%23live";
$agents_url = "https://api.tracker.gg/api/v2/valorant/standard/profile/riot/Auroraxyt%23live/segments/agent";
$weapons_url = "https://api.tracker.gg/api/v2/valorant/standard/profile/riot/Auroraxyt%23live/segments/weapon";

$success = true;
$error_details = '';

// 1. Fetch Profile Summary
$profile_resp = fetch_tracker_api($profile_url);
if (!$profile_resp) {
    $success = false;
    $error_details .= 'Profile fetch failed. ';
}

$profile_data = $profile_resp ? json_decode($profile_resp, true) : null;
if ($profile_resp && (json_last_error() !== JSON_ERROR_NONE || !isset($profile_data['data']))) {
    $success = false;
    $error_details .= 'Profile JSON parse failed. ';
    $profile_data = null;
}

// 2. Fetch Agents
$agents_resp = fetch_tracker_api($agents_url);
$agents_data = $agents_resp ? json_decode($agents_resp, true) : null;
if ($agents_resp && (json_last_error() !== JSON_ERROR_NONE || !isset($agents_data['data']))) {
    safe_log_error("fetch_tracker_api: Agents JSON parse failed.");
    $agents_data = null;
}

// 3. Fetch Weapons
$weapons_resp = fetch_tracker_api($weapons_url);
$weapons_data = $weapons_resp ? json_decode($weapons_resp, true) : null;
if ($weapons_resp && (json_last_error() !== JSON_ERROR_NONE || !isset($weapons_data['data']))) {
    safe_log_error("fetch_tracker_api: Weapons JSON parse failed.");
    $weapons_data = null;
}

if ($success && $profile_data) {
    $data = $profile_data['data'];
    $segments = $data['segments'] ?? [];
    
    // Find active season stats for competitive playlist
    $season_segs = [];
    foreach ($segments as $s) {
        if (($s['type'] ?? '') === 'season' && (($s['attributes']['playlist'] ?? '') === 'competitive')) {
            $season_segs[] = $s;
        }
    }
    
    // Fallback to any season if competitive-specific is not found
    if (empty($season_segs)) {
        foreach ($segments as $s) {
            if (($s['type'] ?? '') === 'season') {
                $season_segs[] = $s;
            }
        }
    }
    
    if (empty($season_segs)) {
        $success = false;
        $error_details .= 'Season segments not found. ';
    } else {
        $stats = $season_segs[0]['stats'] ?? [];
        $kd = $stats['kDRatio']['displayValue'] ?? $cache['kd'];
        $headshot = $stats['headshotsPercentage']['displayValue'] ?? $cache['headshot'];
        $winrate = $stats['matchesWinPct']['displayValue'] ?? $cache['winrate'];
        
        $rank_meta = $stats['rank']['metadata'] ?? [];
        $rank = $rank_meta['tierName'] ?? $cache['rank'];
        
        $peak_rank = $cache['peak_rank'];
        foreach ($segments as $s) {
            if (($s['type'] ?? '') === 'peak-rating') {
                $peak_rank = $s['stats']['peakRating']['metadata']['tierName'] ?? $peak_rank;
                break;
            }
        }
        
        // Parse agents
        $agent_list = [];
        if ($agents_data && is_array($agents_data['data'])) {
            foreach ($agents_data['data'] as $s) {
                $attribs = $s['attributes'] ?? [];
                $metadata = $s['metadata'] ?? [];
                $agent_stats = $s['stats'] ?? [];
                
                // Matches overall competitive agent stats
                if (
                    !isset($attribs['seasonId']) && 
                    !isset($attribs['mapKey']) && 
                    isset($metadata['role']) && 
                    ($attribs['playlist'] ?? '') === 'competitive'
                ) {
                    $name = $metadata['name'] ?? '';
                    $icon = $metadata['imageUrl'] ?? '';
                    $role = $metadata['role'] ?? '';
                    
                    $matches = intval($agent_stats['matchesPlayed']['value'] ?? 0);
                    if ($matches > 0) {
                        $agent_list[] = [
                            'name' => $name,
                            'role' => $role,
                            'icon' => $icon,
                            'matches' => $matches,
                            'winrate' => $agent_stats['matchesWinPct']['displayValue'] ?? '0%',
                            'kd' => $agent_stats['kDRatio']['displayValue'] ?? '1.0',
                            'hs' => $agent_stats['headshotsPercentage']['displayValue'] ?? '0%'
                        ];
                    }
                }
            }
            // Sort agents by matches played descending
            usort($agent_list, function($a, $b) {
                return $b['matches'] <=> $a['matches'];
            });
        } else {
            // Fallback to existing agents in cache if fetch was empty/failed
            $agent_list = $cache['agents'];
        }
        
        // Parse weapons
        $weapon_list = [];
        if ($weapons_data && is_array($weapons_data['data'])) {
            foreach ($weapons_data['data'] as $w) {
                $attribs = $w['attributes'] ?? [];
                $metadata = $w['metadata'] ?? [];
                $w_stats = $w['stats'] ?? [];
                
                // Matches overall competitive weapon stats
                if (!isset($attribs['seasonId']) && ($attribs['playlist'] ?? '') === 'competitive') {
                    $name = $metadata['name'] ?? '';
                    $category = $metadata['category'] ?? '';
                    $kills = intval($w_stats['kills']['value'] ?? 0);
                    $icon = $metadata['imageUrl'] ?? '';
                    
                    if ($kills > 0) {
                        $weapon_list[] = [
                            'name' => $name,
                            'category' => $category,
                            'kills' => $kills,
                            'icon' => $icon
                        ];
                    }
                }
            }
            // Sort weapons by kills descending
            usort($weapon_list, function($a, $b) {
                return $b['kills'] <=> $a['kills'];
            });
        } else {
            // Fallback to existing weapons in cache if fetch was empty/failed
            $weapon_list = $cache['weapons'];
        }
        
        // Premier Team
        $premier_roster_id = $data['metadata']['premierRosterId'] ?? null;
        $clan = 'NA';
        
        foreach ($segments as $s) {
            if ((($s['type'] ?? '') === 'premier-roster') || (strpos(strtolower($s['type'] ?? ''), 'premier') !== false)) {
                $metadata = $s['metadata'] ?? [];
                if (!empty($metadata['name'])) {
                    $clan = $metadata['name'];
                    break;
                }
            }
        }
        
        if ($clan === 'NA' && $premier_roster_id) {
            $team_url = "https://tracker.gg/valorant/premier/teams/riot/" . urlencode($premier_roster_id);
            $team_resp = fetch_tracker_api($team_url);
            if ($team_resp) {
                if (preg_match('/<title>(.*?) - VALORANT Premier Team/i', $team_resp, $match)) {
                    $clan = trim($match[1]);
                } elseif (preg_match('/property="og:title"\s+content="(.*?)"/i', $team_resp, $match)) {
                    $clan = trim(str_replace(" VALORANT Premier Team Stats", "", $match[1]));
                }
            }
        }
        
        // Assemble updated result
        $updated_stats = [
            'kd' => $kd,
            'headshot' => $headshot,
            'winrate' => $winrate,
            'rank' => $rank,
            'peak_rank' => $peak_rank,
            'clan' => $clan,
            'agents' => $agent_list,
            'weapons' => $weapon_list,
            'updated_at' => $now,
            'last_attempt' => $now
        ];
        
        // Write to assets/valorant_stats.json atomically
        if (safe_write_json($stats_file, $updated_stats)) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Stats updated successfully.', 'data' => $updated_stats]);
            exit;
        } else {
            $success = false;
            $error_details .= 'Failed to write updated stats to JSON cache. ';
        }
    }
}

if (!$success) {
    safe_log_error("update_valorant_stats.php failed: $error_details");
    // Keep using cache but update last_attempt so we don't spam
    $cache['last_attempt'] = $now;
    safe_write_json($stats_file, $cache);
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Failed to update stats. Using cached data.', 'data' => $cache]);
    exit;
}
