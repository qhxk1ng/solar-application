<?php
header('Content-Type: application/json');

$dealer_code = $_GET['dealer_code'] ?? '';

$conn = new mysqli("awseb-e-6bakv6wtxs-stack-awsebrdsdatabase-9n0byfktbipu.cenucg2a8wsq.us-east-1.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}

$dealer_code = $conn->real_escape_string($dealer_code);
$result = $conn->query("SELECT name FROM dealer_data WHERE dealer_code = '$dealer_code' LIMIT 1");

if ($result && $result->num_rows === 1) {
    $row = $result->fetch_assoc();
    echo json_encode(["status" => "success", "name" => $row['name']]);
} else {
    echo json_encode(["status" => "error", "message" => "Not found"]);
}

$conn->close();
?>
