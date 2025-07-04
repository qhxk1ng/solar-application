<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Database credentials
$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

// Check if 'serial_yymmdd' parameter is present
if (!isset($_GET['serial_yymmdd'])) {
    echo json_encode(["error" => "Missing serial_yymmdd parameter"]);
    exit();
}

$serial_yymmdd = $_GET['serial_yymmdd'];

// Connect to database
$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Prepare and execute the query
$stmt = $conn->prepare("SELECT * FROM inverter_data_graph_day WHERE serial_yymmdd = ?");
if (!$stmt) {
    echo json_encode(["error" => "Prepare failed: " . $conn->error]);
    exit();
}

$stmt->bind_param("s", $serial_yymmdd);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    unset($row['serial_yymmdd']); // Remove the identifier from output
    echo json_encode([
        "status" => "success",
        "data" => array_values($row) // Send only the 288 values
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "No data found for serial_yymmdd: $serial_yymmdd"
    ]);
}

$stmt->close();
$conn->close();
?>
