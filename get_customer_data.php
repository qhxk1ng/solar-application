<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

$serial = isset($_GET['serial']) ? $conn->real_escape_string($_GET['serial']) : null;
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone = isset($_GET['phone']) ? $conn->real_escape_string($_GET['phone']) : null;

if (!$serial && !$appuser && !$phone) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Missing parameter: appuser, serial or phone required',
        'received_params' => $_GET
    ]));
}

$serials = [];

// If serial is directly provided
if ($serial) {
    $serials[] = $serial;
}

// If phone is directly provided
if ($phone) {
    $sql = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$phone'";
    $res = $conn->query($sql);
    while ($res && $row = $res->fetch_assoc()) {
        $serials[] = $row['serial'];
    }
}

// If appuser is provided
if ($appuser) {
    // Try to find matching phone in users table via dealer_id
    $sqlPhone = "SELECT phone FROM users WHERE dealer_id = '$appuser' AND phone IS NOT NULL LIMIT 1";
    $resPhone = $conn->query($sqlPhone);
    if ($resPhone && $resPhone->num_rows > 0) {
        $row = $resPhone->fetch_assoc();
        $foundPhone = $conn->real_escape_string($row['phone']);

        // Now use this phone to find inverters in inverter_data_now
        $sql = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$foundPhone'";
        $res = $conn->query($sql);
        while ($res && $row = $res->fetch_assoc()) {
            $serials[] = $row['serial'];
        }
    }

    // Old fallback logic: if appuser exists in customer_data
    $sql = "SELECT DISTINCT Serial FROM customer_data WHERE Appuser = '$appuser'";
    $res = $conn->query($sql);
    while ($res && $row = $res->fetch_assoc()) {
        $serials[] = $row['Serial'];
    }
}

$serials = array_filter(array_unique($serials));
if (empty($serials)) {
    echo json_encode([
        'status' => 'success',
        'records' => 0,
        'data' => []
    ]);
    exit;
}

// Now fetch data from inverter_data_now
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

// Output final data
echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
