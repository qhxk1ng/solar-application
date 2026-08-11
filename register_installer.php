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

// ---------- Input ----------
$phone    = trim($_POST['phone']    ?? '');
$name     = trim($_POST['name']     ?? '');
$password = trim($_POST['password'] ?? '');
$email    = trim($_POST['email']    ?? 'no-email@example.com');

if (empty($phone) || empty($name) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Phone, name and password are required']);
    exit;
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
$placeholders = implode(',', array_fill(0, count($variants), '?'));
$types = str_repeat('s', count($variants));

// ---------- Check if phone already registered as dealer ----------
$stmt = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE phone IN ($placeholders) LIMIT 1");
$stmt->bind_param($types, ...$variants);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo json_encode([
        'success'        => true,
        'dealer_code'    => $row['dealer_code'],
        'installer_code' => $row['dealer_code'],
        'message'        => 'Already registered as installer',
        'already_exists' => true,
    ]);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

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
    $chk = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE dealer_code = ? LIMIT 1");
    $chk->bind_param('s', $dealerCode);
    $chk->execute();
    $exists = $chk->get_result()->num_rows > 0;
    $chk->close();
    if (!$exists) break;
    $dealerCode = generateCode($chars);
}

// ---------- Hash password ----------
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// ---------- Begin transaction ----------
$conn->begin_transaction();

try {
    // 1. Upsert into users table (for app login)
    $typesDouble = str_repeat('s', count($variants) * 2);
    $checkUser = $conn->prepare("SELECT id, role, is_verified FROM users WHERE phone IN ($placeholders) OR username IN ($placeholders) LIMIT 1");
    $paramsCheck = array_merge($variants, $variants);
    $checkUser->bind_param($typesDouble, ...$paramsCheck);
    $checkUser->execute();
    $resUser = $checkUser->get_result();
    $userRow = $resUser->fetch_assoc();
    $checkUser->close();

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
        "INSERT INTO dealer_data (dealer_code, phone, name, password, email)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE phone = VALUES(phone), name = VALUES(name), password = VALUES(password), email = VALUES(email)"
    );
    $ins2->bind_param('sssss', $dealerCode, $phone, $name, $hashedPassword, $email);
    $ins2->execute();
    $ins2->close();

    $conn->commit();

    echo json_encode([
        'success'     => true,
        'message'     => 'Installer registered successfully',
        'dealer_code' => $dealerCode,
        'phone'       => $phone,
        'name'        => $name,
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
