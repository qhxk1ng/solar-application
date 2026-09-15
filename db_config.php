<?php
/**
 * db_config.php — Centralized Secure Database & Environment Configuration
 * Index Solar Application
 */

// ── 1. Production Error & Debug Hardening ─────────────────────────────────────
// Never display internal errors or stack traces to the public web client
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Set default timezone for all operations
date_default_timezone_set('Asia/Kolkata');

// ── 2. Load Environment Variables / Local Overrides ──────────────────────────
// Load from .env if present
$envFile = __DIR__ . '/.env';
if (file_exists($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) continue;
        if (strpos($trimmed, '=') !== false) {
            list($k, $v) = explode('=', $trimmed, 2);
            $k = trim($k);
            $v = trim($v, " \t\n\r\0\x0B\"'");
            if (!getenv($k)) {
                putenv("$k=$v");
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
            }
        }
    }
}

// ── 3. Database Constants ───────────────────────────────────────────────────
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '192.168.1.10');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'admin');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: 'zeroday3259');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'dbsolar');

// ── 4. Third-Party API Keys ─────────────────────────────────────────────────
if (!defined('TWO_FACTOR_API_KEY')) {
    define('TWO_FACTOR_API_KEY', getenv('TWO_FACTOR_API_KEY') ?: '52672d8c-26ec-11f1-bcb0-0200cd936042');
}
if (!defined('SUPABASE_URL')) {
    define('SUPABASE_URL', getenv('SUPABASE_URL') ?: 'https://vouatuihilcfcpqcxyqo.supabase.co');
}
if (!defined('SUPABASE_KEY')) {
    define('SUPABASE_KEY', getenv('SUPABASE_KEY') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZvdWF0dWloaWxjZmNwcWN4eXFvIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NDU2Njg0NzcsImV4cCI6MjA2MTI0NDQ3N30.D0G5n3tqHcvjwiEvJ3hAXu3LYXmz-poU96SHcwr1Gl4');
}

// ── 5. Secure Database Connection Helper ────────────────────────────────────
function getDbConnection(): mysqli {
    static $connection = null;

    if ($connection !== null && @$connection->ping()) {
        return $connection;
    }

    @mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        error_log("[Database Error] Connection failed: " . $conn->connect_error);
        if (php_sapi_name() !== 'cli') {
            http_response_code(503);
            header('Content-Type: application/json');
            echo json_encode([
                'status'  => 'error',
                'success' => false,
                'message' => 'Service temporarily unavailable. Please try again later.'
            ]);
            exit;
        }
        throw new Exception("Database connection failed");
    }

    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+05:30'");
    $connection = $conn;
    return $conn;
}

// ── 6. Simple Sliding-Window Rate Limiter ───────────────────────────────────
function checkRateLimit(string $actionKey, int $maxAttempts = 5, int $decaySeconds = 900): bool {
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] 
        ?? $_SERVER['HTTP_X_FORWARDED_FOR'] 
        ?? $_SERVER['REMOTE_ADDR'] 
        ?? 'unknown';
    
    // Clean IP string (in case of comma-separated X-Forwarded-For)
    if (strpos($ip, ',') !== false) {
        $ip = trim(explode(',', $ip)[0]);
    }

    $key = md5("ratelimit:{$actionKey}:{$ip}");
    $tempDir = sys_get_temp_dir();
    $cacheFile = $tempDir . DIRECTORY_SEPARATOR . "idx_rl_" . $key . ".json";

    $now = time();
    $data = ['count' => 0, 'first_attempt' => $now];

    if (file_exists($cacheFile)) {
        $content = @file_get_contents($cacheFile);
        if ($content) {
            $parsed = json_decode($content, true);
            if (is_array($parsed) && isset($parsed['first_attempt']) && ($now - $parsed['first_attempt']) < $decaySeconds) {
                $data = $parsed;
            }
        }
    }

    if ($data['count'] >= $maxAttempts) {
        return false; // Rate limit exceeded
    }

    $data['count']++;
    @file_put_contents($cacheFile, json_encode($data), LOCK_EX);
    return true;
}

function clearRateLimit(string $actionKey): void {
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] 
        ?? $_SERVER['HTTP_X_FORWARDED_FOR'] 
        ?? $_SERVER['REMOTE_ADDR'] 
        ?? 'unknown';
    if (strpos($ip, ',') !== false) {
        $ip = trim(explode(',', $ip)[0]);
    }
    $key = md5("ratelimit:{$actionKey}:{$ip}");
    $cacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "idx_rl_" . $key . ".json";
    if (file_exists($cacheFile)) {
        @unlink($cacheFile);
    }
}

// ── 7. Manufacturer Credentials ─────────────────────────────────────────────
function getManufacturerCreds(): array {
    return [
        'phone' => getenv('MANUFACTURER_PHONE') ?: '9349299199',
        // Bcrypt hash for '!stm_solar_production!'
        'hash'  => getenv('MANUFACTURER_HASH') ?: '$2a$10$YKRWl2yquytrRCS1Nm83V.1xEExKAmnWwVxPcoirMTopXr169rUoe',
    ];
}

// ── 8. SMTP Mailer Configuration ────────────────────────────────────────────
function getSmtpConfig(): array {
    return [
        'host' => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
        'port' => (int)(getenv('SMTP_PORT') ?: 465),
        'user' => getenv('SMTP_USER') ?: 'index.verifcation@gmail.com',
        'pass' => getenv('SMTP_PASS') ?: 'qdaq znig dlhw yvro',
        'from' => getenv('SMTP_FROM') ?: 'index.verifcation@gmail.com',
        'name' => getenv('SMTP_NAME') ?: 'Index Solar System',
    ];
}

// ── 9. CORS Policy Enforcer ────────────────────────────────────────────────
function applyCorsHeaders(): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowedOrigins = [
        'https://admin.indexinformatics.in',
        'https://cloud.indexinformatics.in',
        'https://solar.indexinformatics.in',
        'https://indexinformatics.in',
        'https://www.indexinformatics.in',
        'http://localhost:3000',
        'http://localhost:5000',
        'http://localhost:8080',
    ];

    if ($origin && in_array($origin, $allowedOrigins, true)) {
        header("Access-Control-Allow-Origin: $origin");
    } elseif (!$origin) {
        // Native mobile requests (Flutter Android/iOS) do not send Origin header
        header("Access-Control-Allow-Origin: *");
    } else {
        // Fallback to primary production domain
        header("Access-Control-Allow-Origin: https://solar.indexinformatics.in");
    }

    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Max-Age: 86400');

    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

