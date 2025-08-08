<?php
header("Content-Type: application/json");
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["dealer_code"], $data["phone"], $data["name"], $data["password"])) {
    echo "Missing fields";
    exit;
}

$dealer_code = $data["dealer_code"];
$phone = $data["phone"];
$name = $data["name"];
$password = $data["password"];

// Connect to DB (edit with your own DB credentials)
$conn = new mysqli("database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");

if ($conn->connect_error) {
    echo "Database connection failed";
    exit;
}

// Check if dealer already exists
$stmt = $conn->prepare("SELECT id FROM dealers WHERE dealer_code = ?");
$stmt->bind_param("s", $dealer_code);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo "Dealer already exists";
    exit;
}
$stmt->close();

// Insert new dealer
$stmt = $conn->prepare("INSERT INTO dealers (dealer_code, phone, name, password) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $dealer_code, $phone, $name, $password);

if ($stmt->execute()) {
    echo "Dealer created successfully";
} else {
    echo "Failed to create dealer";
}

$stmt->close();
$conn->close();
?>
