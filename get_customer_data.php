<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli("database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'DB connection failed']));
}

$phone = $_GET['phone'] ?? null;
if (!$phone) {
    die(json_encode(['status' => 'error', 'message' => 'Missing phone parameter']));
}

// Step 1: Get Appusers linked to the phone
$appusers = [];
$result = $conn->query("SELECT Appuser FROM customer_data WHERE Phone = '$phone'");
while ($row = $result->fetch_assoc()) {
    $appusers[] = $row['Appuser'];
}
if (empty($appusers)) {
    echo json_encode(['status' => 'success', 'records' => 0, 'data' => []]);
    exit;
}

// Step 2: Get serials for these Appusers from customer_data
$serials = [];
$appuser_list = "'" . implode("','", $appusers) . "'";
$result = $conn->query("SELECT Serial FROM customer_data WHERE Appuser IN ($appuser_list)");
while ($row = $result->fetch_assoc()) {
    $serials[] = $row['Serial'];
}
if (empty($serials)) {
    echo json_encode(['status' => 'success', 'records' => 0, 'data' => []]);
    exit;
}

// Step 3: Get latest inverter data from inverter_data_now
$serial_list = "'" . implode("','", $serials) . "'";
$query = "SELECT * FROM inverter_data_now WHERE serial IN ($serial_list)";
$result = $conn->query($query);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
?>
