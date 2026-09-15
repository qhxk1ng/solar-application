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
require_once __DIR__ . '/db_config.php';

const OTP_VALIDITY_MINS = 10;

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

// ── Rate Limit (Max 5 requests per 10 minutes per IP/Phone) ───────────────
if (!checkRateLimit('send_otp_' . preg_replace('/\D/', '', $phone), 5, 600)) {
    http_response_code(429);
    exit(json_encode(['status' => 'error', 'message' => 'Too many OTP requests. Please wait a few minutes before trying again.']));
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
    $conn = getDbConnection();
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR phone = ? LIMIT 1");
    $stmt->bind_param("ss", $phone, $phone);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $stmt->close();
        http_response_code(409);
        exit(json_encode(['status' => 'error', 'message' => 'Phone number already registered']));
    }
    $stmt->close();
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
$conn = getDbConnection();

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
$updStmt = $conn->prepare("UPDATE otp_codes SET verified = 1 WHERE phone = ? AND type = ? AND verified = 0");
$updStmt->bind_param('ss', $phone, $type);
$updStmt->execute();
$updStmt->close();

$expiresAt = date('Y-m-d H:i:s', time() + (OTP_VALIDITY_MINS * 60));
$stmt = $conn->prepare(
    "INSERT INTO otp_codes (phone, otp, type, expires_at) VALUES (?, ?, ?, ?)"
);
$stmt->bind_param('ssss', $phone, $otpValue, $type, $expiresAt);
$stmt->execute();
$stmt->close();

http_response_code(200);
echo json_encode([
    'status'  => 'success',
    'message' => 'OTP sent successfully',
]);
