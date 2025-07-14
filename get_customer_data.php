<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'DB connection failed']));
}

$serial = $_GET['serial'] ?? null;
$appuser = $_GET['appuser'] ?? null;
$phone = $_GET['phone'] ?? null;

$serials = [];

if (!$serial && !$appuser && !$phone) {
    die(json_encode(['status' => 'error', 'message' => 'Missing parameter']));
}

// 1. If appuser is dealer_id → look up users under this dealer
if ($appuser) {
    $dealer_sql = "SELECT phone FROM users WHERE dealer_id = '$appuser' AND phone IS NOT NULL";
    $dealer_res = $conn->query($dealer_sql);
    $dealer_phones = [];

    if ($dealer_res && $dealer_res->num_rows > 0) {
        while ($row = $dealer_res->fetch_assoc()) {
            $dealer_phones[] = $row['phone'];
        }

        $dealer_phones_str = "'" . implode("','", array_map(fn($p) => $conn->real_escape_string($p), $dealer_phones)) . "'";
        $sql = "SELECT * FROM inverter_data_now WHERE phone IN ($dealer_phones_str)";
        $result = $conn->query($sql);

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
        exit;
    }
}

// 2. Legacy path — fallback (serial / appuser / phone)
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
