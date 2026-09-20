<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data || !is_array($data)) {
    $data = $_POST;
}

$phone      = isset($data['phone'])       ? trim((string)$data['phone'])       : null;
$dealerCode = isset($data['dealer_code']) ? trim((string)$data['dealer_code']) : (isset($data['dealercode']) ? trim((string)$data['dealercode']) : (isset($data['installer_code']) ? trim((string)$data['installer_code']) : ''));
$serialsIn  = isset($data['serials'])     ? (array)$data['serials']            : (isset($data['serial']) ? explode(',', (string)$data['serial']) : []);

if (empty($phone) && empty($serialsIn)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Phone number or serial number is required']);
    exit;
}

try {
    $conn = getDbConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// 1. Generate phone variants (+91, 91, 0, 10-digit, formatted)
$variants = [];
$raw10 = '';
if (!empty($phone)) {
    $clean = preg_replace('/\D/', '', $phone);
    $raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
    $variants = array_values(array_unique(array_filter([
        (string)$phone,
        $clean,
        $raw10,
        '+91' . $raw10,
        '+91 ' . $raw10,
        '+91-' . $raw10,
        '91' . $raw10,
        '91 ' . $raw10,
        '0' . $raw10,
    ])));
}

$vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
$inSql = !empty($vEscaped) ? implode(',', $vEscaped) : "''";
$raw10Esc = $conn->real_escape_string($raw10);
$codeEsc = $conn->real_escape_string($dealerCode);

// 2. Collect all associated serials
$allSerials = [];
foreach ($serialsIn as $s) {
    $st = trim((string)$s);
    if (!empty($st)) $allSerials[] = $st;
}

if (!empty($phone)) {
    // Find serials from users table
    $sqlU = "SELECT serial FROM users WHERE phone IN ($inSql) OR phone LIKE '%$raw10Esc' OR username IN ($inSql)";
    $resU = $conn->query($sqlU);
    if ($resU) {
        while ($row = $resU->fetch_assoc()) {
            if (!empty($row['serial'])) {
                $parts = explode(',', $row['serial']);
                foreach ($parts as $p) {
                    $pt = trim($p);
                    if (!empty($pt)) $allSerials[] = $pt;
                }
            }
        }
    }

    // Find serials from customer_data table
    $sqlC = "SELECT Serial FROM customer_data WHERE Phone IN ($inSql) OR Phone LIKE '%$raw10Esc'";
    $resC = $conn->query($sqlC);
    if ($resC) {
        while ($row = $resC->fetch_assoc()) {
            if (!empty($row['Serial'])) {
                $parts = explode(',', $row['Serial']);
                foreach ($parts as $p) {
                    $pt = trim($p);
                    if (!empty($pt)) $allSerials[] = $pt;
                }
            }
        }
    }

    // Find serials from inverter_data_now table
    $sqlN = "SELECT serial FROM inverter_data_now WHERE phone IN ($inSql) OR phone LIKE '%$raw10Esc'";
    $resN = $conn->query($sqlN);
    if ($resN) {
        while ($row = $resN->fetch_assoc()) {
            if (!empty($row['serial'])) {
                $allSerials[] = trim($row['serial']);
            }
        }
    }
}

$allSerials = array_values(array_unique(array_filter($allSerials)));
$sEscaped = array_map(function($s) use ($conn) { return "'" . $conn->real_escape_string($s) . "'"; }, $allSerials);
$inSerials = !empty($sEscaped) ? implode(',', $sEscaped) : '';

// 3. Update customer_data table (Appuser)
$custConds = [];
if (!empty($variants)) {
    $custConds[] = "Phone IN ($inSql)";
    if (!empty($raw10Esc)) $custConds[] = "Phone LIKE '%$raw10Esc'";
}
if (!empty($inSerials)) {
    $custConds[] = "Serial IN ($inSerials)";
}
if (!empty($custConds)) {
    $sqlCust = "UPDATE customer_data SET Appuser = '$codeEsc' WHERE " . implode(' OR ', $custConds);
    $conn->query($sqlCust);
}

// 4. Update users table (dealer_id)
$userConds = [];
if (!empty($variants)) {
    $userConds[] = "phone IN ($inSql)";
    $userConds[] = "username IN ($inSql)";
    if (!empty($raw10Esc)) $userConds[] = "phone LIKE '%$raw10Esc'";
}
if (!empty($inSerials)) {
    $userConds[] = "serial IN ($inSerials)";
}
if (!empty($userConds)) {
    $sqlUsers = "UPDATE users SET dealer_id = '$codeEsc' WHERE " . implode(' OR ', $userConds);
    $conn->query($sqlUsers);
}

// 5. Update inverter_data_now table (dealercode + phone if empty)
$nowConds = [];
if (!empty($variants)) {
    $nowConds[] = "phone IN ($inSql)";
    if (!empty($raw10Esc)) $nowConds[] = "phone LIKE '%$raw10Esc'";
}
if (!empty($inSerials)) {
    $nowConds[] = "serial IN ($inSerials)";
}
if (!empty($nowConds)) {
    $phoneUpdate = !empty($raw10Esc) ? ", phone = IF(phone IS NULL OR phone = '', '$raw10Esc', phone)" : "";
    $sqlNow = "UPDATE inverter_data_now SET dealercode = '$codeEsc'$phoneUpdate WHERE " . implode(' OR ', $nowConds);
    $conn->query($sqlNow);
}

echo json_encode([
    'status'      => 'success',
    'message'     => 'Installer code updated successfully',
    'dealer_code' => $dealerCode,
    'serials'     => $allSerials
]);
?>
