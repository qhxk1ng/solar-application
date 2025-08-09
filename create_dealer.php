<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON content type
header('Content-Type: application/json');

// Database credentials
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => "Database connection failed: " . $conn->connect_error
    ]));
}

// Get form data (note the field names match your form input IDs)
$dealerCode = $_POST['new_dealer_code'] ?? null;
$phone = $_POST['new_phone'] ?? null;
$name = $_POST['new_name'] ?? null;
$password = $_POST['new_password'] ?? null;
$email = $_POST['new_email'] ?? ''; // Optional field

// Validate required fields
if (empty($dealerCode) {
    echo json_encode(['success' => false, 'message' => "Dealer code is required"]);
    exit;
}
if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => "Phone number is required"]);
    exit;
}
if (empty($name)) {
    echo json_encode(['success' => false, 'message' => "Name is required"]);
    exit;
}
if (empty($password)) {
    echo json_encode(['success' => false, 'message' => "Password is required"]);
    exit;
}

// Prepare and execute SQL statement
try {
    $stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $dealerCode, $phone, $name, $password, $email);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => "Dealer created successfully",
            'dealer_code' => $dealerCode
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => "Failed to create dealer: " . $stmt->error
        ]);
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => "Database error: " . $e->getMessage()
    ]);
}

$conn->close();
?>