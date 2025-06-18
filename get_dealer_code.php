<?php
header('Content-Type: application/json');

$phone = $_POST['phone'] ?? '';

$conn = new mysqli("database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}

$phone = $conn->real_escape_string($phone);
$result = $conn->query("SELECT dealer_code FROM dealer_data WHERE phone = '$phone' LIMIT 1");

if ($result && $result->num_rows === 1) {
    $row = $result->fetch_assoc();
    echo json_encode(["status" => "success", "dealer_code" => $row['dealer_code']]);
} else {
    echo json_encode(["status" => "error", "message" => "Dealer not found"]);
}

$conn->close();
?>