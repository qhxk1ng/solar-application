<?php
// delete_inverter.php — Inverter & Site Permanent Purge / Unlink Endpoint
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Accept JSON body OR form-encoded POST
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$serial      = trim((string)($input['serial']      ?? ''));
$serialsRaw  = trim((string)($input['serials']     ?? ''));
$phone       = trim((string)($input['phone']       ?? ''));
$dealer_code = trim((string)($input['dealer_code'] ?? ''));
$caller      = trim((string)($input['caller']      ?? 'unknown'));
$action      = trim((string)($input['action']      ?? $input['mode'] ?? 'delete'));
$plantName   = trim((string)($input['plant_name']  ?? $input['site_name'] ?? ''));
$otp         = trim((string)($input['otp']         ?? ''));
$sessionId   = trim((string)($input['session_id']  ?? ''));
$inverterPin = trim((string)($input['inverter_pin'] ?? $input['pin'] ?? ''));

// Collect all serial numbers to process
$serialsList = [];
if (!empty($serial)) {
    foreach (explode(',', $serial) as $p) {
        $pt = trim($p);
        if (!empty($pt) && !in_array($pt, $serialsList)) $serialsList[] = $pt;
    }
}
if (!empty($serialsRaw)) {
    foreach (explode(',', $serialsRaw) as $p) {
        $pt = trim($p);
        if (!empty($pt) && !in_array($pt, $serialsList)) $serialsList[] = $pt;
    }
}

if (empty($serialsList) && empty($plantName) && empty($phone)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Serial number, site name, or phone is required']);
    exit;
}

$conn = getDbConnection();

// Phone variants for matching
$cleanPhone = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
$phoneVariants = array_values(array_unique(array_filter([
    $phone,
    $cleanPhone,
    $raw10,
    '+91' . $raw10,
    '+91 ' . $raw10,
    '+91-' . $raw10,
    '91' . $raw10,
    '91 ' . $raw10,
    '0' . $raw10,
])));
$phoneInSql = !empty($phoneVariants)
    ? implode(',', array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $phoneVariants))
    : "''";
$raw10Esc = $conn->real_escape_string($raw10);

// If action is delete_site, also find all serials linked to that plant & phone/dealer in customer_data
if (($action === 'delete_site' || !empty($plantName))) {
    $plantEsc = $conn->real_escape_string($plantName);
    if (!empty($phoneVariants)) {
        $qSite = "SELECT DISTINCT Serial FROM customer_data WHERE (UPPER(TRIM(Addrl2)) = UPPER('$plantEsc') OR Addrl2 = '$plantEsc') AND (Phone IN ($phoneInSql) OR Phone LIKE '%$raw10Esc')";
        $resSite = $conn->query($qSite);
        if ($resSite) {
            while ($r = $resSite->fetch_assoc()) {
                $s = trim((string)($r['Serial'] ?? ''));
                if (!empty($s) && !in_array($s, $serialsList)) {
                    $serialsList[] = $s;
                }
            }
        }
    }
    if (!empty($dealer_code)) {
        $dcEsc = $conn->real_escape_string($dealer_code);
        $qSiteD = "SELECT DISTINCT Serial FROM customer_data WHERE (UPPER(TRIM(Addrl2)) = UPPER('$plantEsc') OR Addrl2 = '$plantEsc') AND (Appuser = '$dcEsc' OR UPPER(TRIM(Appuser)) = UPPER('$dcEsc'))";
        $resSiteD = $conn->query($qSiteD);
        if ($resSiteD) {
            while ($r = $resSiteD->fetch_assoc()) {
                $s = trim((string)($r['Serial'] ?? ''));
                if (!empty($s) && !in_array($s, $serialsList)) {
                    $serialsList[] = $s;
                }
            }
        }
    }
}

// ── 1. ACTION: REQUEST UNLINK OTP (Optional web flow only) ────────────────────
if ($action === 'request_unlink_otp') {
    // If phone exists, send SMS OTP for web callers
    if (empty($raw10)) {
        echo json_encode([
            'success'      => true,
            'is_unclaimed' => true,
            'message'      => "No registered phone found. You can unlink directly.",
            'serial'       => $serial,
        ]);
        exit;
    }

    $digits2F = '91' . $raw10;
    $template = urlencode('Registration OTP');
    $url = "https://2factor.in/API/V1/" . TWO_FACTOR_API_KEY . "/SMS/$digits2F/AUTOGEN2/$template";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    $resData = json_decode($resp, true);
    $newSessionId = $resData['Details'] ?? '';

    $maskedPhone = '+91 ' . substr($raw10, 0, 2) . '******' . substr($raw10, -2);
    echo json_encode([
        'success'      => true,
        'message'      => "Verification code sent to registered number {$maskedPhone}.",
        'session_id'   => $newSessionId,
        'masked_phone' => $maskedPhone,
        'serial'       => $serial,
    ]);
    exit;
}

