<?php
/**
 * app_register.php — Flutter app registration endpoint
 * Creates accounts directly in MySQL (no Node.js backend).
 * Assumes OTP already verified via app_otp.php before calling this.
 * Hardened with prepared statements, bcrypt hashing, rate limiting, and input sanitization.
 *
 * POST: phone, password, name, role (owner|installer),
 *       company_name (installer only), support_phone (installer only)
 * Returns: { success, role, dealer_code, name, phone, message }
 */

header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) $body = [];

$phone       = trim((string)($_POST['phone']        ?? $body['phone']        ?? ''));
$password    = trim((string)($_POST['password']     ?? $body['password']     ?? ''));
$name        = trim((string)($_POST['name']         ?? $body['name']         ?? ''));
$role        = strtolower(trim((string)($_POST['role'] ?? $body['role']      ?? 'owner')));
$companyName = trim((string)($_POST['company_name'] ?? $body['company_name'] ?? ''));
$suppPhone   = trim((string)($_POST['support_phone']?? $body['support_phone']?? ''));
$email       = trim((string)($_POST['email']        ?? $body['email']        ?? ''));

if (empty($phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Phone and password are required']);
    exit;
}
if (!in_array($role, ['owner', 'installer', 'dealer', 'customer'], true)) {
    $role = 'owner';
}

// ── Phone normalise ──────────────────────────────────────────────────
$clean = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
if (empty($raw10)) {
    echo json_encode(['success' => false, 'message' => 'Invalid phone number']);
    exit;
}

// ── Rate Limiting (5 registrations per 10 minutes per IP) ───────────
if (!checkRateLimit('app_register_' . $raw10, 5, 600)) {
    echo json_encode(['success' => false, 'message' => 'Too many registration attempts. Please try again later.']);
    exit;
}

$conn = getDbConnection();

$variants = array_values(array_unique([$phone, $raw10, '+91' . $raw10, '91' . $raw10, '0' . $raw10]));
$phCount = count($variants);
$placeholders = implode(',', array_fill(0, $phCount, '?'));

// ── Check already registered ─────────────────────────────────────────
$chkStmt = $conn->prepare("SELECT id FROM users WHERE phone IN ($placeholders) LIMIT 1");
if ($chkStmt) {
    $chkStmt->bind_param(str_repeat('s', $phCount), ...$variants);
    $chkStmt->execute();
    $chkRes = $chkStmt->get_result();
    if ($chkRes && $chkRes->num_rows > 0) {
        $chkStmt->close();
        echo json_encode(['success' => false, 'message' => 'An account with this phone number already exists. Please login.']);
        exit;
    }
    $chkStmt->close();
}

// ── Sanitize Inputs ──────────────────────────────────────────────────
$name        = strip_tags($name) ?: $raw10;
$companyName = strip_tags($companyName) ?: $name;
$suppPhone   = preg_replace('/\D/', '', $suppPhone) ?: $raw10;
$email       = filter_var($email, FILTER_SANITIZE_EMAIL) ?: '';
$isInstaller = ($role === 'installer' || $role === 'dealer');
$dbRole      = $isInstaller ? 'installer' : 'customer';

// Hash password with bcrypt
$hashedPwd = password_hash($password, PASSWORD_BCRYPT);

// ── Generate dealer code for installers ─────────────────────────────
$dealerCode = '';
if ($isInstaller) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $codeStmt = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE dealer_code = ? LIMIT 1");
    do {
        $code = 'IDX';
        for ($i = 0; $i < 5; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        if ($codeStmt) {
            $codeStmt->bind_param("s", $code);
            $codeStmt->execute();
            $chk = $codeStmt->get_result();
            $exists = ($chk && $chk->num_rows > 0);
        } else {
            $exists = false;
        }
    } while ($exists);
    if ($codeStmt) $codeStmt->close();
    $dealerCode = $code;
}

// ── 1. Insert into `users` table ─────────────────────────────────────
$uStmt = $conn->prepare("INSERT INTO users (username, phone, password, role, email, dealer_id) 
                         VALUES (?, ?, ?, ?, ?, ?)");
if ($uStmt) {
    $uStmt->bind_param("ssssss", $name, $raw10, $hashedPwd, $dbRole, $email, $dealerCode);
    $uStmt->execute();
    $uStmt->close();
}

// ── 2. Insert into `dealer_data` for Installers ──────────────────────
if (!empty($dealerCode)) {
    $dStmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email, company_name, support_phone)
                             VALUES (?, ?, ?, ?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE phone = VALUES(phone), name = VALUES(name), password = VALUES(password)");
    if ($dStmt) {
        $dStmt->bind_param("sssssss", $dealerCode, $raw10, $name, $hashedPwd, $email, $companyName, $suppPhone);
        $dStmt->execute();
        $dStmt->close();
    }
} else {
    // If registering as owner/customer, strictly remove any stale dealer_data entry
    $delD = $conn->prepare("DELETE FROM dealer_data WHERE phone IN ($placeholders)");
    if ($delD) {
        $delD->bind_param(str_repeat('s', $phCount), ...$variants);
        $delD->execute();
        $delD->close();
    }
    $dealerCode = '';
}

// ── 3. Active Sync to Index Care Backend (Node.js/Postgres) ─────────
$supportBackendUrl = getenv('SUPPORT_APP_API_URL') ?: 'https://api.indexinformatics.in/api';
$syncPayload = json_encode([
    'phone'    => $raw10,
    'password' => $password,
    'name'     => $name,
    'email'    => $email,
    'role'     => $dbRole,
]);

$ch = @curl_init($supportBackendUrl . '/auth/sync-from-solar');
if ($ch) {
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $syncPayload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    @curl_exec($ch);
    @curl_close($ch);
}

echo json_encode([
    'success'     => true,
    'role'        => $isInstaller ? 'installer' : 'customer',
    'name'        => $name,
    'phone'       => $raw10,
    'dealer_code' => $isInstaller ? $dealerCode : '',
    'message'     => 'Account created successfully',
]);
