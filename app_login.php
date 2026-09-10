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

// ── 2. User table login (primary source of truth for accounts & roles) ─────
$res = $conn->query("SELECT * FROM users WHERE phone IN ($inSql) OR username IN ($inSql) LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    if (!empty($row['password']) && checkPass($password, $row['password'])) {
        $rawRole = strtolower(trim((string)($row['role'] ?? '')));
        $isInstaller = ($rawRole === 'installer' || $rawRole === 'dealer');

        if ($isInstaller) {
            $role = 'installer';
            $dealerCode = trim((string)($row['dealer_id'] ?? ''));

            // If installer role but no dealer_data row yet, create it now
            if (!empty($dealerCode)) {
                $dcEsc  = $conn->real_escape_string($dealerCode);
                $nmEsc  = $conn->real_escape_string($row['username'] ?? $raw10);
                $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone)
                              VALUES ('$dcEsc','$raw10','$nmEsc','$nmEsc','$raw10')
                              ON DUPLICATE KEY UPDATE phone='$raw10', name=VALUES(name)");
            }

            // Auto-generate dealer code for installer with no code
            if (empty($dealerCode)) {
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
        } else {
            // STRICT: Customer / Owner — NEVER return an installer dealer code!
            $role = 'customer';
            $dealerCode = '';

            // Clean up any stale dealer_data entry that might have been erroneously created for this customer
            $conn->query("DELETE FROM dealer_data WHERE phone IN ($inSql)");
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

// ── 3. Installer / Dealer login (only for installers stored in dealer_data) ──
$res = $conn->query("SELECT * FROM dealer_data WHERE phone IN ($inSql) LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    if (!empty($row['password']) && checkPass($password, $row['password'])) {
        $conn->close();
        echo json_encode([
            'success'       => true,
            'role'          => 'installer',
            'name'          => $row['name'] ?? $row['company_name'] ?? $raw10,
            'dealer_code'   => $row['dealer_code'] ?? '',
            'phone'         => $raw10,
            'company_name'  => $row['company_name'] ?? '',
            'support_phone' => $row['support_phone'] ?? $raw10,
            'message'       => 'Login successful',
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

$conn->close();
echo json_encode(['success' => false, 'message' => 'Invalid phone number or password']);
?>

