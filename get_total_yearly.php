<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Database credentials (same as above)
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

// Get all serials for this phone
$serials = [];
$stmt = $conn->prepare("SELECT Serial FROM users WHERE username = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $serials[] = $row['Serial'];
}

if (empty($serials)) {
    echo json_encode(["error" => "No inverters found"]);
    exit();
}

// Initialize array for 12 months
$yearlyData = array_fill(0, 12, 0);

foreach ($serials as $serial) {
    // Assuming you have a table with monthly totals per inverter
    $stmt = $conn->prepare("
        SELECT MONTH(date) as month, SUM(total_production) as monthly_total 
        FROM inverter_yearly_data 
        WHERE serial = ? AND YEAR(date) = ?
        GROUP BY MONTH(date)
    ");
    $stmt->bind_param("si", $serial, $currentYear);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $month = intval($row['month']) - 1; // Convert to 0-based index
        $yearlyData[$month] += floatval($row['monthly_total']);
    }
}

echo json_encode([
    "status" => "success",
    "data" => $yearlyData,
    "count" => count($serials)
]);

$conn->close();
?>