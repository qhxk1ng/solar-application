<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// DB credentials
$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

// Get phone number
if (!isset($_GET['phone'])) {
    echo json_encode(["error" => "Missing phone number"]);
    exit();
}

$phone = $_GET['phone'];

// Format current month/year as MMYY
$currentMonthYear = date('my'); // e.g., 0625

// Connect to DB
$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Get all serials for user (where username = phone)
$serials = [];
$stmt = $conn->prepare("SELECT serial FROM users WHERE username = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $serials[] = $row['serial'];
}

if (empty($serials)) {
    echo json_encode(["error" => "No inverters found for this user"]);
    exit();
}

// Initialize array for up to 31 days
$monthlyData = array_fill(0, 31, 0);

// For each serial, build ID and sum p01 to p31
foreach ($serials as $serial) {
    $id = $serial . '_' . $currentMonthYear;

    $stmt = $conn->prepare("SELECT * FROM inverter_data_graph_month WHERE id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $row = $result->fetch_assoc()) {
        for ($i = 1; $i <= 31; $i++) {
            $key = 'p' . str_pad($i, 2, '0', STR_PAD_LEFT);
            $monthlyData[$i - 1] += floatval($row[$key]);
        }
    }
}

echo json_encode([
    "status" => "success",
    "data" => $monthlyData,
    "count" => count($serials)
]);

$conn->close();
