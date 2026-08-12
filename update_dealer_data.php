<?php
header('Content-Type: text/plain');

$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$data = json_decode(file_get_contents("php://input"), true);
$dealer_code = isset($data['dealer_code']) ? $conn->real_escape_string(trim($data['dealer_code'])) : '';
$phone       = isset($data['phone'])       ? $conn->real_escape_string(trim($data['phone']))       : '';
$name        = isset($data['name'])        ? $conn->real_escape_string(trim($data['name']))        : '';
$rawPass     = isset($data['password'])    ? trim((string)$data['password'])                       : '';

if (empty($dealer_code)) {
    die("Error: Installer code required");
}

// Check if updating password or keeping existing
$isPassUpdate = (!empty($rawPass) && $rawPass !== '••••••••' && $rawPass !== '***' && strpos($rawPass, '$2y$') !== 0 && strpos($rawPass, '$2a$') !== 0);

if ($isPassUpdate) {
    $hashedPass = password_hash($rawPass, PASSWORD_BCRYPT);
    $passEsc = $conn->real_escape_string($hashedPass);
    
    $sql = "INSERT INTO dealer_data (dealer_code, phone, name, password)
            VALUES ('$dealer_code', '$phone', '$name', '$passEsc')
            ON DUPLICATE KEY UPDATE phone='$phone', name='$name', password='$passEsc'";
            
    $userSql = "UPDATE users SET password='$passEsc', phone='$phone', username='$name' WHERE username='$dealer_code' OR dealer_id='$dealer_code'";
    $conn->query($userSql);
} else {
    $sql = "INSERT INTO dealer_data (dealer_code, phone, name, password)
            VALUES ('$dealer_code', '$phone', '$name', '')
            ON DUPLICATE KEY UPDATE phone='$phone', name='$name'";
}

if ($conn->query($sql)) {
    echo "Updated installer: $dealer_code";
} else {
    echo "Error: " . $conn->error;
}
$conn->close();
?>
