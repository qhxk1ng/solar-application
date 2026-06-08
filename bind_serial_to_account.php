<?php
/**
 * Bind Serial Number to User Account
 * 
 * Called after user scans QR code in the app
 * Links the inverter serial number to the registered account
 */

session_start();

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(405);
    die(json_encode(["status" => "error", "message" => "Method not allowed"]));
}

$phone = isset($_POST['phone']) ? $_POST['phone'] : null;
$serial = isset($_POST['serial']) ? $_POST['serial'] : null;

if (!$phone || !$serial) {
    http_response_code(400);
    die(json_encode(["status" => "error", "message" => "Phone and serial are required"]));
}

// Connect to database
$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");

if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["status" => "error", "message" => "Database connection failed"]));
}

// Sanitize inputs
$phone = $conn->real_escape_string($phone);
$serial = $conn->real_escape_string($serial);

// Check if user exists
$check_user_sql = "SELECT id, phone FROM users WHERE phone = '$phone' LIMIT 1";
$check_result = $conn->query($check_user_sql);

if (!$check_result || $check_result->num_rows === 0) {
    http_response_code(404);
    die(json_encode(["status" => "error", "message" => "User not found"]));
}

$user = $check_result->fetch_assoc();

// Check if serial is already bound to another account
$check_serial_sql = "SELECT phone FROM users WHERE serial = '$serial' AND phone != '$phone' LIMIT 1";
$serial_result = $conn->query($check_serial_sql);

if ($serial_result && $serial_result->num_rows > 0) {
    http_response_code(409);
    die(json_encode(["status" => "error", "message" => "This inverter is already registered to another account"]));
}

// Bind serial to account
$bind_sql = "UPDATE users SET serial = '$serial' WHERE phone = '$phone'";

if ($conn->query($bind_sql)) {
    error_log("[Bind Serial] Successfully bound serial $serial to phone $phone");
    
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "message" => "Inverter successfully linked to your account",
        "data" => [
            "phone" => $phone,
            "serial" => $serial
        ]
    ]);
} else {
    error_log("[Bind Serial] Failed to bind serial: " . $conn->error);
    http_response_code(500);
    die(json_encode(["status" => "error", "message" => "Failed to bind inverter: " . $conn->error]));
}

$conn->close();
?>
