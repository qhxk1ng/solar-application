<?php
// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simple response header
header('Content-Type: text/plain');

// Log the received data
file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Script accessed\n", FILE_APPEND);
file_put_contents('debug.log', "POST data: " . print_r($_POST, true) . "\n", FILE_APPEND);

// Database connection
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

// Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("CONNECTION FAILED: " . $conn->connect_error);
}

// Get form data
$dealerCode = $_POST['dealer_code'] ?? 'DEFAULT_CODE';
$phone = $_POST['phone'] ?? 'DEFAULT_PHONE';
$name = $_POST['name'] ?? 'DEFAULT_NAME';
$pass = $_POST['password'] ?? 'DEFAULT_PASS';
$email = 'test@example.com'; // Hardcoded for testing

// Simple SQL (remove all constraints)
$sql = "INSERT INTO dealer_data (dealer_code, phone, name, password, email) 
        VALUES ('$dealerCode', '$phone', '$name', '$pass', '$email')";

if ($conn->query($sql) {
    echo "SUCCESS! Dealer created.";
    file_put_contents('debug.log', "SUCCESS: Dealer created\n", FILE_APPEND);
} else {
    echo "ERROR: " . $conn->error;
    file_put_contents('debug.log', "ERROR: " . $conn->error . "\n", FILE_APPEND);
}

$conn->close();
?>