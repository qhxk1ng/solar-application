<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// Log received data
file_put_contents('debug.log', print_r($_POST, true) . "\n", FILE_APPEND);

// DB credentials
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => "Connection failed: " . $conn->connect_error]));
}

// Get raw POST data first
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Then try regular POST as fallback
if (empty($data)) {
    $data = $_POST;
}

file_put_contents('debug.log', "JSON Data: " . print_r($data, true) . "\n", FILE_APPEND);

// Extract values
$dealerCode = $data['dealer_code'] ?? null;
$phone = $data['phone'] ?? null;
$name = $data['name'] ?? null;
$pass = $data['password'] ?? null;
$email = $data['email'] ?? '';

if (!$dealerCode || !$phone || !$name || !$pass) {
    echo json_encode([
        'success' => false, 
        'message' => "Missing required parameters.",
        'received_data' => $data
    ]);
    exit;
}

// Prepare insert
$stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $dealerCode, $phone, $name, $pass, $email);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => "Dealer created successfully."]);
} else {
    echo json_encode(['success' => false, 'message' => "Insert failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>