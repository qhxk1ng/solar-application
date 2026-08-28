<?php
/**
 * Sync app-created account credentials into the Solar PHP app's local users table.
 *
 * This allows a registration completed in the new Flutter app to also work for
 * the legacy PHP-based solar project and inverter local access flow.
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

function normalizePhone($phone) {
    $phone = trim((string) $phone);
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (strlen($phone) > 10 && strpos($phone, '91') === 0) {
        $phone = substr($phone, 2);
    }

    if (strlen($phone) > 10) {
        $phone = substr($phone, -10);
    }

    $phone = ltrim($phone, '0');
    return $phone;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Method not allowed']));
}

$phone = normalizePhone($_POST['phone'] ?? ($_GET['phone'] ?? ''));
$password = $_POST['password'] ?? ($_GET['password'] ?? '');
$name = trim((string) ($_POST['name'] ?? ($_GET['name'] ?? '')));
$email = trim((string) ($_POST['email'] ?? ($_GET['email'] ?? '')));
$roleRaw = trim(strtolower((string) ($_POST['role'] ?? ($_GET['role'] ?? 'customer'))));

// Additional address & profile fields sent directly from Flutter App
$addr1 = trim((string) ($_POST['addr1'] ?? ($_GET['addr1'] ?? '')));
$addr2 = trim((string) ($_POST['addr2'] ?? ($_GET['addr2'] ?? '')));
$city = trim((string) ($_POST['city'] ?? ($_GET['city'] ?? '')));
$district = trim((string) ($_POST['district'] ?? ($_GET['district'] ?? '')));
$state = trim((string) ($_POST['state'] ?? ($_GET['state'] ?? '')));
$pincode = trim((string) ($_POST['pincode'] ?? ($_GET['pincode'] ?? '')));
$capacity = trim((string) ($_POST['capacity'] ?? ($_GET['capacity'] ?? ($_POST['model'] ?? ($_GET['model'] ?? '')))));
$serial = trim((string) ($_POST['serial'] ?? ($_GET['serial'] ?? '')));

if (empty($phone)) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Phone number is required']));
}

if ($roleRaw === 'owner' || $roleRaw === 'customer' || $roleRaw === 'user') {
    $role = 'customer';
} else {
    $role = $roleRaw !== '' ? $roleRaw : 'customer';
}

$username = $name !== '' ? substr($name, 0, 50) : substr($phone, 0, 15);

$conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    http_response_code(500);
    exit(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

$phoneEsc = $conn->real_escape_string($phone);
$usernameEsc = $conn->real_escape_string($username);
$nameEsc = $conn->real_escape_string($name);
$emailEsc = $conn->real_escape_string($email);
$roleEsc = $conn->real_escape_string($role);

$raw10 = (strlen($phone) >= 10) ? substr($phone, -10) : $phone;
$vEsc = array_map(function($v) use ($conn) {
    return "'" . $conn->real_escape_string($v) . "'";
}, array_unique([
    $phone,
    $raw10,
    '+91' . $raw10,
    '91' . $raw10,
    '0' . $raw10,
    $phoneEsc
]));
$inSql = implode(',', $vEsc);

// Update or insert into users table if password is provided
if (!empty($password)) {
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $hashEsc = $conn->real_escape_string($hashedPassword);

    // Auto-migrate columns
    $conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS company_name VARCHAR(150) DEFAULT NULL");
    $conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS support_phone VARCHAR(50) DEFAULT NULL");

    $result = $conn->query("SELECT id, dealer_id FROM users WHERE phone IN ($inSql) OR username IN ($inSql) LIMIT 1");
    $dealerCode = trim((string)($_POST['dealer_code'] ?? $_GET['dealer_code'] ?? ''));

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userId = (int) $row['id'];
        if (empty($dealerCode) && !empty($row['dealer_id'])) {
            $dealerCode = $row['dealer_id'];
        }
        if (($role === 'installer' || $role === 'dealer') && (empty($dealerCode) || preg_match('/^\d+$/', $dealerCode))) {
            $dealerCode = 'IDX' . strtoupper(substr(md5($phone), 0, 5));
        }

        $dEsc = $conn->real_escape_string($dealerCode);
        $updateSql = "UPDATE users SET username = '$usernameEsc', password = '$hashEsc', email = '$emailEsc', role = '$roleEsc', phone = '$phoneEsc', dealer_id = '$dEsc', is_verified = 1 WHERE id = $userId";
        $conn->query($updateSql);
    } else {
        if (($role === 'installer' || $role === 'dealer') && (empty($dealerCode) || preg_match('/^\d+$/', $dealerCode))) {
            $dealerCode = 'IDX' . strtoupper(substr(md5($phone), 0, 5));
        }
        $dEsc = $conn->real_escape_string($dealerCode);
        $insertSql = "INSERT INTO users (username, password, email, role, dealer_id, phone, is_verified) VALUES ('$usernameEsc', '$hashEsc', '$emailEsc', '$roleEsc', '$dEsc', '$phoneEsc', 1)";
        $conn->query($insertSql);
    }

    // If role is installer/dealer, ensure row exists in dealer_data
    if ($role === 'installer' || $role === 'dealer') {
        $dEsc = $conn->real_escape_string($dealerCode);
        $compName = !empty($name) ? $conn->real_escape_string($name) : $phoneEsc;
        $suppPhone = !empty($phoneEsc) ? $phoneEsc : '';
        $insDealerSql = "INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone, password, email)
                         VALUES ('$dEsc', '$phoneEsc', '$usernameEsc', '$compName', '$suppPhone', '$hashEsc', '$emailEsc')
                         ON DUPLICATE KEY UPDATE 
                            name = VALUES(name), 
                            company_name = VALUES(company_name), 
                            support_phone = VALUES(support_phone),
                            password = VALUES(password),
                            email = VALUES(email)";
        $conn->query($insDealerSql);
    }
} else if (!empty($name)) {
    // If name is passed without password update (e.g. rename owner from profile), update or insert into users table
    $chkUser = $conn->query("SELECT id FROM users WHERE phone IN ($inSql) OR phone LIKE '%$raw10' OR username IN ($inSql) LIMIT 1");
    if ($chkUser && $chkUser->num_rows > 0) {
        $rowU = $chkUser->fetch_assoc();
        $uId = (int)$rowU['id'];
        $conn->query("UPDATE users SET username = '$nameEsc' WHERE id = $uId");
    } else {
        $conn->query("INSERT INTO users (username, phone, role, is_verified) VALUES ('$nameEsc', '$phoneEsc', 'customer', 1)");
    }
    // Also update customer_data and inverter_data_now customer name column for this phone
    $conn->query("UPDATE customer_data SET Customer = '$nameEsc' WHERE Phone IN ($inSql) OR Phone LIKE '%$raw10'");
    $conn->query("UPDATE inverter_data_now SET customer = '$nameEsc' WHERE phone IN ($inSql) OR phone LIKE '%$raw10'");
}

// 1. Update customer_data table (authoritative plant & address database)
$custUpdates = [];
if (!empty($name))     $custUpdates[] = "Customer = '$nameEsc'";
if (!empty($email))    $custUpdates[] = "Email = '$emailEsc'";
if (!empty($addr1))    $custUpdates[] = "Addrl1 = '" . $conn->real_escape_string($addr1) . "'";
if (!empty($city))     $custUpdates[] = "City = '" . $conn->real_escape_string($city) . "'";
if (!empty($district)) $custUpdates[] = "District = '" . $conn->real_escape_string($district) . "'";
if (!empty($state))    $custUpdates[] = "State = '" . $conn->real_escape_string($state) . "'";
if (!empty($pincode))  $custUpdates[] = "PIN = '" . $conn->real_escape_string($pincode) . "'";
if (!empty($capacity)) $custUpdates[] = "model = '" . $conn->real_escape_string($capacity) . "'";

if (!empty($custUpdates)) {
    if (!empty($serial)) {
        $whereCust = "Serial = '" . $conn->real_escape_string($serial) . "'";
    } else {
        $whereCust = "Phone IN ($inSql) OR Phone LIKE '%$raw10'";
    }
    $updateCustSql = "UPDATE customer_data SET " . implode(", ", $custUpdates) . " WHERE $whereCust";
    $conn->query($updateCustSql);
}

// 2. Update inverter_data_now with customer profile & address directly from the App
$nowUpdates = [];
if (!empty($name))     $nowUpdates[] = "customer = '$nameEsc'";
if (!empty($email))    $nowUpdates[] = "email = '$emailEsc'";
if (!empty($phone))    $nowUpdates[] = "phone = '$phoneEsc'";
if (!empty($addr1))    $nowUpdates[] = "addrl1 = '" . $conn->real_escape_string($addr1) . "'";
if (!empty($addr2))    $nowUpdates[] = "addrl2 = '" . $conn->real_escape_string($addr2) . "'";
if (!empty($city))     $nowUpdates[] = "city = '" . $conn->real_escape_string($city) . "'";
if (!empty($district)) $nowUpdates[] = "district = '" . $conn->real_escape_string($district) . "'";
if (!empty($state))    $nowUpdates[] = "state = '" . $conn->real_escape_string($state) . "'";
if (!empty($pincode))  $nowUpdates[] = "pincode = '" . $conn->real_escape_string($pincode) . "'";
if (!empty($capacity)) $nowUpdates[] = "model = '" . $conn->real_escape_string($capacity) . "'";

if (!empty($nowUpdates)) {
    if (!empty($serial)) {
        $whereNow = "serial = '" . $conn->real_escape_string($serial) . "'";
    } else {
        $whereNow = "phone IN ($inSql) OR phone LIKE '%$raw10'";
    }
    $updateNowSql = "UPDATE inverter_data_now SET " . implode(", ", $nowUpdates) . " WHERE $whereNow";
    $conn->query($updateNowSql);
}

$conn->close();

http_response_code(200);
exit(json_encode([
    'success' => true,
    'message' => 'Local solar account and customer plant details synced',
    'phone' => $phone,
    'plant_name' => $name,
]));
?>
