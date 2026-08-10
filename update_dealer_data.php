<?php
$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    die("Connection failed");
}

$data = json_decode(file_get_contents("php://input"), true);
$dealer_code = $conn->real_escape_string($data['dealer_code']);
$phone = $conn->real_escape_string($data['phone']);
$name = $conn->real_escape_string($data['name']);
$rawPass = $data['password'] ?? '';
$password = (strpos($rawPass, '$2y$') === 0 || strpos($rawPass, '$2a$') === 0)
    ? $rawPass
    : password_hash($rawPass, PASSWORD_BCRYPT);
$passwordEsc = $conn->real_escape_string($password);

$sql = "INSERT INTO dealer_data (dealer_code, phone, name, password)
        VALUES ('$dealer_code', '$phone', '$name', '$passwordEsc')
        ON DUPLICATE KEY UPDATE phone='$phone', name='$name', password='$passwordEsc'";

if ($conn->query($sql)) {
    echo "Updated dealer: $dealer_code";
} else {
    echo "Error: " . $conn->error;
}
$conn->close();
?>
