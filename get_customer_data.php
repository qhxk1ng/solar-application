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

$serials = [];

if ($serial) {
    $serials[] = $serial;
}

if ($phone) {
    $sql = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$phone'";
    $res = $conn->query($sql);
    while ($res && $row = $res->fetch_assoc()) {
        $serials[] = $row['serial'];
    }
}

if ($appuser) {
    // First, try to get phone from users using dealer_id
    $sqlPhone = "SELECT phone FROM users WHERE dealer_id = '$appuser' AND phone IS NOT NULL LIMIT 1";
    $resPhone = $conn->query($sqlPhone);
    if ($resPhone && $resPhone->num_rows > 0) {
        $row = $resPhone->fetch_assoc();
        $foundPhone = $conn->real_escape_string($row['phone']);

        // Now use phone to find serials in inverter_data_now
        $sqlSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$foundPhone'";
        $resSerials = $conn->query($sqlSerials);
        while ($resSerials && $row = $resSerials->fetch_assoc()) {
            $serials[] = $row['serial'];
        }
    }

    // Legacy: Also check customer_data table for appuser → serials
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
        'data' => [],
        'debug' => [
            'input_appuser' => $appuser,
            'input_phone' => $phone,
            'final_serials_checked' => $serials
        ]
    ]);
    exit;
}

// Fetch inverter data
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
