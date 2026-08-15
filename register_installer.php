<?php
// register_installer.php — Unified installer registration endpoint
// Creates user account + dealer record atomically, auto-generates dealer code
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

error_reporting(0);
ini_set('display_errors', 0);

$servername = "192.168.1.10";
$dbuser     = "admin";
$dbpass     = "zeroday3259";
$dbname     = "dbsolar";

$conn = new mysqli($servername, $dbuser, $dbpass, $dbname);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
$conn->set_charset('utf8mb4');

// Ensure extra dealer columns exist
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS company_name VARCHAR(150) DEFAULT NULL");
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS support_phone VARCHAR(50) DEFAULT NULL");

// ---------- Input ----------
$phone        = trim($_POST['phone']         ?? ''); // Registration / Login phone number
$supportPhone = trim($_POST['support_phone'] ?? $_POST['company_phone'] ?? ''); // Customer-facing support helpline
$name         = trim($_POST['name']          ?? ''); // Installer personal/contact name
$companyName  = trim($_POST['company_name']   ?? ''); // Company / Business name
$password     = trim($_POST['password']      ?? '');
$email        = trim($_POST['email']         ?? 'no-email@example.com');

if (empty($phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Registration phone number and password are required']);
    $conn->close();
    exit;
}

if (empty($name)) {
    $name = !empty($companyName) ? $companyName : $phone;
}
if (empty($companyName)) {
    $companyName = $name;
}
if (empty($supportPhone)) {
    $supportPhone = $phone;
}

$cleanPhone = preg_replace('/\D/', '', (string)$phone);
$raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
$variants = array_values(array_unique([
    (string)$phone,
    $raw10,
    '+91' . $raw10,
    '91' . $raw10,
    '0' . $raw10,
]));
$vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
$inSql = implode(',', $vEscaped);

// ---------- Check if phone already registered as dealer ----------
$resDealer = $conn->query("SELECT dealer_code, name, company_name, support_phone FROM dealer_data WHERE phone IN ($inSql) LIMIT 1");
if ($resDealer && $rowDealer = $resDealer->fetch_assoc()) {
    echo json_encode([
        'success'        => true,
        'dealer_code'    => $rowDealer['dealer_code'],
        'installer_code' => $rowDealer['dealer_code'],
        'company_name'   => $rowDealer['company_name'] ?? $rowDealer['name'],
        'support_phone'  => $rowDealer['support_phone'] ?? $phone,
        'message'        => 'Already registered as installer',
        'already_exists' => true,
    ]);
    $conn->close();
    exit;
}

// ---------- Generate unique dealer code ----------
$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
function generateCode(string $chars): string {
    $code = 'IDX';
    for ($i = 0; $i < 5; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

$dealerCode = generateCode($chars);
for ($i = 0; $i < 20; $i++) {
    $dEsc = $conn->real_escape_string($dealerCode);
    $chk = $conn->query("SELECT dealer_code FROM dealer_data WHERE dealer_code = '$dEsc' LIMIT 1");
    if (!$chk || $chk->num_rows === 0) break;
    $dealerCode = generateCode($chars);
}

// ---------- Hash password ----------
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// ---------- Begin transaction ----------
$conn->begin_transaction();

try {
    // 1. Upsert into users table (for app login)
    $resUser = $conn->query("SELECT id, role, is_verified FROM users WHERE phone IN ($inSql) OR username IN ($inSql) LIMIT 1");
    $userRow = ($resUser && $resUser->num_rows > 0) ? $resUser->fetch_assoc() : null;

    if ($userRow && (int)$userRow['is_verified'] === 1 && strtolower((string)$userRow['role']) !== 'installer' && strtolower((string)$userRow['role']) !== 'dealer') {
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'message' => 'Phone number is already registered as a customer account. Please log in or use a different number.',
        ]);
        $conn->close();
        exit;
    }

    if (!$userRow) {
        $ins = $conn->prepare(
            "INSERT INTO users (username, password, email, role, dealer_id, phone, is_verified)
             VALUES (?, ?, ?, 'installer', ?, ?, 1)"
        );
        $ins->bind_param('sssss', $name, $hashedPassword, $email, $dealerCode, $phone);
        $ins->execute();
        $ins->close();
    } else {
        $userId = (int)$userRow['id'];
        $upd = $conn->prepare(
            "UPDATE users SET role = 'installer', username = ?, password = ?, dealer_id = ?, phone = ?, email = ? WHERE id = ?"
        );
        $upd->bind_param('sssssi', $name, $hashedPassword, $dealerCode, $phone, $email, $userId);
        $upd->execute();
        $upd->close();
    }

    // 2. Insert into dealer_data table
    $ins2 = $conn->prepare(
        "INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone, password, email)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE 
            phone = VALUES(phone), 
            name = VALUES(name), 
            company_name = VALUES(company_name), 
            support_phone = VALUES(support_phone), 
            password = VALUES(password), 
            email = VALUES(email)"
    );
    $ins2->bind_param('sssssss', $dealerCode, $phone, $name, $companyName, $supportPhone, $hashedPassword, $email);
    $ins2->execute();
    $ins2->close();

    $conn->commit();

    echo json_encode([
        'success'        => true,
        'message'        => 'Installer registered successfully',
        'dealer_code'    => $dealerCode,
        'installer_code' => $dealerCode,
        'phone'          => $phone,
        'support_phone'  => $supportPhone,
        'name'           => $name,
        'company_name'   => $companyName,
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed: ' . $e->getMessage(),
    ]);
}

$conn->close();
?>
