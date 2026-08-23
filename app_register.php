<?php
/**
 * app_register.php — Flutter app registration endpoint
 * Creates accounts directly in MySQL (no Node.js backend).
 * Assumes OTP already verified via app_otp.php before calling this.
 *
 * POST: phone, password, name, role (owner|installer),
 *       company_name (installer only), support_phone (installer only)
 * Returns: { success, role, dealer_code, name, phone, message }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

error_reporting(0);
ini_set('display_errors', 0);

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
if (!in_array($role, ['owner', 'installer', 'dealer', 'customer'])) {
    $role = 'owner';
}

@mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}
$conn->set_charset('utf8mb4');

// ── Ensure extra columns exist safely ─────────────────────────────
@$conn->query("ALTER TABLE `dealer_data` ADD COLUMN `company_name` VARCHAR(150) DEFAULT NULL");
@$conn->query("ALTER TABLE `dealer_data` ADD COLUMN `support_phone` VARCHAR(50) DEFAULT NULL");

// ── Phone normalise ───────────────────────────────────────────────
$clean = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
$variants = array_values(array_unique([$phone, $raw10, '+91'.$raw10, '91'.$raw10, '0'.$raw10]));
$vEsc = [];
foreach ($variants as $v) {
    $vEsc[] = "'" . $conn->real_escape_string($v) . "'";
}
$inSql = implode(',', $vEsc);

// ── Check already registered ──────────────────────────────────────
$exists = $conn->query("SELECT id FROM users WHERE phone IN ($inSql) LIMIT 1");
if ($exists && $exists->num_rows > 0) {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'An account with this phone number already exists. Please login.']);
    exit;
}

// ── Defaults ──────────────────────────────────────────────────────
if (empty($name))        $name = $raw10;
if (empty($companyName)) $companyName = $name;
if (empty($suppPhone))   $suppPhone = $raw10;
if (empty($email))       $email = '';

$hashedPwd  = password_hash($password, PASSWORD_BCRYPT);
$phoneEsc   = $conn->real_escape_string($raw10);
$nameEsc    = $conn->real_escape_string($name);
$emailEsc   = $conn->real_escape_string($email);
$hashEsc    = $conn->real_escape_string($hashedPwd);
$roleEsc    = $conn->real_escape_string($role === 'installer' ? 'installer' : 'customer');

// ── Generate dealer code for installers ──────────────────────────
$dealerCode = '';
if ($role === 'installer' || $role === 'dealer') {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = 'IDX';
        for ($i = 0; $i < 5; $i++) $code .= $chars[random_int(0, strlen($chars)-1)];
        $chk = $conn->query("SELECT dealer_code FROM dealer_data WHERE dealer_code='$code' LIMIT 1");
    } while ($chk && $chk->num_rows > 0);
    $dealerCode = $code;
}

$dcEsc = $conn->real_escape_string($dealerCode);

// ── Insert into users ─────────────────────────────────────────────
$insertUser = $conn->query("INSERT INTO users (username, phone, email, password, role, dealer_id, is_verified)
              VALUES ('$nameEsc', '$phoneEsc', '$emailEsc', '$hashEsc', '$roleEsc', '$dcEsc', 1)");

if (!$insertUser) {
    // Fallback without dealer_id / is_verified in case users table schema is simpler
    $conn->query("INSERT INTO users (username, phone, email, password, role)
                  VALUES ('$nameEsc', '$phoneEsc', '$emailEsc', '$hashEsc', '$roleEsc')");
}

// ── Insert into dealer_data for installers ────────────────────────
if (!empty($dealerCode)) {
    $compEsc  = $conn->real_escape_string($companyName);
    $suppEsc  = $conn->real_escape_string($suppPhone ?: $raw10);
    @$conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone, password, email)
                  VALUES ('$dcEsc','$phoneEsc','$nameEsc','$compEsc','$suppEsc','$hashEsc','$emailEsc')
                  ON DUPLICATE KEY UPDATE phone='$phoneEsc', name='$nameEsc'");
}

// ── For Customers only: Sync phone number to Index Care ──────────
if ($role === 'owner' || $role === 'customer') {
    try {
        $ch = curl_init('https://api.indexinformatics.in/api/auth/register');
        $payload = json_encode([
            'phoneNumber' => '+91' . $raw10,
            'name'        => $name,
            'email'       => $email,
            'role'        => 'CUSTOMER',
        ]);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        @curl_exec($ch);
        @curl_close($ch);
    } catch (Exception $e) {}
}

$conn->close();

echo json_encode([
    'success'     => true,
    'role'        => $role,
    'name'        => $name,
    'phone'       => $raw10,
    'dealer_code' => $dealerCode,
    'message'     => 'Account created successfully',
]);
?>
