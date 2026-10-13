<?php
/**
 * delete_account.php — Account Deletion Endpoint
 *
 * STRATEGY:
 * - Tables that track USERS (users, dealer_data): DELETE the row
 * - Tables that track INVERTER HARDWARE (customer_data, inverter_data_now,
 *   graph tables): UPDATE to clear personal data only — the inverter serial,
 *   telemetry, and production history rows are KEPT so the hardware can be
 *   re-assigned to a new owner. Tables are NEVER dropped or truncated.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!$data) $data = $_POST;

$type       = isset($data['type'])        ? trim((string)$data['type'])        : 'customer';
$dealerCode = isset($data['dealer_code']) ? trim((string)$data['dealer_code']) : '';
$phone      = isset($data['phone'])       ? trim((string)$data['phone'])       : '';
$serial     = isset($data['serial'])      ? trim((string)$data['serial'])      : '';

$rateKey = !empty($phone) ? $phone : (!empty($serial) ? $serial : $dealerCode);
if (!checkRateLimit('delete_account_' . $rateKey, 3, 3600)) {
    http_response_code(429);
    echo json_encode(['status' => 'error', 'message' => 'Too many account deletion requests. Please try again later.']);
    exit;
}

$conn = getDbConnection();

// ── Helper: phone variants ────────────────────────────────────────
function buildPhoneSql(mysqli $conn, string $phone): array {
    $clean = preg_replace('/\D/', '', $phone);
    $raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
    $variants = array_values(array_unique([
        $phone, $raw10, '+91' . $raw10, '91' . $raw10, '0' . $raw10
    ]));
    $esc = [];
    foreach ($variants as $v) {
        $esc[] = "'" . $conn->real_escape_string($v) . "'";
    }
    return ['inSql' => implode(',', $esc), 'raw10' => $raw10];
}

// ── INSTALLER / DEALER DELETION ───────────────────────────────────
if ($type === 'dealer' || $type === 'installer') {
    if (empty($dealerCode) && empty($phone)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Installer code or phone is required']);
        exit;
    }

    $codeEsc = $conn->real_escape_string($dealerCode);

    if (!empty($dealerCode)) {
        // Delete dealer identity rows
        $conn->query("DELETE FROM dealer_data WHERE dealer_code = '$codeEsc'");
        $conn->query("DELETE FROM users WHERE dealer_id = '$codeEsc'");
        // Unlink (don't delete) inverter assignments
        $conn->query("UPDATE inverter_data_now SET dealercode = '' WHERE dealercode = '$codeEsc'");
        $conn->query("UPDATE customer_data SET Appuser = '' WHERE Appuser = '$codeEsc'");
    }

    if (!empty($phone)) {
        ['inSql' => $inSql] = buildPhoneSql($conn, $phone);
        // Find and unlink any inverters assigned to this dealer
        $codesToUnlink = [];
        $resD = $conn->query("SELECT dealer_code FROM dealer_data WHERE phone IN ($inSql)");
        if ($resD) {
            while ($r = $resD->fetch_assoc()) {
                if (!empty($r['dealer_code'])) $codesToUnlink[] = $r['dealer_code'];
            }
        }
        $resU = $conn->query("SELECT dealer_id FROM users WHERE phone IN ($inSql) AND (role = 'dealer' OR role = 'installer')");
        if ($resU) {
            while ($r = $resU->fetch_assoc()) {
                if (!empty($r['dealer_id'])) $codesToUnlink[] = $r['dealer_id'];
            }
        }
        foreach (array_unique($codesToUnlink) as $c) {
            $cEsc = $conn->real_escape_string($c);
            $conn->query("UPDATE inverter_data_now SET dealercode = '' WHERE dealercode = '$cEsc'");
            $conn->query("UPDATE customer_data SET Appuser = '' WHERE Appuser = '$cEsc'");
        }
        // Delete dealer identity rows only
        $conn->query("DELETE FROM dealer_data WHERE phone IN ($inSql)");
        $conn->query("DELETE FROM users WHERE phone IN ($inSql) AND (role = 'dealer' OR role = 'installer')");
    }

    echo json_encode(['status' => 'success', 'message' => 'Installer account deleted. Inverter assignments preserved.']);
    $conn->close();
    exit;
}

// ── CUSTOMER / OWNER DELETION ─────────────────────────────────────
if (empty($phone) && empty($serial)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Phone or serial number required']);
    exit;
}

['inSql' => $inSql, 'raw10' => $raw10] = buildPhoneSql($conn, $phone);
$raw10Esc = $conn->real_escape_string($raw10);

// 1. Collect serials linked to this phone
$serialsLinked = [];
if (!empty($serial)) $serialsLinked[] = $serial;
if (!empty($raw10)) {
    $resS = $conn->query("SELECT DISTINCT serial FROM inverter_data_now WHERE phone IN ($inSql)");
    if ($resS) {
        while ($row = $resS->fetch_assoc()) {
            if (!empty($row['serial'])) $serialsLinked[] = $row['serial'];
        }
    }
}
$serialsLinked = array_values(array_unique($serialsLinked));

// 2. DELETE user login record — this row can go
if (!empty($raw10)) {
    $conn->query("DELETE FROM users WHERE phone IN ($inSql) OR username IN ($inSql)");
}

// 3. CLEAR personal data in inverter_data_now — keep the row & serial alive
if (!empty($raw10)) {
    $conn->query("UPDATE inverter_data_now 
                  SET phone = '', customer = '', dealercode = ''
                  WHERE phone IN ($inSql)");
}

// 4. CLEAR personal data in customer_data — keep the row & serial alive
if (!empty($raw10)) {
    $conn->query("UPDATE customer_data 
                  SET Phone = '', Customer = '', Apppass = '', Email = '', Appuser = ''
                  WHERE Phone IN ($inSql)");
}

// 5. Also clear by specific serial if provided
foreach ($serialsLinked as $s) {
    $sEsc = $conn->real_escape_string($s);
    $conn->query("UPDATE customer_data 
                  SET Phone = '', Customer = '', Apppass = '', Email = '', Appuser = ''
                  WHERE Serial = '$sEsc'");
    $conn->query("UPDATE inverter_data_now 
                  SET phone = '', customer = '', dealercode = ''
                  WHERE serial = '$sEsc'");
    // NOTE: Graph tables (inverter_data_graph_day/month/year, inverter_total_data)
    // are intentionally NOT deleted — historical production data is preserved
    // for the hardware device and can be viewed by the next owner.
}

// 6. Remove audit/deletion request log entries for this phone
if (!empty($raw10)) {
    $conn->query("DELETE FROM deletion_requests WHERE phone IN ($inSql)");
}

$conn->close();

echo json_encode([
    'status'  => 'success',
    'message' => 'Account deleted. Inverter data and production history preserved for hardware reassignment.',
    'serials_unlinked' => $serialsLinked,
]);
?>
