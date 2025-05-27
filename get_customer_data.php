<?php
// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database credentials
$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

// Create connection
$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'status' => 'error', 
        'message' => 'Database connection failed: ' . $conn->connect_error,
        'debug' => ['host' => $host, 'user' => $user, 'db' => $dbname]
    ]));
}

// Get and sanitize parameters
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

$appusers = [];
if ($phone) {
    $sqlAppusers = "SELECT DISTINCT Appuser FROM customer_data WHERE Phone = '$phone'";
    $resAppusers = $conn->query($sqlAppusers);
    if ($resAppusers) {
        while ($row = $resAppusers->fetch_assoc()) {
            $appusers[] = $row['Appuser'];
        }
    }
}

$serials = [];
if (!empty($appusers)) {
    $quotedAppusers = array_map(fn($a) => "'" . $conn->real_escape_string($a) . "'", $appusers);
    $appuserList = implode(",", $quotedAppusers);
    $sqlSerials = "SELECT DISTINCT Serial FROM customer_data WHERE Appuser IN ($appuserList)";
    $resSerials = $conn->query($sqlSerials);
    if ($resSerials) {
        while ($row = $resSerials->fetch_assoc()) {
            $serials[] = $row['Serial'];
        }
    }
}

if ($serial) {
    $serials[] = $serial;
}

if ($appuser) {
    $escapedAppuser = $conn->real_escape_string($appuser);
    $sqlSerials = "SELECT DISTINCT Serial FROM customer_data WHERE Appuser = '$escapedAppuser'";
    $resSerials = $conn->query($sqlSerials);
    if ($resSerials) {
        while ($row = $resSerials->fetch_assoc()) {
            $serials[] = $row['Serial'];
        }
    }
}

// Also get serials directly from inverter_data_now if phone is provided
if ($phone) {
    $sqlNowSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$phone'";
    $resNowSerials = $conn->query($sqlNowSerials);
    if ($resNowSerials) {
        while ($row = $resNowSerials->fetch_assoc()) {
            $serials[] = $row['serial'];
        }
    }
}

$serials = array_unique($serials);

if (empty($serials)) {
    echo json_encode([
        'status' => 'success',
        'records' => 0,
        'data' => []
    ]);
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

// Return response
echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
