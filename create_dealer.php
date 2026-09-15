<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$dealerCode = trim((string)($_POST['dealer_code'] ?? ''));
$phone      = trim((string)($_POST['phone'] ?? ''));
$name       = trim((string)($_POST['name'] ?? ''));
$password   = trim((string)($_POST['password'] ?? ''));
$email      = filter_var(trim((string)($_POST['email'] ?? 'no-email@example.com')), FILTER_SANITIZE_EMAIL);

// Validate required fields
if (empty($dealerCode) || empty($phone) || empty($name) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => "All fields are required"
    ]);
    exit;
}

if (!checkRateLimit('create_dealer_' . $phone, 5, 600)) {
    echo json_encode([
        'success' => false,
        'message' => "Rate limit exceeded. Please try again later."
    ]);
    exit;
}

$conn = getDbConnection();

// Hash password if not already hashed
$hashedPassword = (strpos($password, '$2y$') === 0 || strpos($password, '$2a$') === 0)
    ? $password
    : password_hash($password, PASSWORD_BCRYPT);

$sql = "INSERT INTO dealer_data (dealer_code, phone, name, password, email) 
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE phone = VALUES(phone), name = VALUES(name), password = VALUES(password), email = VALUES(email)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    error_log("Prepare failed in create_dealer: " . $conn->error);
    echo json_encode([
        'success' => false,
        'message' => "Database operation failed"
    ]);
    exit;
}

$cleanPhone = preg_replace('/\D/', '', $phone);
$cleanName  = strip_tags($name);
$cleanCode  = strip_tags($dealerCode);

$stmt->bind_param("sssss", $cleanCode, $cleanPhone, $cleanName, $hashedPassword, $email);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => "Dealer created successfully",
        'dealer_code' => $cleanCode
    ]);
} else {
    error_log("Failed to create dealer: " . $stmt->error);
    echo json_encode([
        'success' => false,
        'message' => "Failed to create dealer"
    ]);
}

$stmt->close();
?>