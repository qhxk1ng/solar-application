<?php
// Enable full error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log everything to a file
file_put_contents('dealer_debug.log', date('Y-m-d H:i:s') . " - Script started\n", FILE_APPEND);

// Log received POST data
file_put_contents('dealer_debug.log', "POST data: " . print_r($_POST, true) . "\n", FILE_APPEND);

// Log raw input (for FormData)
$input = file_get_contents('php://input');
file_put_contents('dealer_debug.log', "Raw input: " . $input . "\n", FILE_APPEND);

// Set JSON header
header('Content-Type: application/json');

// Database credentials
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

// Connect to database
try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    file_put_contents('dealer_debug.log', "Database connected\n", FILE_APPEND);

    // Get form data
    $dealerCode = $_POST['new_dealer_code'] ?? null;
    $phone = $_POST['new_phone'] ?? null;
    $name = $_POST['new_name'] ?? null;
    $password = $_POST['new_password'] ?? null;
    $email = $_POST['new_email'] ?? '';

    file_put_contents('dealer_debug.log', "Extracted values:\n" . 
        "Dealer Code: $dealerCode\n" .
        "Phone: $phone\n" .
        "Name: $name\n" .
        "Password: $password\n" .
        "Email: $email\n", FILE_APPEND);

    // Validate required fields
    $errors = [];
    if (empty($dealerCode)) $errors[] = "Dealer code is required";
    if (empty($phone)) $errors[] = "Phone is required";
    if (empty($name)) $errors[] = "Name is required";
    if (empty($password)) $errors[] = "Password is required";

    if (!empty($errors)) {
        throw new Exception(implode(", ", $errors));
    }

    // Prepare and execute SQL
    $stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $bind = $stmt->bind_param("sssss", $dealerCode, $phone, $name, $password, $email);
    if (!$bind) {
        throw new Exception("Bind failed: " . $stmt->error);
    }

    $exec = $stmt->execute();
    if (!$exec) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

    file_put_contents('dealer_debug.log', "Dealer created successfully\n", FILE_APPEND);
    
    echo json_encode([
        'success' => true,
        'message' => "Dealer created successfully",
        'dealer_code' => $dealerCode
    ]);

} catch (Exception $e) {
    file_put_contents('dealer_debug.log', "Error: " . $e->getMessage() . "\n", FILE_APPEND);
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>