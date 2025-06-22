<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

if (!isset($_GET['phone'])) {
    echo json_encode(["error" => "Missing phone number"]);
    exit();
}

$phone = $_GET['phone'];
$today = date('dmy'); // Format: ddmmyy

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Get serials where username is the phone number
$serials = [];
$stmt = $conn->prepare("SELECT serial FROM users WHERE username = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $serials[] = $row['serial'];
}

if (empty($serials)) {
    echo json_encode(["error" => "No inverters found"]);
    exit();
}

// Assuming 288 5-minute intervals in a day
$aggregatedData = array_fill(0, 288, 0);

foreach ($serials as $serial) {
    $id = $serial . '_' . $today;
    
    $stmt = $conn->prepare("SELECT * FROM inverter_data_graph_day WHERE id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        unset($row['id']);
        $values = array_values($row);

        foreach ($values as $index => $value) {
            $aggregatedData[$index] += floatval($value);
        }
    }
}

echo json_encode([
    "status" => "success",
    "data" => $aggregatedData,
    "count" => count($serials)
]);

$conn->close();
