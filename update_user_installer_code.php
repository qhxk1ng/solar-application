<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data) {
    $data = $_POST;
}

$phone      = isset($data['phone'])       ? trim((string)$data['phone'])       : null;
$dealerCode = isset($data['dealer_code']) ? trim((string)$data['dealer_code']) : (isset($data['dealercode']) ? trim((string)$data['dealercode']) : '');

if (empty($phone)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Phone number is required']);
    exit;
}

@mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}

// Generate phone variants (+91, 91, 0, 10-digit)
$clean = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
$variants = array_values(array_unique([
    (string)$phone,
    $raw10,
    '+91' . $raw10,
    '91' . $raw10,
    '0' . $raw10,
]));

$vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
$inSql = implode(',', $vEscaped);
$codeEsc = $conn->real_escape_string($dealerCode);

// 1. Update inverter_data_now
$sqlNow = "UPDATE inverter_data_now SET dealercode = '$codeEsc' WHERE phone IN ($inSql)";
$conn->query($sqlNow);

// 2. Update users table dealer_id
$sqlUsers = "UPDATE users SET dealer_id = '$codeEsc' WHERE phone IN ($inSql) OR username IN ($inSql)";
$conn->query($sqlUsers);

// 3. Update customer_data table Appuser
$sqlCust = "UPDATE customer_data SET Appuser = '$codeEsc' WHERE Phone IN ($inSql)";
$conn->query($sqlCust);

$conn->close();

echo json_encode([
    'status' => 'success',
    'message' => 'Installer code updated successfully',
    'dealer_code' => $dealerCode
]);
?>
