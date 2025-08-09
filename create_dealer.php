<?php
// create_dealer.php

header('Content-Type: application/json');
require_once 'database.php'; // Your DB connection file

// Get POST data
$dealerCode = trim($_POST['dealer_code'] ?? '');
$phone      = trim($_POST['phone'] ?? '');
$company    = trim($_POST['company'] ?? '');
$password   = trim($_POST['password'] ?? '');
$email      = trim($_POST['email'] ?? '');

// Validate required fields
if (empty($dealerCode) || empty($phone) || empty($company) || empty($password) || empty($email)) {
    echo json_encode([
        "status"  => "error",
        "message" => "All fields are required."
    ]);
    exit;
}

// Hash password before storing
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Prepare SQL
$stmt = $conn->prepare("
    INSERT INTO dealer_data (dealer_code, phone, name, password, email)
    VALUES (?, ?, ?, ?, ?)
");

if (!$stmt) {
    echo json_encode([
        "status"  => "error",
        "message" => "SQL prepare failed: " . $conn->error
    ]);
    exit;
}

// Bind parameters
$stmt->bind_param("sssss", $dealerCode, $phone, $company, $hashedPassword, $email);

// Execute and check for errors
if ($stmt->execute()) {
    echo json_encode([
        "status"  => "success",
        "message" => "Dealer created successfully!"
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Database error: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
