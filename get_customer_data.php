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
        'message' => 'Database connection failed: ' . $conn->connect_error,
    ]));
}

$serial = isset($_GET['serial']) ? $conn->real_escape_string($_GET['serial']) : null;
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone = isset($_GET['phone']) ? $conn->real_escape_string($_GET['phone']) : null;

$serials = [];

// If only appuser is given (e.g., dealer_id), try to resolve phone number
if ($appuser && !$serial && !$phone) {
    $sqlPhone = "SELECT phone FROM users WHERE dealer_id = '$appuser' AND phone IS NOT NULL LIMIT 1";
    $resPhone = $conn->query($sqlPhone);
    if ($resPhone && $resPhone->num_rows > 0) {
        $rowPhone = $resPhone->fetch_assoc();
        $phone = $rowPhone['phone'];
    }
}

// If phone is known (either directly or via dealer_id), fetch matching serials from inverter_data_now
if ($phone) {
    $sqlNowSerials = "SELECT * FROM inverter_data_now WHERE phone = '$phone'";
    $resNowSerials = $conn->query($sqlNowSerials);
    $data = [];

    if ($resNowSerials) {
        while ($row = $resNowSerials->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode([
            'status' => 'success',
            'records' => count($data),
            'data' => $data
        ], JSON_PRETTY_PRINT);
        $conn->close();
        exit;
    }
}

// If serial is given, fetch matching data
if ($serial) {
    $sqlData = "SELECT * FROM inverter_data_now WHERE serial = '$serial'";
    $resData = $conn->query($sqlData);
    $data = [];

    if ($resData) {
        while ($row = $resData->fetch_assoc()) {
            $data[] = $row;
        }
    }

    echo json_encode([
        'status' => 'success',
        'records' => count($data),
        'data' => $data
    ], JSON_PRETTY_PRINT);
    $conn->close();
    exit;
}

echo json_encode([
    'status' => 'success',
    'records' => 0,
    'data' => []
]);
$conn->close();
