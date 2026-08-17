<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    http_response_code(500);
    exit(json_encode(['status' => 'error', 'message' => 'Database connection failed']));
}
$conn->query("SET time_zone = '+05:30'");

$rawInput = file_get_contents('php://input');
$body = [];
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) $body = $decoded;
}

$serial   = trim((string)($_POST['serial'] ?? ($body['serial'] ?? ($_GET['serial'] ?? ''))));
$capacity = trim((string)($_POST['capacity'] ?? ($body['capacity'] ?? ($_GET['capacity'] ?? ''))));
$plantName= trim((string)($_POST['plant_name'] ?? ($body['plant_name'] ?? ($_GET['plant_name'] ?? ($_POST['name'] ?? ($body['name'] ?? ''))))));
$phone    = trim((string)($_POST['phone'] ?? ($body['phone'] ?? ($_GET['phone'] ?? ''))));
$dealerCode= trim((string)($_POST['dealer_code'] ?? ($body['dealer_code'] ?? ($_POST['appuser'] ?? ($body['appuser'] ?? '')))));

if (empty($serial) && empty($phone)) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Serial or Phone number required']));
}

$serialEsc   = $conn->real_escape_string($serial);
$capacityEsc = $conn->real_escape_string($capacity);
$nameEsc     = $conn->real_escape_string($plantName);
$phoneEsc    = $conn->real_escape_string($phone);
$dealerEsc   = $conn->real_escape_string($dealerCode);

// Generate phone variants
$cleanPhone = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
$variants = array_values(array_unique([
    (string)$phone,
    $raw10,
    '+91' . $raw10,
    '91' . $raw10,
    '0' . $raw10,
]));
$vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
$inSql = implode(',', $vEscaped);

// 1. Update customer_data table
if (!empty($serial)) {
    $whereCust = "Serial = '$serialEsc'";
} else {
    $whereCust = "Phone IN ($inSql)";
}

$custUpdates = [];
if (!empty($capacity))  $custUpdates[] = "model = '$capacityEsc'";
if (!empty($plantName)) $custUpdates[] = "Customer = '$nameEsc'";
if (!empty($dealerCode))$custUpdates[] = "Appuser = '$dealerEsc'";
if (!empty($phone))     $custUpdates[] = "Phone = '$phoneEsc'";

if (!empty($custUpdates)) {
    $checkCust = $conn->query("SELECT Serial FROM customer_data WHERE $whereCust LIMIT 1");
    if ($checkCust && $checkCust->num_rows > 0) {
        $sqlCustUpdate = "UPDATE customer_data SET " . implode(", ", $custUpdates) . " WHERE $whereCust";
        $conn->query($sqlCustUpdate);
    } else if (!empty($serial)) {
        $sqlCustInsert = "INSERT INTO customer_data (Serial, Customer, model, Phone, Appuser) 
            VALUES ('$serialEsc', '$nameEsc', '$capacityEsc', '$phoneEsc', '$dealerEsc')
            ON DUPLICATE KEY UPDATE " . implode(", ", $custUpdates);
        $conn->query($sqlCustInsert);
    }
}

// 2. Update inverter_data_now table
if (!empty($serial)) {
    $whereNow = "serial = '$serialEsc'";
} else {
    $whereNow = "phone IN ($inSql)";
}

$nowUpdates = [];
if (!empty($capacity))  $nowUpdates[] = "model = '$capacityEsc'";
if (!empty($plantName)) $nowUpdates[] = "customer = '$nameEsc'";
if (!empty($dealerCode))$nowUpdates[] = "dealercode = '$dealerEsc'";
if (!empty($phone))     $nowUpdates[] = "phone = '$phoneEsc'";

if (!empty($nowUpdates)) {
    $sqlNowUpdate = "UPDATE inverter_data_now SET " . implode(", ", $nowUpdates) . " WHERE $whereNow";
    $conn->query($sqlNowUpdate);
}

// 3. Update users table if plantName is given
if (!empty($plantName) && !empty($phone)) {
    $conn->query("UPDATE users SET username = '$nameEsc' WHERE phone IN ($inSql)");
}

$conn->close();

echo json_encode([
    'status'   => 'success',
    'message'  => 'Inverter capacity and plant details updated successfully',
    'serial'   => $serial,
    'capacity' => $capacity,
    'plant_name'=> $plantName,
]);
?>
