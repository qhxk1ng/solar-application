<?php
/**
 * Send OTP for Registration
 * 
 * Generates and sends OTP to user's phone number
 * Used during registration process in the app
 */

session_start();

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(405);
    die(json_encode(["status" => "error", "message" => "Method not allowed"]));
}

$phone = isset($_POST['phone']) ? $_POST['phone'] : null;
$type = isset($_POST['type']) ? $_POST['type'] : 'REGISTRATION';

if (!$phone) {
    http_response_code(400);
    die(json_encode(["status" => "error", "message" => "Phone number is required"]));
}

// Connect to database
$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");

if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["status" => "error", "message" => "Database connection failed"]));
}

$phone = $conn->real_escape_string($phone);

// Check if user already exists for registration
if ($type === 'REGISTRATION') {
    $check_sql = "SELECT id FROM users WHERE phone = '$phone' LIMIT 1";
    $check_result = $conn->query($check_sql);
    
    if ($check_result && $check_result->num_rows > 0) {
        http_response_code(409);
        die(json_encode(["status" => "error", "message" => "Phone number already registered"]));
    }
}

// Generate OTP (6 digits)
$otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$_SESSION['otp'] = $otp;
$_SESSION['otp_phone'] = $phone;
$_SESSION['otp_type'] = $type;
$_SESSION['otp_timestamp'] = time();
$_SESSION['otp_attempts'] = 0;

error_log("[Send OTP] Generated OTP $otp for phone $phone (Type: $type)");

// In production, integrate with Twilio or 2Factor.in SMS API
// For now, log the OTP for testing
// TODO: Replace with actual SMS API call
// Example: sendSMSOTP($phone, $otp);

http_response_code(200);
echo json_encode([
    "status" => "success",
    "message" => "OTP sent successfully",
    "data" => [
        "phone" => $phone,
        // Debug: Remove in production
        "otp_debug" => $otp
    ]
]);

$conn->close();
?>
