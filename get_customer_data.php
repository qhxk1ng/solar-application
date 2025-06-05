<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");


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
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

// Check for filters
$serial  = isset($_GET['serial'])  ? $conn->real_escape_string($_GET['serial'])  : null;
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone   = isset($_GET['phone'])   ? $conn->real_escape_string($_GET['phone'])   : null;

// Build SQL query based on filters
if ($serial !== null) {
    $sql = "SELECT * FROM customer_data WHERE Serial = '$serial'";
} elseif ($appuser !== null) {
    $sql = "SELECT * FROM customer_data WHERE Appuser = '$appuser'";
} elseif ($phone !== null) {
    $sql = "SELECT * FROM customer_data WHERE Phone = '$phone'";
} else {
    $sql = "SELECT * FROM customer_data";
}

// Execute query
$result = $conn->query($sql);
$data = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode([
        'status' => 'success',
        'records' => count($data),
        'data' => $data
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode([
        'status' => 'success',
        'records' => 0,
        'data' => []
    ]);
}

// Close connection
$conn->close();
?>
