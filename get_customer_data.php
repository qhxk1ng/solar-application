<?php
// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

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
    ]));
}

// Get and sanitize parameters
$serial = isset($_GET['serial']) ? $conn->real_escape_string($_GET['serial']) : null;
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone = isset($_GET['phone']) ? $conn->real_escape_string($_GET['phone']) : null;

// If all parameters are missing
if (!$serial && !$appuser && !$phone) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Missing parameter: appuser, serial or phone required',
        'received_params' => $_GET
    ]));
}

// Build query conditions
$conditions = [];

if ($serial) {
    $conditions[] = "JSON_UNQUOTE(data->'$.Serial') = '$serial'";
}

if ($appuser) {
    $conditions[] = "JSON_UNQUOTE(data->'$.Customer') = '$appuser'";
}

if ($phone) {
    $conditions[] = "JSON_UNQUOTE(data->'$.Phone') = '$phone'";
}

// Combine query
$sql = "SELECT * FROM inverter_data WHERE " . implode(' OR ', $conditions);

// Debug log (optional)
error_log("Executing query: $sql");

// Execute query
$result = $conn->query($sql);

if (!$result) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Query failed: ' . $conn->error,
        'sql' => $sql
    ]));
}

// Build response
$data = [];
while ($row = $result->fetch_assoc()) {
    // Also decode the JSON field for easier use in frontend
    $row['data'] = json_decode($row['data'], true);
    $data[] = $row;
}

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data,
    'query_info' => [
        'conditions' => $conditions,
        'params' => [
            'serial' => $serial,
            'appuser' => $appuser,
            'phone' => $phone
        ]
    ]
], JSON_PRETTY_PRINT);

$conn->close();
