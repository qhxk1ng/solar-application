<?php
// Enable error reporting (for debugging during development only)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Replace with your actual database credentials
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

// Create DB connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo "Error 100: Connection failed - " . $conn->connect_error;
    exit;
}

// Check if all required fields are present
if (!isset($_POST["dealer_code"], $_POST["phone"], $_POST["name"], $_POST["password"])) {
    http_response_code(400);
    echo "Error 102: Missing required fields.";
    exit;
}

// Sanitize input
$dealerCode = trim($_POST["dealer_code"]);
$phone = trim($_POST["phone"]);
$company = trim($_POST["name"]);
$password = trim($_POST["password"]);
$email = isset($_POST["email"]) ? trim($_POST["email"]) : "";

// Prepare and bind
$stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
if (!$stmt) {
    http_response_code(500);
    echo "Error 103: " . $conn->error;
    exit;
}

$stmt->bind_param("sssss", $dealerCode, $phone, $company, $password, $email);

if (!$stmt->execute()) {
    http_response_code(500);
    echo "Error 101: " . $stmt->error;
    exit;
}

echo "Dealer created successfully";

$stmt->close();
$conn->close();
?>
