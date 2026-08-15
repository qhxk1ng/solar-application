<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$host = '192.168.1.10';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]));
}
$conn->query("SET time_zone = '+05:30'");

// Get parameters
$serial  = isset($_GET['serial'])  ? trim((string)$_GET['serial'])  : null;
$appuser = isset($_GET['appuser']) ? trim((string)$_GET['appuser']) : (isset($_GET['dealer_code']) ? trim((string)$_GET['dealer_code']) : null);
$phone   = isset($_GET['phone'])   ? trim((string)$_GET['phone'])   : null;

if (!$serial && !$appuser && !$phone) {
    die(json_encode(['status' => 'error', 'message' => 'Missing parameter: appuser, serial or phone required']));
}

$serials = [];

// 1. If dealer ID / sharing code (appuser) is given, get serials from inverter_data_now, users, and customer_data
if (!empty($appuser)) {
    $appuserEsc = $conn->real_escape_string($appuser);

    // Check inverter_data_now
    $sqlInv = "SELECT DISTINCT serial FROM inverter_data_now WHERE dealercode = '$appuserEsc'";
    $resInv = $conn->query($sqlInv);
    if ($resInv) {
        while ($row = $resInv->fetch_assoc()) {
            if (!empty($row['serial'])) $serials[] = $row['serial'];
        }
    }

    // Check users table (dealer_id)
    $sqlUsr = "SELECT DISTINCT serial FROM users WHERE dealer_id = '$appuserEsc' AND serial IS NOT NULL AND serial != ''";
    $resUsr = $conn->query($sqlUsr);
    if ($resUsr) {
        while ($row = $resUsr->fetch_assoc()) {
            if (!empty($row['serial'])) $serials[] = $row['serial'];
        }
    }

    // Check customer_data (Appuser)
    $sqlCust = "SELECT DISTINCT Serial FROM customer_data WHERE Appuser = '$appuserEsc'";
    $resCust = $conn->query($sqlCust);
    if ($resCust) {
        while ($row = $resCust->fetch_assoc()) {
            if (!empty($row['Serial'])) $serials[] = $row['Serial'];
        }
    }
}

// 2. If phone is provided, generate all 4 phone variants (+91, 91, 0, 10-digit) for thorough matching
if (!empty($phone)) {
    $cleanPhone = preg_replace('/\D/', '', $phone);
    $raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;

    $variants = array_values(array_unique([
        $phone,
        $raw10,
        '+91' . $raw10,
        '91' . $raw10,
        '0' . $raw10,
    ]));

    $vEscaped = array_map(function($v) use ($conn) {
        return "'" . $conn->real_escape_string($v) . "'";
    }, $variants);
    $inSql = implode(',', $vEscaped);
    $raw10Esc = $conn->real_escape_string($raw10);

    // Check inverter_data_now table
    $sqlNowSerials = "SELECT DISTINCT serial FROM inverter_data_now WHERE phone IN ($inSql) OR phone LIKE '%$raw10Esc%'";
    $resNowSerials = $conn->query($sqlNowSerials);
    if ($resNowSerials) {
        while ($row = $resNowSerials->fetch_assoc()) {
            if (!empty($row['serial'])) $serials[] = $row['serial'];
        }
    }

    // Check users table (user account to serial binding)
    $sqlUserSerials = "SELECT DISTINCT serial FROM users WHERE (phone IN ($inSql) OR phone LIKE '%$raw10Esc%') AND serial IS NOT NULL AND serial != ''";
    $resUserSerials = $conn->query($sqlUserSerials);
    if ($resUserSerials) {
        while ($row = $resUserSerials->fetch_assoc()) {
            if (!empty($row['serial'])) $serials[] = $row['serial'];
        }
    }

    // Check customer_data table
    $sqlCustSerials = "SELECT DISTINCT Serial FROM customer_data WHERE Phone IN ($inSql) OR Phone LIKE '%$raw10Esc%'";
    $resCustSerials = $conn->query($sqlCustSerials);
    if ($resCustSerials) {
        while ($row = $resCustSerials->fetch_assoc()) {
            if (!empty($row['Serial'])) $serials[] = $row['Serial'];
        }
    }
}

