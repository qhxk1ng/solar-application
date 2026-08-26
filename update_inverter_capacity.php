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

$serial       = trim((string)($_POST['serial'] ?? ($body['serial'] ?? ($_GET['serial'] ?? ''))));
$capacity     = trim((string)($_POST['capacity'] ?? ($body['capacity'] ?? ($_GET['capacity'] ?? ''))));
$customerName = trim((string)($_POST['customer_name'] ?? ($body['customer_name'] ?? ($_GET['customer_name'] ?? ($_POST['user_name'] ?? ($body['user_name'] ?? ''))))));
$plantName    = trim((string)($_POST['plant_name'] ?? ($body['plant_name'] ?? ($_GET['plant_name'] ?? ($_POST['site_name'] ?? ($body['site_name'] ?? ''))))));
$deviceName   = trim((string)($_POST['device_name'] ?? ($body['device_name'] ?? ($_GET['device_name'] ?? ($_POST['inverter_name'] ?? ($body['inverter_name'] ?? ($_POST['name'] ?? ($body['name'] ?? ''))))))));
$phone        = trim((string)($_POST['phone'] ?? ($body['phone'] ?? ($_GET['phone'] ?? ''))));
$dealerCode   = trim((string)($_POST['dealer_code'] ?? ($body['dealer_code'] ?? ($_POST['appuser'] ?? ($body['appuser'] ?? '')))));

if (empty($serial) && empty($phone)) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Serial or Phone number required']));
}

$serialEsc   = $conn->real_escape_string($serial);
$capacityEsc = $conn->real_escape_string($capacity);
$custEsc     = $conn->real_escape_string($customerName);
$plantEsc    = $conn->real_escape_string($plantName);
$devEsc      = $conn->real_escape_string($deviceName);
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
if (!empty($deviceName))$custUpdates[] = "Customer = '$devEsc'";
if (!empty($plantName)) $custUpdates[] = "Addrl2 = '$plantEsc'";
if (!empty($dealerCode))$custUpdates[] = "Appuser = '$dealerEsc'";
if (!empty($phone))     $custUpdates[] = "Phone = '$phoneEsc'";

if (!empty($custUpdates)) {
    $checkCust = $conn->query("SELECT Serial FROM customer_data WHERE $whereCust LIMIT 1");
    if ($checkCust && $checkCust->num_rows > 0) {
        $sqlCustUpdate = "UPDATE customer_data SET " . implode(", ", $custUpdates) . " WHERE $whereCust";
        $conn->query($sqlCustUpdate);
    } else if (!empty($serial)) {
        $sqlCustInsert = "INSERT INTO customer_data (Serial, Customer, Addrl2, model, Phone, Appuser) 
            VALUES ('$serialEsc', '$devEsc', '$plantEsc', '$capacityEsc', '$phoneEsc', '$dealerEsc')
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
if (!empty($deviceName))$nowUpdates[] = "customer = '$devEsc'";
if (!empty($dealerCode))$nowUpdates[] = "dealercode = '$dealerEsc'";
if (!empty($phone))     $nowUpdates[] = "phone = '$phoneEsc'";

if (!empty($nowUpdates)) {
    $sqlNowUpdate = "UPDATE inverter_data_now SET " . implode(", ", $nowUpdates) . " WHERE $whereNow";
    $conn->query($sqlNowUpdate);
}

// 3. Update users table if customerName is given
if (!empty($customerName) && !empty($phone)) {
    $conn->query("UPDATE users SET username = '$custEsc' WHERE phone IN ($inSql)");
}

$conn->close();

echo json_encode([
    'status'        => 'success',
    'message'       => 'Inverter details updated successfully',
    'serial'        => $serial,
    'capacity'      => $capacity,
    'customer_name' => $customerName,
    'plant_name'    => $plantName,
    'device_name'   => $deviceName,
]);
?>
