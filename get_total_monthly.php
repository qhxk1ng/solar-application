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
$currentMonth = date('m'); // 01-12
$currentYear = date('Y');  // 2025

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Get serials from users table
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

// Initialize array for 31 days max
$monthlyData = array_fill(0, 31, 0);

foreach ($serials as $serial) {
    $stmt = $conn->prepare("
        SELECT DAY(date) as day, SUM(total_production) as daily_total 
        FROM inverter_month_data 
        WHERE serial = ? AND MONTH(date) = ? AND YEAR(date) = ?
        GROUP BY DAY(date)
    ");
    $stmt->bind_param("sii", $serial, $currentMonth, $currentYear);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $day = intval($row['day']) - 1; // 0-based index
        $monthlyData[$day] += floatval($row['daily_total']);
    }
}

echo json_encode([
    "status" => "success",
    "data" => $monthlyData,
    "count" => count($serials)
]);

$conn->close();
