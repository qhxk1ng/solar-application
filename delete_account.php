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

$type       = isset($data['type'])        ? trim((string)$data['type'])        : 'customer'; // 'dealer' or 'customer'
$dealerCode = isset($data['dealer_code']) ? trim((string)$data['dealer_code']) : '';
$phone      = isset($data['phone'])       ? trim((string)$data['phone'])       : '';
$serial     = isset($data['serial'])      ? trim((string)$data['serial'])      : '';

$conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

if ($type === 'dealer' || $type === 'installer') {
    if (empty($dealerCode) && empty($phone)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Installer code or phone is required']);
        exit;
    }

    $codeEsc  = $conn->real_escape_string($dealerCode);
    $phoneEsc = $conn->real_escape_string($phone);

    // Completely delete from dealer_data
    if (!empty($codeEsc)) {
        $conn->query("DELETE FROM dealer_data WHERE dealer_code = '$codeEsc'");
        $conn->query("DELETE FROM users WHERE dealer_id = '$codeEsc' OR username = '$codeEsc'");
        $conn->query("UPDATE inverter_data_now SET dealercode = '' WHERE dealercode = '$codeEsc'");
        $conn->query("UPDATE customer_data SET Appuser = '' WHERE Appuser = '$codeEsc'");
    }

    if (!empty($phoneEsc)) {
        $cleanPhone = preg_replace('/\D/', '', $phoneEsc);
        $raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
        $variants = array_values(array_unique([$phoneEsc, $raw10, '+91' . $raw10, '91' . $raw10, '0' . $raw10]));
        $vEsc = array_map(fn($v) => "'" . $conn->real_escape_string($v) . "'", $variants);
        $inSql = implode(',', $vEsc);

        $conn->query("DELETE FROM dealer_data WHERE phone IN ($inSql)");
        $conn->query("DELETE FROM users WHERE phone IN ($inSql) AND role = 'dealer'");
    }

    echo json_encode(['status' => 'success', 'message' => 'Installer account deleted completely']);
    $conn->close();
    exit;
}

// Complete Customer Account Deletion
if (empty($phone) && empty($serial)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Phone or serial number required for customer deletion']);
    exit;
}

$serialsToDelete = [];
if (!empty($serial)) {
    $serialsToDelete[] = $serial;
}

$cleanPhone = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
$variants = array_values(array_unique([$phone, $raw10, '+91' . $raw10, '91' . $raw10, '0' . $raw10]));
$vEsc = array_map(fn($v) => "'" . $conn->real_escape_string($v) . "'", $variants);
$inSql = implode(',', $vEsc);
$raw10Esc = $conn->real_escape_string($raw10);

if (!empty($raw10)) {
    $resSerials = $conn->query("SELECT DISTINCT serial FROM inverter_data_now WHERE phone IN ($inSql) OR phone LIKE '%$raw10Esc%'");
    if ($resSerials) {
        while ($row = $resSerials->fetch_assoc()) {
            if (!empty($row['serial'])) $serialsToDelete[] = $row['serial'];
        }
    }
}

$serialsToDelete = array_values(array_unique($serialsToDelete));

// 1. Delete from users table
if (!empty($raw10)) {
    $conn->query("DELETE FROM users WHERE phone IN ($inSql) OR phone LIKE '%$raw10Esc%'");
}

// 2. Delete from inverter_data_now and customer_data
if (!empty($raw10)) {
    $conn->query("DELETE FROM inverter_data_now WHERE phone IN ($inSql) OR phone LIKE '%$raw10Esc%'");
    $conn->query("DELETE FROM customer_data WHERE Phone IN ($inSql) OR Phone LIKE '%$raw10Esc%'");
}

// 3. Purge all graph data for identified serials
foreach ($serialsToDelete as $s) {
    $sEsc = $conn->real_escape_string($s);
    $conn->query("DELETE FROM inverter_data_now WHERE serial = '$sEsc'");
    $conn->query("DELETE FROM customer_data WHERE Serial = '$sEsc'");
    $conn->query("DELETE FROM inverter_data_graph_day WHERE serial_yymmdd LIKE '$sEsc%'");
    $conn->query("DELETE FROM inverter_data_graph_month WHERE serial_yymm LIKE '$sEsc%'");
    $conn->query("DELETE FROM inverter_data_graph_year WHERE serial_yy LIKE '$sEsc%'");
    $conn->query("DELETE FROM inverter_data_graph_total WHERE serial = '$sEsc'");
}

// 4. Clear pending deletion requests
if (!empty($raw10)) {
    $conn->query("DELETE FROM deletion_requests WHERE phone IN ($inSql) OR phone LIKE '%$raw10Esc%'");
}

$conn->close();

echo json_encode([
    'status' => 'success',
    'message' => 'Customer account and telemetry completely deleted'
]);
?>
