<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'DB connection failed']));
}

$serial = isset($_GET['serial']) ? $conn->real_escape_string($_GET['serial']) : null;
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone = isset($_GET['phone']) ? $conn->real_escape_string($_GET['phone']) : null;

if (!$serial && !$appuser && !$phone) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Missing parameter: appuser, serial or phone required'
    ]));
}

// If phone is given, get ALL associated appusers
$appusers = [];
if ($phone) {
    $q = "SELECT DISTINCT Appuser FROM customer_data WHERE Phone = '$phone'";
    $res = $conn->query($q);
    while ($row = $res->fetch_assoc()) {
        $appusers[] = $conn->real_escape_string($row['Appuser']);
    }

    if (empty($appusers)) {
        die(json_encode(['status' => 'error', 'message' => 'Phone not found']));
    }
}

// Build SQL
$sql = "SELECT * FROM inverter_data WHERE ";
$conditions = [];

if ($serial) {
    $conditions[] = "JSON_UNQUOTE(data->'$.Serial') = '$serial'";
}
if ($appuser) {
    $conditions[] = "JSON_UNQUOTE(data->'$.Customer') = '$appuser'";
}
if ($phone && count($appusers)) {
    $escaped = array_map(function($u) { return "'$u'"; }, $appusers);
    $in = implode(",", $escaped);
    $conditions[] = "JSON_UNQUOTE(data->'$.Customer') IN ($in)";
}

$sql .= implode(" OR ", $conditions);

// Debug log
error_log("Executing SQL: $sql");

$result = $conn->query($sql);
if (!$result) {
    die(json_encode(['status' => 'error', 'message' => 'Query failed', 'sql' => $sql]));
}

$data = [];
while ($row = $result->fetch_assoc()) {
    $json = json_decode($row['data'], true);
    if ($json) $data[] = $json;
}

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
