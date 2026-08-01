<?php
/**
 * send_otp.php  — Index Solar
 *
 * Generates a 6-digit OTP via the 2Factor.in AUTOGEN2 API (same service
 * as Index Care) and stores the OTP + metadata in the database for
 * server-side verification.  No session required.
 *
 * Request (POST, application/x-www-form-urlencoded):
 *   phone  — 10-digit mobile number (Indian)
 *   type   — REGISTRATION | LOGIN | PASSWORD_RESET  (default: REGISTRATION)
 *
 * Response (JSON):
 *   { "status": "success", "message": "OTP sent successfully" }
 *   { "status": "error",   "message": "..." }
 */

header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// ── 2Factor.in config ──────────────────────────────────────────────────────
const TWO_FACTOR_API_KEY = '52672d8c-26ec-11f1-bcb0-0200cd936042';
const OTP_VALIDITY_MINS  = 10;

// ── DB config ──────────────────────────────────────────────────────────────
const DB_HOST = '192.168.1.10';
const DB_USER = 'admin';
const DB_PASS = 'zeroday3259';
const DB_NAME = 'dbsolar';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['status' => 'error', 'message' => 'Method not allowed']));
}

$phone = trim($_POST['phone'] ?? '');
$type  = strtoupper(trim($_POST['type'] ?? 'REGISTRATION'));

if (empty($phone)) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Phone number is required']));
}

// Normalise phone: strip non-digits, leading 91/0, keep 10 digits
$phone = preg_replace('/\D/', '', $phone);
if (str_starts_with($phone, '91') && strlen($phone) === 12) {
    $phone = substr($phone, 2);
}
if (strlen($phone) > 10) {
    $phone = substr($phone, -10);
}
$phone = ltrim($phone, '0');
if (!preg_match('/^\d{10}$/', $phone)) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Invalid phone number — must be 10 digits']));
}

// 2Factor expects the full Indian number without +
$phoneFor2F = '91' . $phone;

// ── Duplicate check for REGISTRATION ──────────────────────────────────────
if ($type === 'REGISTRATION') {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        exit(json_encode(['status' => 'error', 'message' => 'Database connection failed']));
    }
    // Check in users table (owner) — phone stored as 10-digit or username
    $stmt = $conn->prepare(
        "SELECT id FROM users WHERE username = ? OR phone = ? LIMIT 1"
    );
    if ($stmt) {
        $stmt->bind_param('ss', $phone, $phone);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $stmt->close();
            $conn->close();
            http_response_code(409);
            exit(json_encode(['status' => 'error', 'message' => 'Phone number already registered']));
        }
        $stmt->close();
    }
    $conn->close();
}

// ── Send OTP via 2Factor.in AUTOGEN2 ──────────────────────────────────────
// Template name must match what is registered in your 2Factor account.
$template = ($type === 'REGISTRATION') ? 'Registration OTP' : 'Forgot OTP';
$encodedTemplate = rawurlencode($template);
$url = "https://2factor.in/API/V1/" . TWO_FACTOR_API_KEY
     . "/SMS/$phoneFor2F/AUTOGEN2/$encodedTemplate";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$raw  = curl_exec($ch);
$err  = curl_error($ch);
curl_close($ch);

if ($err || $raw === false) {
    error_log("[send_otp] cURL error: $err");
    http_response_code(502);
    exit(json_encode(['status' => 'error', 'message' => 'Could not reach SMS gateway']));
}

$resp = json_decode($raw, true);

if (!$resp || ($resp['Status'] ?? '') !== 'Success') {
    error_log("[send_otp] 2Factor error: $raw");
    http_response_code(502);
    exit(json_encode(['status' => 'error', 'message' => 'SMS gateway error: ' . ($resp['Details'] ?? 'unknown')]));
}

$otpValue = '';
if (!empty($resp['OTP'])) {
    $otpValue = (string) $resp['OTP'];
} elseif (!empty($resp['Details'])) {
    $otpValue = (string) $resp['Details'];
} elseif (!empty($resp['SessionId'])) {
    $otpValue = (string) $resp['SessionId'];
} elseif (!empty($resp['sessionId'])) {
    $otpValue = (string) $resp['sessionId'];
}

if ($otpValue === '') {
    error_log("[send_otp] 2Factor response did not contain an OTP or session id: $raw");
    http_response_code(502);
    exit(json_encode(['status' => 'error', 'message' => 'SMS gateway returned an unexpected response']));
}

error_log("[send_otp] OTP/session $otpValue sent to $phoneFor2F (type: $type)");

// ── Store OTP in DB for server-side verification ───────────────────────────
// Table: otp_codes  (phone, otp, type, expires_at, verified)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    // SMS already sent — return success even if DB fails (OTP was delivered)
    error_log("[send_otp] DB connect error after OTP sent: " . $conn->connect_error);
    http_response_code(200);
    exit(json_encode(['status' => 'success', 'message' => 'OTP sent successfully']));
}

// Create table if not exists (safe on first run)
$conn->query("
    CREATE TABLE IF NOT EXISTS otp_codes (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        phone       VARCHAR(15)  NOT NULL,
        otp         VARCHAR(255) NOT NULL,
        type        VARCHAR(30)  NOT NULL DEFAULT 'REGISTRATION',
        expires_at  DATETIME     NOT NULL,
        verified    TINYINT(1)   NOT NULL DEFAULT 0,
        created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_phone_type (phone, type)
    )
");

// Invalidate any previous unused OTPs for this phone+type
$conn->query("
    UPDATE otp_codes
    SET    verified = 1
    WHERE  phone    = '" . $conn->real_escape_string($phone) . "'
    AND    type     = '" . $conn->real_escape_string($type)  . "'
    AND    verified = 0
");

$expiresAt = date('Y-m-d H:i:s', time() + (OTP_VALIDITY_MINS * 60));
$stmt = $conn->prepare(
    "INSERT INTO otp_codes (phone, otp, type, expires_at) VALUES (?, ?, ?, ?)"
);
$stmt->bind_param('ssss', $phone, $otpValue, $type, $expiresAt);
$stmt->execute();
$stmt->close();
$conn->close();

http_response_code(200);
echo json_encode([
    'status'  => 'success',
    'message' => 'OTP sent successfully',
]);
