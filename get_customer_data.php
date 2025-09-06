<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

// Get parameters
$serial  = isset($_GET['serial']) ? $conn->real_escape_string($_GET['serial']) : null;
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone   = isset($_GET['phone']) ? $conn->real_escape_string($_GET['phone']) : null;

if (!$serial && !$appuser && !$phone) {
    die(json_encode(['status' => 'error', 'message' => 'Missing parameter: appuser, serial or phone required']));
}

$serialsAppuser = [];
$serialsPhone   = [];

// 🔄 If dealer ID (appuser) is given, get serials via inverter_data_now
if ($appuser) {
    $sqlSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE dealercode = '$appuser'";
    $resSerials = $conn->query($sqlSerials);
    if ($resSerials) {
        while ($row = $resSerials->fetch_assoc()) {
            $serialsAppuser[] = $row['serial'];
        }
    }
}

// Also get serials directly if phone is provided
if ($phone) {
    $sqlNowSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$phone'";
    $resNowSerials = $conn->query($sqlNowSerials);
    if ($resNowSerials) {
        while ($row = $resNowSerials->fetch_assoc()) {
            $serialsPhone[] = $row['serial'];
        }
    }
}

// Also include any directly passed serial
$serialsDirect = [];
if ($serial) {
    $serialsDirect[] = $serial;
}

// ✅ FIX: Decide final serials list
if ($appuser && $phone) {
    // intersection of dealer + phone
    $serials = array_intersect($serialsAppuser, $serialsPhone);
} elseif ($appuser) {
    $serials = $serialsAppuser;
} elseif ($phone) {
    $serials = $serialsPhone;
} else {
    $serials = $serialsDirect;
}

$serials = array_unique(array_merge($serials, $serialsDirect));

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

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
