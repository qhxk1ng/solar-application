<?php
$conn = new mysqli("awseb-e-6bakv6wtxs-stack-awsebrdsdatabase-9n0byfktbipu.cenucg2a8wsq.us-east-1.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    die("Connection failed");
}

$data = json_decode(file_get_contents("php://input"), true);
$dealer_code = $conn->real_escape_string($data['dealer_code']);
$phone = $conn->real_escape_string($data['phone']);
$name = $conn->real_escape_string($data['name']);
$password = $conn->real_escape_string($data['password']);

$sql = "INSERT INTO dealer_data (dealer_code, phone, name, password)
        VALUES ('$dealer_code', '$phone', '$name', '$password')
        ON DUPLICATE KEY UPDATE phone='$phone', name='$name', password='$password'";

if ($conn->query($sql)) {
    echo "Updated dealer: $dealer_code";
} else {
    echo "Error: " . $conn->error;
}
$conn->close();
?>
