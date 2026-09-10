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
$compEsc    = $conn->real_escape_string($companyName);
$suppEsc    = $conn->real_escape_string($suppPhone ?: $raw10);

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

// ── 1. Dynamic Insert into `users` table ─────────────────────────
$userCols = [];
$uRes = $conn->query("SHOW COLUMNS FROM `users`");
if ($uRes) {
    while ($uRow = $uRes->fetch_assoc()) {
        $userCols[] = strtolower($uRow['Field']);
    }
}

$uInsCols = ['username', 'phone', 'password', 'role'];
$uInsVals = ["'$nameEsc'", "'$phoneEsc'", "'$hashEsc'", "'$roleEsc'"];

if (in_array('email', $userCols)) {
    $uInsCols[] = 'email';
    $uInsVals[] = "'$emailEsc'";
}
if (in_array('dealer_id', $userCols)) {
    $uInsCols[] = 'dealer_id';
    $uInsVals[] = "'$dcEsc'";
}
if (in_array('is_verified', $userCols)) {
    $uInsCols[] = 'is_verified';
    $uInsVals[] = '1';
}

$uColSql = implode(',', $uInsCols);
$uValSql = implode(',', $uInsVals);
$conn->query("INSERT INTO `users` ($uColSql) VALUES ($uValSql)");

// ── 2. Dynamic Insert into `dealer_data` for Installers ──────────
if (!empty($dealerCode)) {
    $dealerCols = [];
    $cRes = $conn->query("SHOW COLUMNS FROM `dealer_data`");
    if ($cRes) {
        while ($cRow = $cRes->fetch_assoc()) {
            $dealerCols[] = strtolower($cRow['Field']);
        }
    }

    $dInsCols = ['dealer_code', 'phone', 'name', 'password'];
    $dInsVals = ["'$dcEsc'", "'$phoneEsc'", "'$nameEsc'", "'$hashEsc'"];

    if (in_array('email', $dealerCols)) {
        $dInsCols[] = 'email';
        $dInsVals[] = "'$emailEsc'";
    }
    if (in_array('company_name', $dealerCols)) {
        $dInsCols[] = 'company_name';
        $dInsVals[] = "'$compEsc'";
    }
    if (in_array('support_phone', $dealerCols)) {
        $dInsCols[] = 'support_phone';
        $dInsVals[] = "'$suppEsc'";
    }
    if (in_array('is_verified', $dealerCols)) {
        $dInsCols[] = 'is_verified';
        $dInsVals[] = '1';
    }

    $dColSql = implode(',', $dInsCols);
    $dValSql = implode(',', $dInsVals);
    $conn->query("INSERT INTO `dealer_data` ($dColSql) VALUES ($dValSql)
                  ON DUPLICATE KEY UPDATE phone='$phoneEsc', name='$nameEsc', password='$hashEsc'");
} else {
    // If registering as owner/customer, strictly remove any stale dealer_data entry
    $conn->query("DELETE FROM `dealer_data` WHERE phone IN ($inSql)");
    $dealerCode = '';
}

// ── 3. Active Sync to Index Care Backend (Node.js/Postgres) ──────
$supportBackendUrl = getenv('SUPPORT_APP_API_URL') ?: 'https://api.indexinformatics.in/api';
$syncPayload = json_encode([
    'phone'    => $raw10,
    'password' => $password,
    'name'     => $name,
    'email'    => $email,
    'role'     => ($role === 'installer' || $role === 'dealer') ? 'installer' : 'customer'
]);

$ch = curl_init($supportBackendUrl . '/auth/sync-from-solar');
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

$conn->close();

$isFinalInstaller = ($role === 'installer' || $role === 'dealer');
echo json_encode([
    'success'     => true,
    'role'        => $isFinalInstaller ? 'installer' : 'customer',
    'name'        => $name,
    'phone'       => $raw10,
    'dealer_code' => $isFinalInstaller ? $dealerCode : '',
    'message'     => 'Account created successfully',
]);
?>
