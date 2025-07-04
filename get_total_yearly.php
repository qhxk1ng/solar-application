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
$currentYear = date('Y');

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Step 1: Get serials from users table using username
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

// Step 2: Initialize 12-month array
$yearlyData = array_fill(0, 12, 0);

// Step 3: Loop through each serial and fetch p01–p12
foreach ($serials as $serial) {
    $id = $serial . '_' . $currentYear;

    $stmt = $conn->prepare("SELECT * FROM inverter_data_graph_year WHERE id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        for ($i = 1; $i <= 12; $i++) {
            $key = 'p' . str_pad($i, 2, '0', STR_PAD_LEFT);
            $yearlyData[$i - 1] += floatval($row[$key]);
        }
    }
}

// Step 4: Output result
echo json_encode([
    "status" => "success",
    "data" => $yearlyData,
    "count" => count($serials)
]);

$conn->close();
