<?php
// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');

// Database credentials
$servername = "192.168.1.10";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => "Database connection failed",
        'error' => $conn->connect_error
    ]));
}

// Get POST data
$dealerCode = $_POST['dealer_code'] ?? null;
$phone = $_POST['phone'] ?? null;
$name = $_POST['name'] ?? null;
$password = $_POST['password'] ?? null;
$email = $_POST['email'] ?? 'no-email@example.com';

// Validate required fields
if (empty($dealerCode) || empty($phone) || empty($name) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => "All fields are required"
    ]);
    exit;
}

// Hash password if not already hashed
$hashedPassword = (strpos($password, '$2y$') === 0 || strpos($password, '$2a$') === 0)
    ? $password
    : password_hash($password, PASSWORD_BCRYPT);

// Insert data
$sql = "INSERT INTO dealer_data (dealer_code, phone, name, password, email) 
        VALUES (?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode([
        'success' => false,
        'message' => "Prepare failed",
        'error' => $conn->error
    ]);
    exit;
}

$stmt->bind_param("sssss", $dealerCode, $phone, $name, $hashedPassword, $email);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => "Dealer created successfully",
        'dealer_code' => $dealerCode
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => "Failed to create dealer",
        'error' => $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>