// ── 2. ACTION: UNLINK (Clears customer + dealer association, keeps customer account) ──
if ($action === 'unlink' || $action === 'verify_and_unlink') {
    $unlinked = [];
    foreach ($serialsList as $s) {
        $sEsc = $conn->real_escape_string($s);
        // Clear customer + dealer association in customer_data
        $conn->query("UPDATE customer_data SET Phone = NULL, Email = NULL, Appuser = NULL WHERE TRIM(UPPER(Serial)) = UPPER('$sEsc') OR Serial = '$sEsc'");
        // Clear customer + dealer association in inverter_data_now
        $conn->query("UPDATE inverter_data_now SET phone = NULL, email = NULL, customer = NULL, dealercode = NULL WHERE TRIM(UPPER(serial)) = UPPER('$sEsc') OR serial = '$sEsc'");
        // Remove serial from customer's users row without deleting the user account
        $resU = $conn->query("SELECT id, serial FROM users WHERE serial = '$sEsc' OR serial LIKE '%$sEsc%'");
        if ($resU) {
            while ($rU = $resU->fetch_assoc()) {
                $uId = (int)$rU['id'];
                $parts = explode(',', (string)$rU['serial']);
                $kept = [];
                foreach ($parts as $p) {
                    $pt = trim($p);
                    if (!empty($pt) && strcasecmp($pt, $s) !== 0) $kept[] = $pt;
                }
                $newSer = !empty($kept) ? "'" . $conn->real_escape_string(implode(',', $kept)) . "'" : "NULL";
                $conn->query("UPDATE users SET serial = $newSer WHERE id = $uId");
            }
        }
        $unlinked[] = $s;
    }

    echo json_encode([
        'status'   => 'success',
        'success'  => true,
        'message'  => "Inverter(s) unlinked successfully.",
        'serials'  => $unlinked,
        'action'   => 'unlink',
    ]);
    exit;
}

// ── 3. ACTION: FULL DELETE / PURGE (Permanently wipes records from database) ───
// Direct deletion confirmed by user in app. No OTP verification required.
$deletedSerials = [];
$details = [];

foreach ($serialsList as $s) {
    $sEsc = $conn->real_escape_string($s);

    // 1. Delete from customer_data
    $conn->query("DELETE FROM customer_data WHERE TRIM(UPPER(Serial)) = UPPER('$sEsc') OR Serial = '$sEsc'");
    $affCust = $conn->affected_rows;

    // 2. Delete from inverter_data_now
    $conn->query("DELETE FROM inverter_data_now WHERE TRIM(UPPER(serial)) = UPPER('$sEsc') OR serial = '$sEsc'");
    $affNow = $conn->affected_rows;

    // 3. Remove serial from users table (handles both single and comma-separated serials)
    $resU = $conn->query("SELECT id, serial FROM users WHERE serial = '$sEsc' OR serial LIKE '%$sEsc%'");
    if ($resU) {
        while ($rU = $resU->fetch_assoc()) {
            $uId = (int)$rU['id'];
            $parts = explode(',', (string)$rU['serial']);
            $kept = [];
            foreach ($parts as $p) {
                $pt = trim($p);
                if (!empty($pt) && strcasecmp($pt, $s) !== 0) $kept[] = $pt;
            }
            $newSer = !empty($kept) ? "'" . $conn->real_escape_string(implode(',', $kept)) . "'" : "NULL";
            $conn->query("UPDATE users SET serial = $newSer WHERE id = $uId");
        }
    }

    // 4. Delete from historical inverter_data if table exists
    $tCheck = $conn->query("SHOW TABLES LIKE 'inverter_data'");
    if ($tCheck && $tCheck->num_rows > 0) {
        $conn->query("DELETE FROM inverter_data WHERE TRIM(UPPER(serial)) = UPPER('$sEsc') OR serial = '$sEsc'");
    }

    // 5. Delete from daily, monthly, yearly graph tables if present
    foreach (['inverter_data_graph_day', 'inverter_data_graph_month', 'inverter_data_graph_year', 'inverter_total_data'] as $gt) {
        $gtCheck = $conn->query("SHOW TABLES LIKE '$gt'");
        if ($gtCheck && $gtCheck->num_rows > 0) {
            $conn->query("DELETE FROM $gt WHERE TRIM(UPPER(serial)) = UPPER('$sEsc') OR serial = '$sEsc' OR serial LIKE '{$sEsc}_%'");
        }
    }

    $deletedSerials[] = $s;
    $details[] = "$s (customer_data: $affCust, inverter_data_now: $affNow)";
}

// If site name was given, also purge any lingering site records in customer_data for this user or dealer
if (!empty($plantName)) {
    $plantEsc = $conn->real_escape_string($plantName);
    if (!empty($phoneVariants)) {
        $conn->query("DELETE FROM customer_data WHERE (TRIM(UPPER(Addrl2)) = UPPER('$plantEsc') OR Addrl2 = '$plantEsc') AND (Phone IN ($phoneInSql) OR Phone LIKE '%$raw10Esc')");
    }
    if (!empty($dealer_code)) {
        $dcEsc = $conn->real_escape_string($dealer_code);
        $conn->query("DELETE FROM customer_data WHERE (TRIM(UPPER(Addrl2)) = UPPER('$plantEsc') OR Addrl2 = '$plantEsc') AND (Appuser = '$dcEsc' OR UPPER(TRIM(Appuser)) = UPPER('$dcEsc'))");
    }
}

echo json_encode([
    'status'          => 'success',
    'success'         => true,
    'message'         => !empty($plantName) ? "Site '{$plantName}' and associated inverters purged from database successfully." : "Inverter(s) deleted and purged from database successfully.",
    'deleted_serials' => $deletedSerials,
    'details'         => $details,
]);
exit;
