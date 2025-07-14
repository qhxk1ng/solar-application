<?php
// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// DB credentials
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
    ]));
}

$serials = [];

// 1. If phone is given, get related Appusers
$appusers = [];
if ($phone) {
    $res = $conn->query("SELECT DISTINCT Appuser FROM customer_data WHERE Phone = '$phone'");
    while ($row = $res->fetch_assoc()) {
        $appusers[] = $row['Appuser'];
    }
}

// 2. Get serials from those Appusers
if (!empty($appusers)) {
    $inList = implode(",", array_map(fn($a) => "'$a'", $appusers));
    $res = $conn->query("SELECT DISTINCT Serial FROM customer_data WHERE Appuser IN ($inList)");
    while ($row = $res->fetch_assoc()) {
        $serials[] = $row['Serial'];
    }
}

// 3. Direct serial from ?serial
if ($serial) {
    $serials[] = $serial;
}

// 4. Lookup by Appuser as actual Appuser (existing behavior)
if ($appuser) {
    $res = $conn->query("SELECT DISTINCT Serial FROM customer_data WHERE Appuser = '$appuser'");
    while ($row = $res->fetch_assoc()) {
        $serials[] = $row['Serial'];
    }
}

// 5. New — Treat appuser as dealer_id if nothing returned so far
if ($appuser && empty($serials)) {
    $res = $conn->query("SELECT serial FROM users WHERE dealer_id = '$appuser'");
    while ($row = $res->fetch_assoc()) {
        if (!empty($row['serial'])) {
            // Handle possible CSV values
            $parts = explode(",", $row['serial']);
            foreach ($parts as $s) {
                $serials[] = trim($s);
            }
        }
    }
}

// 6. Also check inverter_data_now for phone matches
if ($phone) {
    $res = $conn->query("SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$phone'");
    while ($row = $res->fetch_assoc()) {
        $serials[] = $row['serial'];
    }
}

$serials = array_unique(array_filter($serials));

if (empty($serials)) {
    echo json_encode([
        'status' => 'success',
        'records' => 0,
        'data' => []
    ]);
    exit;
}

// Now fetch data
$inList = implode(",", array_map(fn($s) => "'" . $conn->real_escape_string($s) . "'", $serials));
$res = $conn->query("SELECT * FROM inverter_data_now WHERE serial IN ($inList)");

$data = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
}

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
