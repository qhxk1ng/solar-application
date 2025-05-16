<?php
// Check if 'serial' parameter is provided in the URL
if (!isset($_GET['serial'])) {
    echo "Usage: https://yourdomain.com/view_serial_web.php?serial=SN12345678";
    exit;
}

$serial = $_GET['serial'];

// Connect to the database
$conn = new mysqli("awseb-e-6bakv6wtxs-stack-awsebrdsdatabase-9n0byfktbipu.cenucg2a8wsq.us-east-1.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$serialEscaped = $conn->real_escape_string($serial);
$sql = "SELECT data FROM inverter_data WHERE serial = '$serialEscaped'";
$result = $conn->query($sql);

// Set the content type to application/json
header('Content-Type: application/json');

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $jsonData = json_decode($row['data'], true);
    echo json_encode($jsonData,JSON_PRETTY_PRINT);
} else {
    echo json_encode(["error" => "No data found for serial $serial"]); 
}


$conn->close();
?>
