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

// Get parameters (case-sensitive)
$serial = isset($_GET['serial']) ? $conn->real_escape_string($_GET['serial']) : null;
$dealerCode = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone = isset($_GET['phone']) ? $conn->real_escape_string($_GET['phone']) : null;

// Validate at least one parameter exists
if (!$serial && !$dealerCode && !$phone) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Missing parameter: appuser, serial or phone required'
    ]));
}

// Build SQL query - IMPORTANT: Match your exact column names
$sql = "SELECT * FROM customer_data WHERE ";
$conditions = [];

if ($serial) {
    $conditions[] = "Serial = '$serial'";
}

if ($dealerCode) {
    // Changed from Appuser to match your database column
    $conditions[] = "dealer_code = '$dealerCode'"; // or Appuser if that's the actual column name
}

if ($phone) {
    $conditions[] = "Phone = '$phone'";
}

$sql .= implode(' OR ', $conditions);

// Execute query
$result = $conn->query($sql);

if (!$result) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Query failed: ' . $conn->error
    ]));
}

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

// Return consistent response format
echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
?>