<?php
/**
 * app_login.php — Flutter app login endpoint
 * Authenticates directly against MySQL (dbsolar).
 * No Node.js / PostgreSQL backend involved.
 *
 * POST: phone, password
 * Returns: { success, role, name, dealer_code, phone, message }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

error_reporting(0);
ini_set('display_errors', 0);

$raw   = file_get_contents('php://input');
$body  = json_decode($raw, true) ?: [];
$phone    = trim((string)($_POST['phone']    ?? $body['phone']    ?? ''));
$password = trim((string)($_POST['password'] ?? $body['password'] ?? ''));

if (empty($phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Phone and password are required']);
    exit;
}

@mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}
$conn->set_charset('utf8mb4');

// ── Phone variants ────────────────────────────────────────────────
$clean = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
$variants = array_values(array_unique([
    $phone, $raw10, '+91' . $raw10, '91' . $raw10, '0' . $raw10
]));
$vEsc = [];
foreach ($variants as $v) {
    $vEsc[] = "'" . $conn->real_escape_string($v) . "'";
}
$inSql = implode(',', $vEsc);

// ── Helper: verify password (bcrypt or plain) ────────────────────
function checkPass(string $input, string $stored): bool {
    if (preg_match('/^\$2[ayb]\$/', $stored)) {
        return password_verify($input, $stored);
    }
    return $input === $stored;
}

// ── 1. Manufacturer hardcoded login ──────────────────────────────
if ($raw10 === '9349299199' && $password === '!stm_solar_production!') {
    $conn->close();
    echo json_encode(['success' => true, 'role' => 'manufacturer', 'name' => 'Manufacturer',
                      'phone' => $raw10, 'dealer_code' => '']);
    exit;
}

// ── 2. Installer / Dealer login (dealer_data table) ──────────────
$res = $conn->query("SELECT * FROM dealer_data WHERE phone IN ($inSql) LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    if (!empty($row['password']) && checkPass($password, $row['password'])) {
        $conn->close();
        echo json_encode([
            'success'     => true,
            'role'        => 'installer',
            'name'        => $row['name'] ?? $row['company_name'] ?? $raw10,
            'dealer_code' => $row['dealer_code'] ?? '',
            'phone'       => $raw10,
            'company_name'  => $row['company_name'] ?? '',
            'support_phone' => $row['support_phone'] ?? $raw10,
            'message'     => 'Login successful',
        ]);
        exit;
    }
}

// ── 3. User table login (customers + installers stored here) ─────
$res = $conn->query("SELECT * FROM users WHERE phone IN ($inSql) OR username IN ($inSql) LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    if (!empty($row['password']) && checkPass($password, $row['password'])) {
        $role = $row['role'] ?? 'customer';
        $dealerCode = $row['dealer_id'] ?? '';

        // If installer role but no dealer_data row yet, create it now
        if (($role === 'installer' || $role === 'dealer') && !empty($dealerCode)) {
            $dcEsc  = $conn->real_escape_string($dealerCode);
            $nmEsc  = $conn->real_escape_string($row['username'] ?? $raw10);
            $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone)
                          VALUES ('$dcEsc','$raw10','$nmEsc','$nmEsc','$raw10')
                          ON DUPLICATE KEY UPDATE phone='$raw10', name=VALUES(name)");
        }

        // Auto-generate dealer code for installer with no code
        if (($role === 'installer' || $role === 'dealer') && empty($dealerCode)) {
            $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $newCode = 'IDX';
            for ($i = 0; $i < 5; $i++) $newCode .= $chars[random_int(0, strlen($chars)-1)];
            $uid  = (int)$row['id'];
            $dcEsc = $conn->real_escape_string($newCode);
            $nmEsc = $conn->real_escape_string($row['username'] ?? $raw10);
            $conn->query("UPDATE users SET dealer_id='$dcEsc' WHERE id=$uid");
            $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone)
                          VALUES ('$dcEsc','$raw10','$nmEsc','$nmEsc','$raw10')
                          ON DUPLICATE KEY UPDATE phone='$raw10'");
            $dealerCode = $newCode;
        }

        $conn->close();
        echo json_encode([
            'success'     => true,
            'role'        => $role,
            'name'        => $row['username'] ?? $raw10,
            'dealer_code' => $dealerCode,
            'phone'       => $raw10,
            'message'     => 'Login successful',
        ]);
        exit;
    }
}

// ── 4. Customer-only login: check customer_data by phone ─────────
$res = $conn->query("SELECT * FROM customer_data WHERE Phone IN ($inSql) LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    $apppass = $row['Apppass'] ?? '';
    if (!empty($apppass) && checkPass($password, $apppass)) {
        $conn->close();
        echo json_encode([
            'success' => true,
            'role'    => 'customer',
            'name'    => $row['Customer'] ?? $raw10,
            'phone'   => $raw10,
            'dealer_code' => '',
            'message' => 'Login successful',
        ]);
        exit;
    }
}

// ── 5. Cross-App Login: Check Cloud Backend ───────────────────────
// Allows accounts from Index Care / Support Backend to seamlessly log in
// and auto-provisions them into MySQL.
try {
    $e164Phone = '+91' . $raw10;
    $ch = curl_init('https://api.indexinformatics.in/api/auth/login');
    $payload = json_encode(['phoneNumber' => $e164Phone, 'password' => $password]);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 4,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $careResp = curl_exec($ch);
    curl_close($ch);

    if ($careResp) {
        $careData = json_decode($careResp, true);
        if (($careData['success'] ?? false) === true) {
            $userObj = $careData['data']['user'] ?? $careData['user'] ?? [];
            $rolesList = is_array($userObj['roles'] ?? null) ? $userObj['roles'] : [];
            $rawRole = strtolower($userObj['activeRole'] ?? $userObj['role'] ?? ($rolesList[0] ?? 'customer'));

            $isInstaller = ($rawRole === 'installer' || $rawRole === 'dealer' || in_array('INSTALLER', $rolesList));
            $role = $isInstaller ? 'installer' : 'customer';

            $userName  = $conn->real_escape_string($userObj['name'] ?? $raw10);
            $userPhone = $conn->real_escape_string($raw10);
            $hashedPwd = $conn->real_escape_string(password_hash($password, PASSWORD_BCRYPT));
            $emailVal  = $conn->real_escape_string($userObj['email'] ?? '');

            $dealerCode = '';
            if ($isInstaller) {
                // Check if existing dealer code
                $dRes = $conn->query("SELECT dealer_code FROM dealer_data WHERE phone = '$userPhone' LIMIT 1");
                if ($dRes && $dRow = $dRes->fetch_assoc()) {
                    $dealerCode = $dRow['dealer_code'];
                }
                if (empty($dealerCode)) {
                    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                    $newCode = 'IDX';
                    for ($i = 0; $i < 5; $i++) $newCode .= $chars[random_int(0, strlen($chars)-1)];
                    $dealerCode = $newCode;
                }
                $dcEsc = $conn->real_escape_string($dealerCode);

                // Auto-create in users and dealer_data
                $conn->query("INSERT INTO users (username, phone, email, password, role, dealer_id, is_verified)
                              VALUES ('$userName', '$userPhone', '$emailVal', '$hashedPwd', 'installer', '$dcEsc', 1)
                              ON DUPLICATE KEY UPDATE password = '$hashedPwd', role = 'installer', dealer_id = '$dcEsc'");

                $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone, password, email)
                              VALUES ('$dcEsc', '$userPhone', '$userName', '$userName', '$userPhone', '$hashedPwd', '$emailVal')
                              ON DUPLICATE KEY UPDATE password = '$hashedPwd', name = '$userName'");
            } else {
                // Auto-create customer in users
                $conn->query("INSERT INTO users (username, phone, email, password, role, is_verified)
                              VALUES ('$userName', '$userPhone', '$emailVal', '$hashedPwd', 'customer', 1)
                              ON DUPLICATE KEY UPDATE password = '$hashedPwd'");
            }

            $conn->close();
            echo json_encode([
                'success'     => true,
                'role'        => $role,
                'name'        => $userObj['name'] ?? $raw10,
                'phone'       => $raw10,
                'dealer_code' => $dealerCode,
                'message'     => 'Login successful',
            ]);
            exit;
        }
    }
} catch (Exception $e) {
    // Non-blocking fallback
}

$conn->close();
echo json_encode(['success' => false, 'message' => 'Invalid phone number or password']);
?>
