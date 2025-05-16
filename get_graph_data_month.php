<?php
header('Content-Type: application/json');

// Database credentials
$host = 'awseb-e-6bakv6wtxs-stack-awsebrdsdatabase-9n0byfktbipu.cenucg2a8wsq.us-east-1.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

// Check if 'id' parameter is present
if (!isset($_GET['id'])) {
    echo json_encode(["error" => "Missing id"]);
    exit();
}

$id = $_GET['id'];

// Connect to database
$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Prepare and execute the query
$stmt = $conn->prepare("SELECT * FROM inverter_month_data WHERE id = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    unset($row['id']); // Remove 'id' from output
    echo json_encode(array_values($row)); // Send only the 288 values
} else {
    echo json_encode(["error" => "No data found"]);
}

$stmt->close();
$conn->close();
?>
