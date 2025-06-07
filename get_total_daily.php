<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

// Database credentials
$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

// Check if phone parameter is present
if (!isset($_GET['phone'])) {
    echo json_encode(["error" => "Missing phone number"]);
    exit();
}

$phone = $_GET['phone'];

// Connect to database
$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// 1. First get all inverter serials for this phone number
$serials = [];
$stmt = $conn->prepare("SELECT Serial FROM customers WHERE phone = ?");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $serials[] = $row['Serial'];
}

if (empty($serials)) {
    echo json_encode(["error" => "No inverters found for this phone number"]);
    exit();
}

// 2. Get today's date in the format used in your database (assuming ddmmyy)
$today = date('dmy');

// 3. Initialize an array for 24 hours (or 288 5-minute intervals if that's your format)
$aggregatedData = array_fill(0, 288, 0); // Adjust size based on your data structure

// 4. Fetch and aggregate data for each inverter
foreach ($serials as $serial) {
    $id = $serial . '_' . $today;
    
    $stmt = $conn->prepare("SELECT * FROM inverter_day_data WHERE id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $row = $result->fetch_assoc()) {
        unset($row['id']); // Remove the id column
        $values = array_values($row);
        
        // Sum the values for each time period
        foreach ($values as $index => $value) {
            $aggregatedData[$index] += floatval($value);
        }
    }
}

// 5. Return the aggregated data
echo json_encode([
    "status" => "success",
    "data" => $aggregatedData,
    "count" => count($serials)
]);

$conn->close();
?>