// 3. Directly passed serial
if (!empty($serial)) {
    $serials[] = trim($serial);
}

$serials = array_values(array_unique(array_filter($serials)));

if (empty($serials)) {
    echo json_encode(['status' => 'success', 'records' => 0, 'data' => []]);
    $conn->close();
    exit;
}

$quotedSerials = array_map(fn($s) => "'" . $conn->real_escape_string($s) . "'", $serials);
$serialList = implode(",", $quotedSerials);

$sqlData = "SELECT 
    n.*, 
    TIMESTAMPDIFF(SECOND, n.last_update, NOW()) AS last_update_age_sec,
    c.model AS cust_model,
    c.echo AS cust_echo,
    c.Customer AS cust_name
FROM inverter_data_now n
LEFT JOIN customer_data c ON (n.serial = c.Serial)
WHERE n.serial IN ($serialList)";

$result = $conn->query($sqlData);

$data = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $ageSec = isset($row['last_update_age_sec']) ? (int)$row['last_update_age_sec'] : 999999;
        
        // Also check date and time columns as secondary check
        $dtAgeSec = 999999;
        if (!empty($row['date']) && !empty($row['time'])) {
            $parsedTs = strtotime(str_replace('/', '-', (string)$row['date']) . ' ' . (string)$row['time']);
            if ($parsedTs !== false) {
                $dtAgeSec = time() - $parsedTs;
            }
        }
        
        $effectiveAge = min($ageSec, abs($dtAgeSec));
        // Online if data arrived within the last 6 minutes (360 seconds)
        $isOnline = ($effectiveAge >= -120 && $effectiveAge <= 360);

        $row['last_update_age_sec'] = $effectiveAge;
        $row['is_online']           = $isOnline;
        $row['isOnline']            = $isOnline;
        
        // Fallback model/capacity extraction
        $rawModel = !empty($row['model']) && $row['model'] != '0' && $row['model'] != '0.00' 
            ? (string)$row['model'] 
            : (!empty($row['cust_model']) && $row['cust_model'] != '0' ? (string)$row['cust_model'] : '');

        if (empty($rawModel) || $rawModel === '0' || $rawModel === '0.0' || $rawModel === '0.00') {
            $echoSources = [
                $row['echo'] ?? '',
                $row['toinverter'] ?? '',
                $row['cust_echo'] ?? ''
            ];
            foreach ($echoSources as $echoStr) {
                if (empty($echoStr)) continue;
                if (preg_match('/(?:model|capacity|cap|rating|size|kw|kva)\s*[:=]\s*(\d+(?:\.\d+)?)/i', $echoStr, $m)) {
                    $val = floatval($m[1]);
                    if ($val > 0) {
                        $rawModel = strval($val >= 100 ? $val / 1000.0 : $val);
                        break;
                    }
                }
                if (preg_match('/(\d+(?:\.\d+)?)\s*(?:kw|kva|w\b)/i', $echoStr, $m)) {
                    $val = floatval($m[1]);
                    if ($val > 0) {
                        $rawModel = strval($val >= 100 ? $val / 1000.0 : $val);
                        break;
                    }
                }
            }
        }

        // If still not found, default to 3.3 kW
        if (empty($rawModel) || $rawModel === '0' || $rawModel === '0.0' || $rawModel === '0.00') {
            $rawModel = '3.3';
        }

        $row['model']    = $rawModel;
        $row['capacity'] = $rawModel;

        $fault = isset($row['fault']) ? trim((string)$row['fault']) : '0';
        if (!empty($fault) && $fault !== '0') {
            $row['status'] = 'Fault';
        } else if ($isOnline) {
            $row['status'] = 'Online';
        } else {
            $row['status'] = 'Offline';
        }

        $data[] = $row;
    }
}

echo json_encode([
    'status'  => 'success',
    'records' => count($data),
    'data'    => $data
]);

$conn->close();
?>
