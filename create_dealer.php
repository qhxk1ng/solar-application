<?php
// DB credentials
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username = "admin"; // change
$password = "zeroday3259"; // change
$dbname = "dbsolar";   // change

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Accept GET/POST for debugging
$dealerCode = $_REQUEST['dealer_code'] ?? null;
$phone      = $_REQUEST['phone'] ?? null;
$name       = $_REQUEST['name'] ?? null;
$pass       = $_REQUEST['password'] ?? null;
$email      = $_REQUEST['email'] ?? null;

if (!$dealerCode || !$phone || !$name || !$pass) {
    die("Missing required parameters.");
}

// Prepare insert
$stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $dealerCode, $phone, $name, $pass, $email);

if ($stmt->execute()) {
    echo "Dealer created successfully.";
} else {
    echo "Insert failed: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
