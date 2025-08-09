<?php
// create_dealer.php

header('Content-Type: application/json');
require_once 'database.php'; // Your DB connection file

// Read parameters (GET for debugging)
$dealerCode = $_GET['dealer_code'] ?? null;
$phone      = $_GET['phone'] ?? null;
$company    = $_GET['company'] ?? null;
$password   = $_GET['password'] ?? null;
$email      = $_GET['email'] ?? null;

if (!$dealerCode || !$phone || !$company || !$password || !$email) {
    die("Missing parameters.");
}

$stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $dealerCode, $phone, $company, $password, $email);

if (!$stmt->execute()) {
    die("Error inserting: " . $stmt->error);
} else {
    echo "Dealer created successfully.";
}

$stmt->close();
$conn->close();
?>