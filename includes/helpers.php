<?php
/**
 * SANJANA "AURORA" PORTFOLIO - HELPER FUNCTIONS
 * Author: Antigravity
 */

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Log error messages gracefully to assets/error.log
 *
 * @param string $message
 * @return void
 */
function safe_log_error($message) {
    $log_dir = __DIR__ . '/../assets';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    
    $log_file = $log_dir . '/error.log';
    $timestamp = date("Y-m-d H:i:s T");
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $uri = $_SERVER['REQUEST_URI'] ?? 'UNKNOWN';
    
    $log_message = "[$timestamp] [IP: $ip] [URI: $uri] ERROR: $message\n";
    @file_put_contents($log_file, $log_message, FILE_APPEND);
}

/**
 * Safely read and validate a JSON file
 *
 * @param string $file_path
 * @param array $default
 * @return array
 */
function safe_read_json($file_path, $default = []) {
    if (empty($file_path)) {
        safe_log_error("safe_read_json: Empty file path provided.");
        return $default;
    }
    
    if (!file_exists($file_path)) {
        return $default;
    }
    
    if (!is_file($file_path)) {
        safe_log_error("safe_read_json: Path is not a file: $file_path");
        return $default;
    }
    
    if (!is_readable($file_path)) {
        safe_log_error("safe_read_json: File is not readable: $file_path");
        return $default;
    }
    
    $content = @file_get_contents($file_path);
    if ($content === false) {
        safe_log_error("safe_read_json: Failed to read file content: $file_path");
        return $default;
    }
    
    $decoded = json_decode($content, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        safe_log_error("safe_read_json: JSON decode failed for $file_path. Error: " . json_last_error_msg());
        return $default;
    }
    
    if (!is_array($decoded)) {
        safe_log_error("safe_read_json: JSON content is not an array: $file_path");
        return $default;
    }
    
    return $decoded;
}

/**
 * Safely write data to a JSON file atomically
 *
 * @param string $file_path
 * @param array $data
 * @return bool
 */
function safe_write_json($file_path, $data) {
    if (empty($file_path)) {
        safe_log_error("safe_write_json: Empty file path provided.");
        return false;
    }
    
    $dir = dirname($file_path);
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true)) {
            safe_log_error("safe_write_json: Failed to create directory: $dir");
            return false;
        }
    }
    
    $json_content = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json_content === false) {
        safe_log_error("safe_write_json: JSON encode failed for path $file_path. Error: " . json_last_error_msg());
        return false;
    }
    
    // Atomic write: write to a temp file, then rename/move it
    $temp_file = $file_path . '.' . uniqid('', true) . '.tmp';
    if (@file_put_contents($temp_file, $json_content) === false) {
        safe_log_error("safe_write_json: Failed to write to temporary file: $temp_file");
        return false;
    }
    
    if (!@rename($temp_file, $file_path)) {
        safe_log_error("safe_write_json: Failed to rename temporary file $temp_file to $file_path");
        @unlink($temp_file);
        return false;
    }
    
    @chmod($file_path, 0644);
    return true;
}
