<?php
/**
 * verify_otp.php  — Index Solar
 *
 * Verifies the OTP that was sent via send_otp.php.
 * Stores the user account in the database on success.
 *
 * Request (POST, application/x-www-form-urlencoded):
 *   phone            — 10-digit mobile number
 *   otp              — 6-digit code the user received via SMS
 *   password         — new account password (for REGISTRATION only)
 *   confirm_password — must match password (for REGISTRATION only)
 *   type             — REGISTRATION | LOGIN | PASSWORD_RESET (default: REGISTRATION)
 *
 * Response (JSON):
 *   { "status": "success", "message": "Registration successful" }
 *   { "status": "error",   "message": "..." }
 */

header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// ── Config ─────────────────────────────────────────────────────────────────
const DB_HOST = '192.168.1.10';
const DB_USER = 'admin';
const DB_PASS = 'zeroday3259';
const DB_NAME = 'dbsolar';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['status' => 'error', 'message' => 'Method not allowed']));
}

// ── Input ──────────────────────────────────────────────────────────────────
$phone    = trim($_POST['phone'] ?? '');
$otp      = trim($_POST['otp']   ?? '');
$password = $_POST['password']         ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$type     = strtoupper(trim($_POST['type'] ?? 'REGISTRATION'));

// Normalise phone: strip non-digits, leading 91/0, keep 10 digits
$phone = preg_replace('/\D/', '', $phone);
if (str_starts_with($phone, '91') && strlen($phone) === 12) {
    $phone = substr($phone, 2);
}
if (strlen($phone) > 10) {
    $phone = substr($phone, -10);
}
$phone = ltrim($phone, '0');

if (!preg_match('/^\d{10}$/', $phone) || strlen($otp) !== 6) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Invalid phone or OTP format']));
}

if ($type === 'REGISTRATION') {
    if (empty($password)) {
        http_response_code(400);
        exit(json_encode(['status' => 'error', 'message' => 'Password is required']));
    }
    if ($password !== $confirm) {
        http_response_code(400);
        exit(json_encode(['status' => 'error', 'message' => 'Passwords do not match']));
    }
    if (strlen($password) < 6) {
        http_response_code(400);
        exit(json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters']));
    }
}

// ── DB ─────────────────────────────────────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    exit(json_encode(['status' => 'error', 'message' => 'Database connection failed']));
}

// ── Verify OTP ─────────────────────────────────────────────────────────────
$phoneEsc = $conn->real_escape_string($phone);
$typeEsc  = $conn->real_escape_string($type);

$result = $conn->query("
    SELECT id, otp
    FROM   otp_codes
    WHERE  phone      = '$phoneEsc'
    AND    type       = '$typeEsc'
    AND    verified   = 0
    AND    expires_at > NOW()
    ORDER  BY created_at DESC
    LIMIT  1
");

if (!$result || $result->num_rows === 0) {
    $conn->close();
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'OTP expired or not found. Please request a new OTP.']));
}

$row = $result->fetch_assoc();

$storedOtp = (string) $row['otp'];
$looksLikeSession = !preg_match('/^\d{4,8}$/', $storedOtp);

if ($looksLikeSession) {
    $verifyUrl = 'https://2factor.in/API/V1/' . '52672d8c-26ec-11f1-bcb0-0200cd936042' . '/SMS/VERIFY/' . rawurlencode($storedOtp) . '/' . rawurlencode($otp);
    $verifyCh = curl_init($verifyUrl);
    curl_setopt($verifyCh, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($verifyCh, CURLOPT_TIMEOUT, 10);
    $verifyRaw = curl_exec($verifyCh);
    $verifyErr = curl_error($verifyCh);
    curl_close($verifyCh);

    if ($verifyErr || $verifyRaw === false) {
        $conn->close();
        http_response_code(502);
        exit(json_encode(['status' => 'error', 'message' => 'Could not verify OTP with SMS gateway']));
    }

    $verifyResp = json_decode($verifyRaw, true);
    if (!$verifyResp || ($verifyResp['Status'] ?? '') !== 'Success' || !str_contains(strtolower((string) ($verifyResp['Details'] ?? '')), 'otp matched')) {
        $conn->close();
        http_response_code(400);
        exit(json_encode(['status' => 'error', 'message' => 'Invalid OTP. Please try again.']));
    }
} elseif ($storedOtp !== $otp) {
    $conn->close();
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Invalid OTP. Please try again.']));
}

// Mark OTP as used
$otpId = (int) $row['id'];
$conn->query("UPDATE otp_codes SET verified = 1 WHERE id = $otpId");

// ── Registration: create user account ─────────────────────────────────────
if ($type === 'REGISTRATION') {
    // Check if account already exists and is verified
    $checkExisting = $conn->query(
        "SELECT id FROM users WHERE (phone = '$phoneEsc' OR username = '$phoneEsc') AND is_verified = 1 LIMIT 1"
    );
    if ($checkExisting && $checkExisting->num_rows > 0) {
        $conn->close();
        http_response_code(400);
        exit(json_encode(['status' => 'error', 'message' => 'This phone number is already registered. Please log in.']));
    }

    // Hash password
    $hashed = password_hash($password, PASSWORD_BCRYPT);

    // Insert into users table (owner role)
    // username = phone, email = '', role = 'customer', phone = $phone, is_verified = 1
    $stmt = $conn->prepare(
        "INSERT INTO users (username, password, email, role, dealer_id, phone, is_verified)
         VALUES (?, ?, '', 'customer', '', ?, 1)
         ON DUPLICATE KEY UPDATE password = VALUES(password), phone = VALUES(phone), is_verified = 1"
    );
    $stmt->bind_param('sss', $phone, $hashed, $phone);
    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        $conn->close();
        error_log("[verify_otp] INSERT users failed: $err");
        http_response_code(500);
        exit(json_encode(['status' => 'error', 'message' => 'Account creation failed. Please try again.']));
    }
    $stmt->close();

    error_log("[verify_otp] Registration successful for phone $phone");
    $conn->close();

    http_response_code(200);
    exit(json_encode([
        'status'  => 'success',
        'message' => 'Registration successful',
        'phone'   => $phone,
    ]));
}

// ── LOGIN / PASSWORD_RESET — just confirm OTP is valid ─────────────────────
$conn->close();
http_response_code(200);
echo json_encode([
    'status'  => 'success',
    'message' => 'OTP verified successfully',
    'phone'   => $phone,
]);
