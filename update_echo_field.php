<?php
// update_echo_field.php

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// Read the incoming JSON
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['serial']) || !isset($data['echo'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing serial or echo"]);
    exit();
}

$serial = $data['serial'];
$echo = $data['echo'];

// Database credentials
$servername = "awseb-e-6bakv6wtxs-stack-awsebrdsdatabase-9n0byfktbipu.cenucg2a8wsq.us-east-1.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

// Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Connection failed"]);
    exit();
}

// Prepare update query
$stmt = $conn->prepare("UPDATE customer_data SET echo = ? WHERE Serial = ?");
$stmt->bind_param("ss", $echo, $serial);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Echo field updated."]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Update failed"]);
}

$stmt->close();
$conn->close();
?>
