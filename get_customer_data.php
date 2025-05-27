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

// If searching by phone, get Customer name first
if ($phone) {
    $q = "SELECT Appuser FROM customer_data WHERE Phone = '$phone' LIMIT 1";
    $res = $conn->query($q);
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $appuser = $conn->real_escape_string($row['Appuser']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Phone not found']);
        exit;
    }
}

// Build query to search inverter_data JSON
$conditions = [];
if ($serial) {
    $conditions[] = "JSON_UNQUOTE(data->'$.Serial') = '$serial'";
}
if ($appuser) {
    $conditions[] = "JSON_UNQUOTE(data->'$.Customer') = '$appuser'";
}

$sql = "SELECT serial, data FROM inverter_data WHERE " . implode(' OR ', $conditions);
$result = $conn->query($sql);

if (!$result) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Query failed: ' . $conn->error,
        'sql' => $sql
    ]));
}

$data = [];
while ($row = $result->fetch_assoc()) {
    $json = json_decode($row['data'], true);
    if ($json) {
        $data[] = $json;
    }
}

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
