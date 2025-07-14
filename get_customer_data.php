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
$serials = [];

// STEP 1: Check if appuser is a dealer_id in users table
if ($appuser) {
    $checkDealerSql = "SELECT phone FROM users WHERE dealer_id = '$appuser' AND phone IS NOT NULL";
    $resDealer = $conn->query($checkDealerSql);
    if ($resDealer && $resDealer->num_rows > 0) {
        $dealer = $resDealer->fetch_assoc();
        $dealerPhone = $dealer['phone'];

        // Use the dealer's phone number to fetch inverter serials
        $sqlNowSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$dealerPhone'";
        $resNowSerials = $conn->query($sqlNowSerials);
        if ($resNowSerials) {
            while ($row = $resNowSerials->fetch_assoc()) {
                $serials[] = $row['serial'];
            }
        }
    }
}

// STEP 2: If phone is directly provided, use it to find Appusers and serials
if ($phone) {
    $sqlAppusers = "SELECT DISTINCT Appuser FROM customer_data WHERE Phone = '$phone'";
    $resAppusers = $conn->query($sqlAppusers);
    if ($resAppusers) {
        while ($row = $resAppusers->fetch_assoc()) {
            $appusers[] = $row['Appuser'];
        }
    }
}

// STEP 3: Get serials from those appusers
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

// STEP 4: If serial provided directly
if ($serial) {
    $serials[] = $serial;
}

// STEP 5: If appuser is not a dealer_id, use it as a customer appuser
if ($appuser && empty($serials)) {
    $sqlSerials = "SELECT DISTINCT Serial FROM customer_data WHERE Appuser = '$appuser'";
    $resSerials = $conn->query($sqlSerials);
    if ($resSerials) {
        while ($row = $resSerials->fetch_assoc()) {
            $serials[] = $row['Serial'];
        }
    }
}

// STEP 6: If phone is provided, also check inverter_data_now directly
if ($phone) {
    $sqlNowSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$phone'";
    $resNowSerials = $conn->query($sqlNowSerials);
    if ($resNowSerials) {
        while ($row = $resNowSerials->fetch_assoc()) {
            $serials[] = $row['serial'];
        }
    }
}

// Clean duplicates
$serials = array_unique($serials);

if (empty($serials)) {
    echo json_encode([
        'status' => 'success',
        'records' => 0,
        'data' => []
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

// Return final response
echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
