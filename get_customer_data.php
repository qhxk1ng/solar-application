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

// 1. Fetch real-time telemetry from inverter_data_now
$sqlNow = "SELECT 
    n.*, 
    TIMESTAMPDIFF(SECOND, n.last_update, NOW()) AS last_update_age_sec
FROM inverter_data_now n
WHERE n.serial IN ($serialList)";
$resNow = $conn->query($sqlNow);
$nowMap = [];
if ($resNow) {
    while ($r = $resNow->fetch_assoc()) {
        $sKey = trim($r['serial']);
        $nowMap[$sKey] = $r;
        $nowMap[strtoupper($sKey)] = $r;
        $nowMap[strtolower($sKey)] = $r;
    }
}

// 2. Fetch customer records from customer_data table (authoritative customer database)
$sqlCust = "SELECT * FROM customer_data WHERE Serial IN ($serialList)";
$resCust = $conn->query($sqlCust);
$custMap = [];
if ($resCust) {
    while ($r = $resCust->fetch_assoc()) {
        $sKey = trim($r['Serial']);
        $custMap[$sKey] = $r;
        $custMap[strtoupper($sKey)] = $r;
        $custMap[strtolower($sKey)] = $r;
    }
}

// 3. Fetch user accounts from users table
$sqlUsr = "SELECT serial, username, phone, dealer_id FROM users WHERE serial IN ($serialList)";
$resUsr = $conn->query($sqlUsr);
$usrMap = [];
if ($resUsr) {
    while ($r = $resUsr->fetch_assoc()) {
        if (!empty($r['serial'])) {
            $sKey = trim($r['serial']);
            $usrMap[$sKey] = $r;
            $usrMap[strtoupper($sKey)] = $r;
            $usrMap[strtolower($sKey)] = $r;
        }
    }
}

