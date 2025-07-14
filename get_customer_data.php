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
        'message' => 'Database connection failed: ' . $conn->connect_error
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

$serials = [];

// Get serials based on phone (from customer_data)
if ($phone) {
    $sqlAppusers = "SELECT DISTINCT Appuser FROM customer_data WHERE Phone = '$phone'";
    $resAppusers = $conn->query($sqlAppusers);
    $appusers = [];
    if ($resAppusers) {
        while ($row = $resAppusers->fetch_assoc()) {
            $appusers[] = $row['Appuser'];
        }
    }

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

    // Also get serials from inverter_data_now using phone
    $sqlNowSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone = '$phone'";
    $resNowSerials = $conn->query($sqlNowSerials);
    if ($resNowSerials) {
        while ($row = $resNowSerials->fetch_assoc()) {
            $serials[] = $row['serial'];
        }
    }
}

// Add serial directly if passed
if ($serial) {
    $serials[] = $serial;
}

// Get serials based on appuser (from customer_data)
if ($appuser) {
    $sqlSerials = "SELECT DISTINCT Serial FROM customer_data WHERE Appuser = '$appuser'";
    $resSerials = $conn->query($sqlSerials);
    if ($resSerials) {
        while ($row = $resSerials->fetch_assoc()) {
            $serials[] = $row['Serial'];
        }
    }

    // ALSO: Check if appuser is a dealer_id in users table
    $sqlUserSerials = "SELECT serial FROM users WHERE dealer_id = '$appuser'";
    $resUserSerials = $conn->query($sqlUserSerials);
    if ($resUserSerials) {
        while ($row = $resUserSerials->fetch_assoc()) {
            // Split comma-separated serials like 'invjson1,invjson2'
            $userSerials = explode(',', $row['serial']);
            foreach ($userSerials as $us) {
                $serials[] = trim($us);
            }
        }
    }
}

// Remove duplicates
$serials = array_unique($serials);

if (empty($serials)) {
    echo json_encode([
        'status' => 'success',
        'records' => 0,
        'data' => []
    ]);
    exit;
}

// Fetch data from inverter_data_now for those serials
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

// Output response
echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
