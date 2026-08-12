<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = '192.168.1.10';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

// Get parameters
$serial = isset($_GET['serial']) ? $conn->real_escape_string($_GET['serial']) : null;
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone = isset($_GET['phone']) ? $conn->real_escape_string($_GET['phone']) : null;

if (!$serial && !$appuser && !$phone) {
    die(json_encode(['status' => 'error', 'message' => 'Missing parameter: appuser, serial or phone required']));
}

$serials = [];

// 🔄 If dealer ID (appuser) is given, get serials via inverter_data_now
if ($appuser) {
    $sqlSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE dealercode = '$appuser'";
    $resSerials = $conn->query($sqlSerials);
    if ($resSerials) {
        while ($row = $resSerials->fetch_assoc()) {
            $serials[] = $row['serial'];
        }
    }
}

// Also get serials directly if phone is provided
if ($phone) {
    // Normalize phone number (strip +91, leading 0, non-digits)
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($cleanPhone) > 10 && strpos($cleanPhone, '91') === 0) {
        $cleanPhone = substr($cleanPhone, 2);
    }
    if (strlen($cleanPhone) > 10) {
        $cleanPhone = substr($cleanPhone, -10);
    }
    $cleanPhoneEsc = $conn->real_escape_string($cleanPhone);
    $phoneEsc = $conn->real_escape_string($phone);

    // Verify account exists in users or dealer_data before allowing login via get_customer_data
    $chkUser = $conn->query("SELECT id FROM users WHERE phone = '$phoneEsc' OR phone = '$cleanPhoneEsc' OR username = '$phoneEsc' OR username = '$cleanPhoneEsc' LIMIT 1");
    $chkDealer = $conn->query("SELECT dealer_code FROM dealer_data WHERE phone = '$phoneEsc' OR phone = '$cleanPhoneEsc' LIMIT 1");
    $accountExists = ($chkUser && $chkUser->num_rows > 0) || ($chkDealer && $chkDealer->num_rows > 0);

    if (!$accountExists && !$appuser && !$serial) {
        echo json_encode(['status' => 'success', 'records' => 0, 'data' => []]);
        exit;
    }

    // 1. Check inverter_data_now table
    $sqlNowSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$phone' OR phone = '$cleanPhoneEsc'";
    $resNowSerials = $conn->query($sqlNowSerials);
    if ($resNowSerials) {
        while ($row = $resNowSerials->fetch_assoc()) {
            if (!empty($row['serial'])) {
                $serials[] = $row['serial'];
            }
        }
    }

    // 2. Also check users table (user account to serial binding)
    $sqlUserSerials = "SELECT DISTINCT serial FROM users WHERE (phone = '$phone' OR phone = '$cleanPhoneEsc') AND serial IS NOT NULL AND serial != ''";
    $resUserSerials = $conn->query($sqlUserSerials);
    if ($resUserSerials) {
        while ($row = $resUserSerials->fetch_assoc()) {
            if (!empty($row['serial'])) {
                $serials[] = $row['serial'];
            }
        }
    }
}

// Also include any directly passed serial
if ($serial) {
    $serials[] = $serial;
}

$serials = array_unique($serials);

if (empty($serials)) {
    echo json_encode(['status' => 'success', 'records' => 0, 'data' => []]);
    exit;
}

$quotedSerials = array_map(fn($s) => "'" . $conn->real_escape_string($s) . "'", $serials);
$serialList = implode(",", $quotedSerials);
$sqlData = "SELECT * FROM inverter_data_now WHERE serial IN ($serialList)";
$result = $conn->query($sqlData);

$data = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

header('Cache-Control: public, max-age=15, stale-while-revalidate=60');

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
]);

$conn->close();