$data = [];
foreach ($serials as $s) {
    $sTrim = trim($s);
    $now = $nowMap[$sTrim] ?? ($nowMap[strtoupper($sTrim)] ?? ($nowMap[strtolower($sTrim)] ?? []));
    $cust = $custMap[$sTrim] ?? ($custMap[strtoupper($sTrim)] ?? ($custMap[strtolower($sTrim)] ?? []));
    $usr = $usrMap[$sTrim] ?? ($usrMap[strtoupper($sTrim)] ?? ($usrMap[strtolower($sTrim)] ?? []));

    $record = [];
    $record['serial'] = $sTrim;

    // Customer Name: Customer database -> Users table -> Telemetry
    $record['customer'] = !empty($cust['Customer']) ? $cust['Customer'] : (!empty($usr['username']) ? $usr['username'] : ($now['customer'] ?? 'Customer'));
    $record['Customer'] = $record['customer'];
    // site_name = the plant/site name stored in customer_data (used as dropdown group header)
    $record['site_name'] = !empty($cust['Customer']) ? $cust['Customer'] : '';
    $record['siteName']  = $record['site_name'];

    // Phone Number
    $record['phone'] = !empty($cust['Phone']) ? $cust['Phone'] : (!empty($usr['phone']) ? $usr['phone'] : ($now['phone'] ?? ''));
    $record['Phone'] = $record['phone'];

    // Address & Location from customer_data / users
    $addr1 = trim((string)($cust['Addrl1'] ?? ($cust['address'] ?? ($cust['Address'] ?? ''))));
    $city  = trim((string)($cust['City']   ?? ($cust['city'] ?? '')));
    $dist  = trim((string)($cust['District'] ?? ($cust['district'] ?? '')));
    $state = trim((string)($cust['State']  ?? ($cust['state'] ?? ($cust['country'] ?? ($cust['Country'] ?? '')))));
    $pin   = trim((string)($cust['PIN']    ?? ($cust['pin'] ?? ($cust['postal_code'] ?? ''))));

    $addrParts = array_filter([$addr1, $city, $dist, $state, $pin], fn($p) => !empty($p));
    $fullAddress = implode(', ', $addrParts);

    $record['address']     = $addr1;
    $record['city']        = $city;
    $record['district']    = $dist;
    $record['state']       = $state;
    $record['pin']         = $pin;
    $record['full_address']= $fullAddress;
    $record['location']    = !empty($fullAddress) ? $fullAddress : (!empty($city) ? $city : (!empty($dist) ? $dist : ''));

    // Dealer Code
    $record['dealercode'] = !empty($cust['Appuser']) ? $cust['Appuser'] : (!empty($usr['dealer_id']) ? $usr['dealer_id'] : ($now['dealercode'] ?? ''));
    $record['Appuser'] = $record['dealercode'];

    // ── CAPACITY / MODEL RESOLUTION ──
    // Priority 1: Customer Database explicit model entered by user (customer_data.model)
    $rawModel = '';
    $custModelRaw = trim((string)($cust['model'] ?? ($cust['Model'] ?? ($cust['capacity'] ?? ($cust['Capacity'] ?? ($cust['kw'] ?? ($cust['KW'] ?? '')))))));
    if (!empty($custModelRaw) && $custModelRaw !== '0' && $custModelRaw !== '0.0' && $custModelRaw !== '0.00' && strtolower($custModelRaw) !== 'null') {
        $rawModel = $custModelRaw;
    }

    // Priority 2: Inverter telemetry model
    if (empty($rawModel)) {
        $nowModelRaw = trim((string)($now['model'] ?? ($now['Model'] ?? ($now['capacity'] ?? ($now['Capacity'] ?? ($now['kw'] ?? ($now['KW'] ?? '')))))));
        if (!empty($nowModelRaw) && $nowModelRaw !== '0' && $nowModelRaw !== '0.0' && $nowModelRaw !== '0.00' && strtolower($nowModelRaw) !== 'null') {
            $rawModel = $nowModelRaw;
        }
    }

    // Priority 3: Hardware Echo strings
    if (empty($rawModel)) {
        $echoSources = [
            $cust['echo'] ?? '',
            $now['echo'] ?? '',
            $now['toinverter'] ?? '',
        ];
        foreach ($echoSources as $echoStr) {
            if (empty($echoStr)) continue;
            if (preg_match('/(?:model|capacity|cap|rating|size|kw|kva)\s*[:=]\s*(\d+(?:\.\d+)?)/i', $echoStr, $m)) {
                $val = floatval($m[1]);
                if ($val > 0) { $rawModel = strval($val >= 100 ? $val / 1000.0 : $val); break; }
            }
            if (preg_match('/(\d+(?:\.\d+)?)\s*(?:kw|kva|w\b)/i', $echoStr, $m)) {
                $val = floatval($m[1]);
                if ($val > 0) { $rawModel = strval($val >= 100 ? $val / 1000.0 : $val); break; }
            }
        }
    }

    // Parse and normalize model to numeric kW string
    if (!empty($rawModel)) {
        if (preg_match('/(\d+(?:\.\d+)?)/', $rawModel, $matches)) {
            $numVal = floatval($matches[1]);
            if ($numVal >= 100) $numVal = $numVal / 1000.0;
            $rawModel = strval($numVal);
        }
    } else {
        $rawModel = '3.3'; // Standard default rating
    }

    $record['model'] = $rawModel;
    $record['capacity'] = $rawModel;

    // Power & Generation Metrics
    $record['power'] = isset($now['power']) ? $now['power'] : (isset($cust['P']) ? $cust['P'] : '0.0');
    $record['P']     = $record['power'];
    $record['today'] = isset($now['today']) ? $now['today'] : (isset($cust['Today']) ? $cust['Today'] : '0.0');
    $record['Today'] = $record['today'];
    $record['month'] = isset($now['month']) ? $now['month'] : (isset($cust['Month']) ? $cust['Month'] : '0.0');
    $record['Month'] = $record['month'];
    $record['year']  = isset($now['year']) ? $now['year'] : (isset($cust['Year']) ? $cust['Year'] : '0.0');
    $record['Year']  = $record['year'];
    $record['total'] = isset($now['total']) ? $now['total'] : (isset($cust['Total']) ? $cust['Total'] : '0.0');
    $record['Total'] = $record['total'];

    // Electrical Metrics
    $record['fault'] = isset($now['fault']) ? $now['fault'] : (isset($cust['Fault']) ? $cust['Fault'] : '0');
    $record['Fault'] = $record['fault'];
    $record['time']  = isset($now['time']) ? $now['time'] : (isset($cust['Time']) ? $cust['Time'] : '');
    $record['Time']  = $record['time'];
    $record['date']  = isset($now['date']) ? $now['date'] : (isset($cust['Date']) ? $cust['Date'] : '');
    $record['Date']  = $record['date'];
    $record['vgrid'] = isset($now['vgrid']) ? $now['vgrid'] : (isset($cust['Va']) ? $cust['Va'] : '0');
    $record['igrid'] = isset($now['igrid']) ? $now['igrid'] : (isset($cust['Ia']) ? $cust['Ia'] : '0');
    $record['vpanel']= isset($now['vpanel']) ? $now['vpanel'] : (isset($cust['Vp']) ? $cust['Vp'] : '0');
    $record['ipanel']= isset($now['ipanel']) ? $now['ipanel'] : (isset($cust['Ip']) ? $cust['Ip'] : '0');
    $record['freq']  = isset($now['freq']) ? $now['freq'] : (isset($cust['f']) ? $cust['f'] : '0');
    $record['temp']  = isset($now['temp']) ? $now['temp'] : (isset($cust['T']) ? $cust['T'] : '0');
    $record['echo']  = isset($now['echo']) ? $now['echo'] : (isset($cust['echo']) ? $cust['echo'] : '');
    $record['last_update'] = $now['last_update'] ?? '';

    // Online Status Calculation
    $ageSec = isset($now['last_update_age_sec']) ? (int)$now['last_update_age_sec'] : 999999;
    $dtAgeSec = 999999;
    if (!empty($record['date']) && !empty($record['time'])) {
        $parsedTs = strtotime(str_replace('/', '-', (string)$record['date']) . ' ' . (string)$record['time']);
        if ($parsedTs !== false) {
            $dtAgeSec = time() - $parsedTs;
        }
    }
    $effectiveAge = min($ageSec, abs($dtAgeSec));
    $isOnline = ($effectiveAge >= -120 && $effectiveAge <= 360);

    $record['last_update_age_sec'] = $effectiveAge;
    $record['is_online']           = $isOnline;
    $record['isOnline']            = $isOnline;

    $faultVal = trim((string)$record['fault']);
    if (!empty($faultVal) && $faultVal !== '0') {
        $record['status'] = 'Fault';
    } else if ($isOnline) {
        $record['status'] = 'Online';
    } else {
        $record['status'] = 'Offline';
    }

    $data[] = $record;
}

echo json_encode([
    'status'  => 'success',
    'records' => count($data),
    'data'    => $data
]);

$conn->close();
?>
