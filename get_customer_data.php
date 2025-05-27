<?php
error_log("Incoming GET: " . print_r($_GET, true));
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

// Validate at least one parameter exists
if (!$serial && !$appuser && !$phone) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Missing parameter: appuser, serial or phone required',
        'received_params' => $_GET
    ]));
}

// Build SQL query using the correct column name (Appuser)
$sql = "SELECT * FROM inverter_data WHERE ";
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

$sql .= implode(' OR ', $conditions);

// Add debug logging
error_log("Executing query: " . $sql);

// Execute query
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
    $data[] = $row;
}

// Return response
echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data,
    'query_info' => [
        'appuser_param' => $appuser,
        'rows_returned' => count($data)
    ]
], JSON_PRETTY_PRINT);

$conn->close();
?>