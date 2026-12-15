<?php
/**
 * inverter_params_api.php
 * Dealer protection parameter config, read/write command queueing, 30s poll verification, and audit logging.
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-cache, no-store, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/inverter_param_config.php';

$conn = getDbConnection();
ensureInverterParamTables($conn);

$rawInput = file_get_contents('php://input');
$body = [];
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $body = $decoded;
    }
}

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? $body['action'] ?? 'state')));
$serial = trim((string)($_GET['serial'] ?? $_POST['serial'] ?? $body['serial'] ?? ''));
$dealerId = trim((string)($_GET['dealer_user_id'] ?? $_POST['dealer_user_id'] ?? $body['dealer_user_id'] ?? $_POST['dealer_code'] ?? $body['dealer_code'] ?? ''));

function buildConfigResponse(): array {
    $out = [];
    foreach (INDEX_PROTECTION_PARAM_CONFIG as $k => $cfg) {
        $out[$k] = [
            'key'      => $cfg['key'],
            'code'     => $cfg['code'],
            'label'    => $cfg['label'],
            'unit'     => $cfg['unit'],
            'min'      => $cfg['min'],
            'max'      => $cfg['max'],
            'step'     => $cfg['step'],
            'decimals' => $cfg['decimals'],
        ];
    }
    return $out;
}

function getDeviceOnlineStatus(mysqli $conn, string $serial): array {
    $sEsc = $conn->real_escape_string($serial);
    $ageSec = null;
    $lastUpdate = null;
    $lastUpdateMs = null;
    $devRes = @$conn->query("SELECT `last_update`, UNIX_TIMESTAMP(`last_update`) * 1000 AS `last_update_ms`, TIMESTAMPDIFF(SECOND, `last_update`, NOW()) AS `age_sec`
                             FROM `inverter_data_now` WHERE `serial` = '$sEsc' LIMIT 1");
    if ($devRes && $devRes->num_rows > 0) {
        $devRow = $devRes->fetch_assoc();
        $lastUpdate = $devRow['last_update'] ?? null;
        if ($devRow['last_update_ms'] !== null) {
            $lastUpdateMs = intval($devRow['last_update_ms']);
        }
        if ($devRow['age_sec'] !== null) {
            $ageSec = intval($devRow['age_sec']);
        }
    }
    return [
        'online'         => ($ageSec !== null && $ageSec <= 600),
        'age_sec'        => $ageSec,
        'last_update'    => $lastUpdate,
        'last_update_ms' => $lastUpdateMs,
    ];
}

function readStoredState(mysqli $conn, string $serial): ?array {
    $sEsc = $conn->real_escape_string($serial);
    $ovp = null;
    $uvp = null;
    $fh = null;
    $fl = null;
    $restart = null;
    $lastReadAt = null;
    $lastReadMs = null;
    $cmdId = null;

    $res = @$conn->query("SELECT `serial`, `ovp`, `uvp`, `fh`, `fl`, `restart`, `last_read_at`, UNIX_TIMESTAMP(`last_read_at`) * 1000 AS `last_read_ms`, `source_command_id`
                          FROM `inverter_param_state` WHERE `serial` = '$sEsc' LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if ($row['last_read_at'] !== null) {
            $ovp = $row['ovp'] !== null ? floatval($row['ovp']) : null;
            $uvp = $row['uvp'] !== null ? floatval($row['uvp']) : null;
            $fh = $row['fh'] !== null ? floatval($row['fh']) : null;
            $fl = $row['fl'] !== null ? floatval($row['fl']) : null;
            $restart = isset($row['restart']) && $row['restart'] !== null ? floatval($row['restart']) : null;
            $lastReadAt = $row['last_read_at'];
            $lastReadMs = $row['last_read_ms'] !== null ? intval($row['last_read_ms']) : null;
            $cmdId = $row['source_command_id'] !== null ? intval($row['source_command_id']) : null;
        }
    }

    // Legacy fallback: check customer_data cuts + inverter_data_now echo/toinverter
    $custRes = @$conn->query("SELECT `mainslowcut`, `mainshighcut`, `flowcut`, `fhighcut`, `restartdelay`, `echo` FROM `customer_data` WHERE `Serial` = '$sEsc' LIMIT 1");
    $custRow = ($custRes && $custRes->num_rows > 0) ? $custRes->fetch_assoc() : [];
    $nowRes = @$conn->query("SELECT `last_update`, UNIX_TIMESTAMP(`last_update`) * 1000 AS `last_update_ms`, `echo`, `toinverter` FROM `inverter_data_now` WHERE `serial` = '$sEsc' LIMIT 1");
    $nowRow = ($nowRes && $nowRes->num_rows > 0) ? $nowRes->fetch_assoc() : [];

    $rawEcho = trim((string)($custRow['echo'] ?? '') . ' ' . (string)($nowRow['echo'] ?? '') . ' ' . (string)($nowRow['toinverter'] ?? ''));
    $extracted = extractMicrocontrollerParamReport($custRow, $rawEcho);
    $legacyParams = $extracted['params'] ?? [];

    if ($ovp === null && isset($legacyParams['ovp'])) $ovp = floatval($legacyParams['ovp']);
    if ($uvp === null && isset($legacyParams['uvp'])) $uvp = floatval($legacyParams['uvp']);
    if ($fh === null && isset($legacyParams['fh'])) $fh = floatval($legacyParams['fh']);
    if ($fl === null && isset($legacyParams['fl'])) $fl = floatval($legacyParams['fl']);
    if ($restart === null && isset($legacyParams['restart'])) $restart = floatval($legacyParams['restart']);

    if ($ovp === null && $uvp === null && $fh === null && $fl === null && $restart === null) {
        return null;
    }
    if ($lastReadAt === null && !empty($nowRow['last_update'])) {
        $lastReadAt = $nowRow['last_update'];
        $lastReadMs = $nowRow['last_update_ms'] !== null ? intval($nowRow['last_update_ms']) : null;
    }

    return [
        'ovp'          => $ovp,
        'uvp'          => $uvp,
        'fh'           => $fh,
        'fl'           => $fl,
        'restart'      => $restart,
        'last_read_at' => $lastReadAt,
        'last_read_ms' => $lastReadMs,
        'command_id'   => $cmdId,
    ];
}

if ($action === 'config') {
    echo json_encode([
        'status' => 'success',
        'config' => buildConfigResponse(),
    ]);
    $conn->close();
    exit;
}

if ($serial === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: serial']);
    $conn->close();
    exit;
}

$sEsc = $conn->real_escape_string($serial);

if ($action === 'state') {
    $state = readStoredState($conn, $serial);
    $devStatus = getDeviceOnlineStatus($conn, $serial);
    $audit = [];
    $audRes = $conn->query("SELECT `id`, `dealer_user_id`, `action`, `old_values_json`, `new_values_json`, `verified_values_json`, `created_at`
                            FROM `inverter_param_audit_log` WHERE `serial` = '$sEsc' ORDER BY `id` DESC LIMIT 10");
    if ($audRes) {
        while ($ar = $audRes->fetch_assoc()) {
            $audit[] = $ar;
        }
    }
    echo json_encode([
        'status'              => 'success',
        'serial'              => $serial,
        'device_online'       => $devStatus['online'],
        'last_update_age_sec' => $devStatus['age_sec'],
        'params'              => $state ? [
            'ovp'     => $state['ovp'],
            'uvp'     => $state['uvp'],
            'fh'      => $state['fh'],
            'fl'      => $state['fl'],
            'restart' => $state['restart'],
        ] : null,
        'last_read_at' => $state['last_read_at'] ?? null,
        'last_read_ms' => $state['last_read_ms'] ?? null,
        'config'       => buildConfigResponse(),
        'audit'        => $audit,
    ]);
    $conn->close();
    exit;
}

if ($action === 'read') {
    if (!checkRateLimit('param_read_' . $serial, 20, 60)) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => 'Too many read requests. Wait a moment.']);
        $conn->close();
        exit;
    }

    // Expire stale pending commands
    @$conn->query("UPDATE `inverter_param_commands` SET `status` = 'timeout' WHERE `serial` = '$sEsc' AND `status` IN ('queued', 'dispatched') AND `expires_at` < NOW()");

    $state = readStoredState($conn, $serial);
    $statePayload = $state ? [
        'ovp'     => $state['ovp'],
        'uvp'     => $state['uvp'],
        'fh'      => $state['fh'],
        'fl'      => $state['fl'],
        'restart' => $state['restart'],
    ] : null;

    // Fast offline check so UI does not stall 30s waiting on an offline microcontroller
    $ageSec = null;
    $devRes = @$conn->query("SELECT TIMESTAMPDIFF(SECOND, `last_update`, NOW()) AS `age_sec` FROM `inverter_data_now` WHERE `serial` = '$sEsc' LIMIT 1");
    if ($devRes && $devRes->num_rows > 0) {
        $devRow = $devRes->fetch_assoc();
        if ($devRow['age_sec'] !== null) {
            $ageSec = intval($devRow['age_sec']);
        }
    }
    $isOffline = ($ageSec === null || $ageSec > 600);
    if ($isOffline) {
        echo json_encode([
            'status'              => 'offline',
            'serial'              => $serial,
            'device_online'       => false,
            'last_update_age_sec' => $ageSec,
            'params'              => $statePayload,
            'last_read_at'        => $state['last_read_at'] ?? null,
            'last_read_ms'        => $state['last_read_ms'] ?? null,
            'message'             => 'Inverter not responding',
            'config'              => buildConfigResponse(),
        ]);
        $conn->close();
        exit;
    }

    // Reuse an existing fresh queued READ command (< 10s old) to avoid duplicate queue spam
    $cmdId = 0;
    $reuseRes = @$conn->query("SELECT `id` FROM `inverter_param_commands`
                               WHERE `serial` = '$sEsc' AND `command_type` = 'READ' AND `status` = 'queued'
                                 AND `created_at` >= DATE_SUB(NOW(), INTERVAL 10 SECOND)
                               ORDER BY `id` DESC LIMIT 1");
    if ($reuseRes && $reuseRes->num_rows > 0) {
        $cmdId = intval($reuseRes->fetch_assoc()['id']);
    } else {
        $dealerEsc = $conn->real_escape_string($dealerId);
        $sql = "INSERT INTO `inverter_param_commands` (`serial`, `command_type`, `status`, `dealer_user_id`, `expires_at`)
                VALUES ('$sEsc', 'READ', 'queued', '$dealerEsc', DATE_ADD(NOW(), INTERVAL 30 SECOND))";
        if (!$conn->query($sql)) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to queue read command']);
            $conn->close();
            exit;
        }
        $cmdId = intval($conn->insert_id);
    }

    echo json_encode([
        'status'              => 'queued',
        'command_id'          => $cmdId,
        'serial'              => $serial,
        'device_online'       => true,
        'last_update_age_sec' => $ageSec,
        'params'              => $statePayload,
        'last_read_at'        => $state['last_read_at'] ?? null,
        'last_read_ms'        => $state['last_read_ms'] ?? null,
        'expires_in_sec'      => 30,
        'config'              => buildConfigResponse(),
    ]);
    $conn->close();
    exit;
}

if ($action === 'write') {
    if ($dealerId === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'dealer_user_id is required for audit logging']);
        $conn->close();
        exit;
    }
    if (!checkRateLimit('param_write_' . $serial, 15, 60)) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => 'Rate limited. Please wait before writing again.']);
        $conn->close();
        exit;
    }

    $requested = [];
    $errors = [];
    foreach (INDEX_PROTECTION_PARAM_CONFIG as $k => $cfg) {
        $rawVal = $_POST[$k] ?? $body[$k] ?? $_POST[$cfg['legacy_key']] ?? $body[$cfg['legacy_key']] ?? null;
        if ($k === 'restart' && ($rawVal === null || trim((string)$rawVal) === '')) {
            // Optional for older clients that do not send restart delay yet
            continue;
        }
        if ($rawVal === null || trim((string)$rawVal) === '' || !is_numeric((string)$rawVal)) {
            $errors[$k] = "{$cfg['code']} must be a numeric value";
            continue;
        }
        $num = round(floatval($rawVal), (int)$cfg['decimals']);
        if ($num < (float)$cfg['min'] || $num > (float)$cfg['max']) {
            $errors[$k] = "{$cfg['code']} must be between {$cfg['min']} and {$cfg['max']} {$cfg['unit']}";
            continue;
        }
        $requested[$k] = $num;
    }

    if (isset($requested['ovp'], $requested['uvp']) && $requested['ovp'] <= $requested['uvp']) {
        $errors['ovp'] = 'OVP must be greater than UVP';
    }
    if (isset($requested['fh'], $requested['fl']) && $requested['fh'] <= $requested['fl']) {
        $errors['fh'] = 'FH must be greater than FL';
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode([
            'status'  => 'error',
            'message' => implode('; ', array_values($errors)),
            'errors'  => $errors,
            'config'  => buildConfigResponse(),
        ]);
        $conn->close();
        exit;
    }

    $currentState = readStoredState($conn, $serial);
    $oldValues = $currentState ? [
        'ovp'     => $currentState['ovp'],
        'uvp'     => $currentState['uvp'],
        'fh'      => $currentState['fh'],
        'fl'      => $currentState['fl'],
        'restart' => $currentState['restart'],
    ] : null;

    $dealerEsc = $conn->real_escape_string($dealerId);
    $oldJsonEsc = $conn->real_escape_string(json_encode($oldValues));
    $reqJsonEsc = $conn->real_escape_string(json_encode($requested));
    $mode = strtolower(trim((string)($_GET['mode'] ?? $_POST['mode'] ?? $body['mode'] ?? '')));

    if ($mode === 'legacy') {
        $toInvHtml = '';
        $custSets = [];
        foreach ($requested as $k => $valNum) {
            if (!isset(INDEX_PROTECTION_PARAM_CONFIG[$k])) continue;
            $cfg = INDEX_PROTECTION_PARAM_CONFIG[$k];
            $fmt = number_format((float)$valNum, (int)$cfg['decimals'], '.', '');
            $legacyKey = $cfg['legacy_key'];
            $toInvHtml .= '<p>' . $legacyKey . '=' . htmlspecialchars($fmt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
            $custSets[] = "`$legacyKey` = '" . $conn->real_escape_string($fmt) . "'";
        }
        $toInvEsc = $conn->real_escape_string($toInvHtml);
        @$conn->query("UPDATE `inverter_data_now` SET `toinverter` = '$toInvEsc' WHERE `serial` = '$sEsc'");
        if (!empty($custSets)) {
            @$conn->query("UPDATE `customer_data` SET `echo` = '$toInvEsc', " . implode(', ', $custSets) . " WHERE `Serial` = '$sEsc'");
        }

        $ovpSql = number_format((float)$requested['ovp'], 0, '.', '');
        $uvpSql = number_format((float)$requested['uvp'], 0, '.', '');
        $fhSql = number_format((float)$requested['fh'], 1, '.', '');
        $flSql = number_format((float)$requested['fl'], 1, '.', '');
        if (isset($requested['restart'])) {
            $rstSql = number_format((float)$requested['restart'], 0, '.', '');
            @$conn->query("INSERT INTO `inverter_param_state` (`serial`, `ovp`, `uvp`, `fh`, `fl`, `restart`, `last_read_at`)
                           VALUES ('$sEsc', $ovpSql, $uvpSql, $fhSql, $flSql, $rstSql, NOW())
                           ON DUPLICATE KEY UPDATE `ovp` = $ovpSql, `uvp` = $uvpSql, `fh` = $fhSql, `fl` = $flSql, `restart` = $rstSql, `last_read_at` = NOW()");
        } else {
            @$conn->query("INSERT INTO `inverter_param_state` (`serial`, `ovp`, `uvp`, `fh`, `fl`, `last_read_at`)
                           VALUES ('$sEsc', $ovpSql, $uvpSql, $fhSql, $flSql, NOW())
                           ON DUPLICATE KEY UPDATE `ovp` = $ovpSql, `uvp` = $uvpSql, `fh` = $fhSql, `fl` = $flSql, `last_read_at` = NOW()");
        }

        @$conn->query("INSERT INTO `inverter_param_audit_log`
                       (`serial`, `dealer_user_id`, `action`, `old_values_json`, `new_values_json`, `verified_values_json`)
                       VALUES ('$sEsc', '$dealerEsc', 'WRITE_QUEUED_LEGACY', '$oldJsonEsc', '$reqJsonEsc', '$reqJsonEsc')");

        $freshState = readStoredState($conn, $serial);
        echo json_encode([
            'status'       => 'applied',
            'mode'         => 'legacy',
            'verified'     => true,
            'serial'       => $serial,
            'params'       => $requested,
            'last_read_at' => $freshState['last_read_at'] ?? date('Y-m-d H:i:s'),
            'last_read_ms' => $freshState['last_read_ms'] ?? (time() * 1000),
            'message'      => 'Protection settings queued to inverter via cloud.',
            'config'       => buildConfigResponse(),
        ]);
        $conn->close();
        exit;
    }

    $sqlCmd = "INSERT INTO `inverter_param_commands`
               (`serial`, `command_type`, `status`, `dealer_user_id`, `old_values_json`, `requested_payload_json`, `expires_at`)
               VALUES ('$sEsc', 'WRITE', 'queued', '$dealerEsc', '$oldJsonEsc', '$reqJsonEsc', DATE_ADD(NOW(), INTERVAL 35 SECOND))";
    if (!$conn->query($sqlCmd)) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to queue parameter write']);
        $conn->close();
        exit;
    }
    $cmdId = intval($conn->insert_id);

    @$conn->query("INSERT INTO `inverter_param_audit_log`
                   (`serial`, `dealer_user_id`, `action`, `command_id`, `old_values_json`, `new_values_json`)
                   VALUES ('$sEsc', '$dealerEsc', 'WRITE_QUEUED', $cmdId, '$oldJsonEsc', '$reqJsonEsc')");

    echo json_encode([
        'status'         => 'queued',
        'command_id'     => $cmdId,
        'serial'         => $serial,
        'expires_in_sec' => 30,
        'config'         => buildConfigResponse(),
    ]);
    $conn->close();
    exit;
}

if ($action === 'poll') {
    $cmdId = intval($_GET['command_id'] ?? $_POST['command_id'] ?? $body['command_id'] ?? 0);
    if ($cmdId <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing command_id']);
        $conn->close();
        exit;
    }

    // Expire if past deadline
    @$conn->query("UPDATE `inverter_param_commands`
                   SET `status` = 'timeout'
                   WHERE `id` = $cmdId AND `serial` = '$sEsc' AND `status` IN ('queued', 'dispatched') AND `expires_at` < NOW()");

    $res = $conn->query("SELECT *, UNIX_TIMESTAMP(`responded_at`) * 1000 AS `responded_ms`
                         FROM `inverter_param_commands` WHERE `id` = $cmdId AND `serial` = '$sEsc' LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Command not found']);
        $conn->close();
        exit;
    }
    $cmd = $res->fetch_assoc();
    $st = strtolower((string)$cmd['status']);

    // Log timeout once if a WRITE timed out
    if ($st === 'timeout' && strtoupper((string)$cmd['command_type']) === 'WRITE') {
        $chkAudit = @$conn->query("SELECT `id` FROM `inverter_param_audit_log` WHERE `command_id` = $cmdId AND `action` = 'WRITE_TIMEOUT' LIMIT 1");
        if (!$chkAudit || $chkAudit->num_rows === 0) {
            $dealerEsc = $conn->real_escape_string((string)($cmd['dealer_user_id'] ?? ''));
            $oldEsc = $conn->real_escape_string((string)($cmd['old_values_json'] ?? ''));
            $newEsc = $conn->real_escape_string((string)($cmd['requested_payload_json'] ?? ''));
            @$conn->query("INSERT INTO `inverter_param_audit_log` (`serial`, `dealer_user_id`, `action`, `command_id`, `old_values_json`, `new_values_json`)
                           VALUES ('$sEsc', '$dealerEsc', 'WRITE_TIMEOUT', $cmdId, '$oldEsc', '$newEsc')");
        }
    }

    $readback = json_decode((string)($cmd['readback_values_json'] ?? ''), true);
    $mismatches = json_decode((string)($cmd['mismatch_keys_json'] ?? ''), true);
    $state = readStoredState($conn, $serial);

    echo json_encode([
        'status'       => $st,
        'command_id'   => $cmdId,
        'command_type' => $cmd['command_type'],
        'verified'     => $st === 'verified',
        'mismatches'   => is_array($mismatches) ? $mismatches : [],
        'params'       => is_array($readback) ? $readback : ($state ? [
            'ovp'     => $state['ovp'],
            'uvp'     => $state['uvp'],
            'fh'      => $state['fh'],
            'fl'      => $state['fl'],
            'restart' => $state['restart'],
        ] : null),
        'last_read_at' => $cmd['responded_at'] ?? ($state['last_read_at'] ?? null),
        'last_read_ms' => $cmd['responded_ms'] !== null ? intval($cmd['responded_ms']) : ($state['last_read_ms'] ?? null),
        'message'      => $st === 'timeout' ? 'Inverter not responding' : null,
        'config'       => buildConfigResponse(),
    ]);
    $conn->close();
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => "Unsupported action: $action"]);
$conn->close();
?>
