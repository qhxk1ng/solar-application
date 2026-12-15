<?php
/**
 * inverter_param_config.php
 * Shared protection parameter metadata/bounds, MySQL schema creation,
 * microcontroller command queueing, read-back verification, and telemetry logging.
 */

const INDEX_PROTECTION_PARAM_CONFIG = [
    'ovp' => [
        'key'        => 'ovp',
        'legacy_key' => 'mainshighcut',
        'code'       => 'OVP',
        'label'      => 'Grid Over-Voltage Protection (OVP)',
        'unit'       => 'V',
        'min'        => 240.0,
        'max'        => 270.0,
        'step'       => 1.0,
        'decimals'   => 0,
        'tolerance'  => 0.5,
    ],
    'uvp' => [
        'key'        => 'uvp',
        'legacy_key' => 'mainslowcut',
        'code'       => 'UVP',
        'label'      => 'Grid Under-Voltage Protection (UVP)',
        'unit'       => 'V',
        'min'        => 160.0,
        'max'        => 200.0,
        'step'       => 1.0,
        'decimals'   => 0,
        'tolerance'  => 0.5,
    ],
    'fh' => [
        'key'        => 'fh',
        'legacy_key' => 'fhighcut',
        'code'       => 'FH',
        'label'      => 'Over-Frequency Limit (FH)',
        'unit'       => 'Hz',
        'min'        => 50.1,
        'max'        => 53.0,
        'step'       => 0.1,
        'decimals'   => 1,
        'tolerance'  => 0.05,
    ],
    'fl' => [
        'key'        => 'fl',
        'legacy_key' => 'flowcut',
        'code'       => 'FL',
        'label'      => 'Under-Frequency Limit (FL)',
        'unit'       => 'Hz',
        'min'        => 47.0,
        'max'        => 49.9,
        'step'       => 0.1,
        'decimals'   => 1,
        'tolerance'  => 0.05,
    ],
    'restart' => [
        'key'        => 'restart',
        'legacy_key' => 'restartdelay',
        'code'       => 'RST',
        'label'      => 'Restart Delay',
        'unit'       => 's',
        'min'        => 60.0,
        'max'        => 200.0,
        'step'       => 1.0,
        'decimals'   => 0,
        'tolerance'  => 1.0,
    ],
];

function ensureInverterParamTables(mysqli $conn): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $ensured = true;

    @$conn->query("CREATE TABLE IF NOT EXISTS `inverter_param_state` (
        `serial` VARCHAR(64) NOT NULL,
        `ovp` DECIMAL(7,2) DEFAULT NULL,
        `uvp` DECIMAL(7,2) DEFAULT NULL,
        `fh` DECIMAL(6,2) DEFAULT NULL,
        `fl` DECIMAL(6,2) DEFAULT NULL,
        `restart` DECIMAL(7,2) DEFAULT NULL,
        `last_read_at` DATETIME DEFAULT NULL,
        `source_command_id` BIGINT DEFAULT NULL,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`serial`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $colChk = @$conn->query("SHOW COLUMNS FROM `inverter_param_state` LIKE 'restart'");
    if ($colChk && $colChk->num_rows === 0) {
        @$conn->query("ALTER TABLE `inverter_param_state` ADD COLUMN `restart` DECIMAL(7,2) DEFAULT NULL AFTER `fl`");
    }

    @$conn->query("CREATE TABLE IF NOT EXISTS `inverter_param_commands` (
        `id` BIGINT NOT NULL AUTO_INCREMENT,
        `serial` VARCHAR(64) NOT NULL,
        `command_type` VARCHAR(16) NOT NULL,
        `status` VARCHAR(16) NOT NULL DEFAULT 'queued',
        `dealer_user_id` VARCHAR(128) DEFAULT NULL,
        `old_values_json` TEXT DEFAULT NULL,
        `requested_payload_json` TEXT DEFAULT NULL,
        `readback_values_json` TEXT DEFAULT NULL,
        `mismatch_keys_json` TEXT DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `dispatched_at` DATETIME DEFAULT NULL,
        `responded_at` DATETIME DEFAULT NULL,
        `expires_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_serial_status` (`serial`, `status`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS `inverter_param_audit_log` (
        `id` BIGINT NOT NULL AUTO_INCREMENT,
        `serial` VARCHAR(64) NOT NULL,
        `dealer_user_id` VARCHAR(128) NOT NULL,
        `action` VARCHAR(32) NOT NULL,
        `command_id` BIGINT DEFAULT NULL,
        `old_values_json` TEXT DEFAULT NULL,
        `new_values_json` TEXT DEFAULT NULL,
        `verified_values_json` TEXT DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_audit_serial` (`serial`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS `inverter_telemetry_history` (
        `id` BIGINT NOT NULL AUTO_INCREMENT,
        `serial` VARCHAR(64) NOT NULL,
        `recorded_at` DATETIME NOT NULL,
        `power_kw` DECIMAL(8,3) DEFAULT NULL,
        `today_kwh` DECIMAL(10,3) DEFAULT NULL,
        `vgrid` DECIMAL(7,2) DEFAULT NULL,
        `igrid` DECIMAL(7,2) DEFAULT NULL,
        `vpanel` DECIMAL(7,2) DEFAULT NULL,
        `ipanel` DECIMAL(7,2) DEFAULT NULL,
        `freq` DECIMAL(6,2) DEFAULT NULL,
        `temp` DECIMAL(6,2) DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_hist_serial_ts` (`serial`, `recorded_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function parseFlexibleParamFloat($raw): ?float {
    if ($raw === null) {
        return null;
    }
    $s = trim((string)$raw);
    if ($s === '' || strtolower($s) === 'null') {
        return null;
    }
    if (!is_numeric($s)) {
        return null;
    }
    return floatval($s);
}

/**
 * Extracts reported protection values from microcontroller telemetry payload.
 * Returns associative array with keys from ['ovp', 'uvp', 'fh', 'fl'] plus optional '_cmd_id'.
 */
function extractMicrocontrollerParamReport(array $payload, string $rawBody = ''): array {
    $lowerMap = [];
    foreach ($payload as $k => $v) {
        $lowerMap[strtolower(trim((string)$k))] = $v;
    }

    $aliases = [
        'ovp'     => ['ovp', 'mainshighcut', 'grid_ovp'],
        'uvp'     => ['uvp', 'mainslowcut', 'grid_uvp'],
        'fh'      => ['fh', 'fhighcut', 'freq_high'],
        'fl'      => ['fl', 'flowcut', 'freq_low'],
        'restart' => ['restart', 'restartdelay', 'rst'],
    ];

    $out = [];
    foreach ($aliases as $canon => $keys) {
        foreach ($keys as $k) {
            if (array_key_exists($k, $lowerMap)) {
                $val = parseFlexibleParamFloat($lowerMap[$k]);
                if ($val !== null) {
                    // Support 0.1x integer scaling if firmware reports integers like 513 for Hz or 2640 for 0.1V
                    if (($canon === 'fh' || $canon === 'fl') && $val > 100.0) {
                        $val = round($val / 10.0, 2);
                    } elseif (($canon === 'ovp' || $canon === 'uvp') && $val > 500.0) {
                        $val = round($val / 10.0, 2);
                    }
                    $out[$canon] = $val;
                    break;
                }
            }
        }
    }

    if ($rawBody !== '') {
        foreach ($aliases as $canon => $keys) {
            if (isset($out[$canon])) {
                continue;
            }
            foreach ($keys as $k) {
                if (preg_match('/(?:^|[<\s,&;"{])' . preg_quote($k, '/') . '\s*[:=]\s*"?([0-9]+(?:\.[0-9]+)?)"?/i', $rawBody, $m)) {
                    $val = parseFlexibleParamFloat($m[1]);
                    if ($val !== null) {
                        if (($canon === 'fh' || $canon === 'fl') && $val > 100.0) {
                            $val = round($val / 10.0, 2);
                        } elseif (($canon === 'ovp' || $canon === 'uvp') && $val > 500.0) {
                            $val = round($val / 10.0, 2);
                        }
                        $out[$canon] = $val;
                        break;
                    }
                }
            }
        }
    }

    $cmdId = null;
    foreach (['cmd_id', 'command_id'] as $ck) {
        if (isset($lowerMap[$ck]) && is_numeric($lowerMap[$ck])) {
            $cmdId = intval($lowerMap[$ck]);
            break;
        }
    }
    if ($cmdId === null && $rawBody !== '' && preg_match('/cmd_id\s*[:=]\s*"?(\d+)"?/i', $rawBody, $cm)) {
        $cmdId = intval($cm[1]);
    }

    return ['params' => $out, 'cmd_id' => $cmdId];
}

function processMicrocontrollerParamReport(mysqli $conn, string $serial, array $reported, ?int $cmdId = null): void {
    if ($serial === '' || empty($reported)) {
        return;
    }
    ensureInverterParamTables($conn);

    $sEsc = $conn->real_escape_string($serial);
    $cols = ['`serial`', '`last_read_at`'];
    $vals = ["'$sEsc'", 'NOW()'];
    $upds = ['`last_read_at` = NOW()'];

    foreach (['ovp', 'uvp', 'fh', 'fl', 'restart'] as $k) {
        if (isset($reported[$k])) {
            $num = number_format((float)$reported[$k], INDEX_PROTECTION_PARAM_CONFIG[$k]['decimals'], '.', '');
            $cols[] = "`$k`";
            $vals[] = $num;
            $upds[] = "`$k` = $num";
        }
    }

    if ($cmdId !== null && $cmdId > 0) {
        $cols[] = '`source_command_id`';
        $vals[] = (string)$cmdId;
        $upds[] = "`source_command_id` = $cmdId";
    }

    $sqlState = "INSERT INTO `inverter_param_state` (" . implode(', ', $cols) . ")
                 VALUES (" . implode(', ', $vals) . ")
                 ON DUPLICATE KEY UPDATE " . implode(', ', $upds);
    @$conn->query($sqlState);

    // Resolve matching dispatched (or queued) command
    $cmdWhere = ($cmdId !== null && $cmdId > 0)
        ? "`id` = " . intval($cmdId) . " AND `serial` = '$sEsc'"
        : "`serial` = '$sEsc' AND `status` IN ('dispatched', 'queued') ORDER BY `id` DESC LIMIT 1";
    $cmdRes = @$conn->query("SELECT * FROM `inverter_param_commands` WHERE $cmdWhere");
    if (!$cmdRes || $cmdRes->num_rows === 0) {
        return;
    }
    $cmd = $cmdRes->fetch_assoc();
    $cid = intval($cmd['id']);
    $cmdType = strtoupper((string)$cmd['command_type']);
    $readJson = $conn->real_escape_string(json_encode($reported));

    if ($cmdType === 'READ') {
        // Require at least 1 reported param; mark responded
        @$conn->query("UPDATE `inverter_param_commands`
                       SET `status` = 'responded', `readback_values_json` = '$readJson', `responded_at` = NOW()
                       WHERE `id` = $cid");
        @$conn->query("UPDATE `inverter_param_state` SET `source_command_id` = $cid WHERE `serial` = '$sEsc'");
        return;
    }

    if ($cmdType === 'WRITE') {
        $req = json_decode((string)($cmd['requested_payload_json'] ?? ''), true);
        $mismatches = [];
        if (is_array($req)) {
            foreach ($req as $k => $expectedVal) {
                if (!isset(INDEX_PROTECTION_PARAM_CONFIG[$k])) {
                    continue;
                }
                $tol = (float)INDEX_PROTECTION_PARAM_CONFIG[$k]['tolerance'];
                if (!isset($reported[$k]) || abs((float)$reported[$k] - (float)$expectedVal) > $tol) {
                    $mismatches[] = $k;
                }
            }
        }
        $nextStatus = empty($mismatches) ? 'verified' : 'mismatch';
        $misJson = $conn->real_escape_string(json_encode($mismatches));
        @$conn->query("UPDATE `inverter_param_commands`
                       SET `status` = '$nextStatus', `readback_values_json` = '$readJson', `mismatch_keys_json` = '$misJson', `responded_at` = NOW()
                       WHERE `id` = $cid");
        @$conn->query("UPDATE `inverter_param_state` SET `source_command_id` = $cid WHERE `serial` = '$sEsc'");

        $auditAction = empty($mismatches) ? 'WRITE_APPLIED' : 'WRITE_MISMATCH';
        $dealerEsc = $conn->real_escape_string((string)($cmd['dealer_user_id'] ?? ''));
        $oldEsc = $conn->real_escape_string((string)($cmd['old_values_json'] ?? ''));
        $newEsc = $conn->real_escape_string((string)($cmd['requested_payload_json'] ?? ''));
        @$conn->query("INSERT INTO `inverter_param_audit_log` (`serial`, `dealer_user_id`, `action`, `command_id`, `old_values_json`, `new_values_json`, `verified_values_json`)
                       VALUES ('$sEsc', '$dealerEsc', '$auditAction', $cid, '$oldEsc', '$newEsc', '$readJson')");
    }
}

function popNextQueuedParamCommand(mysqli $conn, string $serial): string {
    if ($serial === '') {
        return '';
    }
    ensureInverterParamTables($conn);
    $sEsc = $conn->real_escape_string($serial);
    // Mark expired commands as timeout first
    @$conn->query("UPDATE `inverter_param_commands` SET `status` = 'timeout' WHERE `serial` = '$sEsc' AND `status` IN ('queued', 'dispatched') AND `expires_at` < NOW()");

    $res = @$conn->query("SELECT * FROM `inverter_param_commands` WHERE `serial` = '$sEsc' AND `status` = 'queued' ORDER BY `id` ASC LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        return '';
    }
    $cmd = $res->fetch_assoc();
    $cid = intval($cmd['id']);
    @$conn->query("UPDATE `inverter_param_commands` SET `status` = 'dispatched', `dispatched_at` = NOW() WHERE `id` = $cid");

    if (strtoupper((string)$cmd['command_type']) === 'READ') {
        return "<p>CMD=READ_PARAMS</p><p>CMD_ID={$cid}</p>";
    }

    $req = json_decode((string)($cmd['requested_payload_json'] ?? ''), true);
    $tags = [
        "<p>CMD=WRITE_PARAMS</p>",
        "<p>CMD_ID={$cid}</p>",
    ];
    if (is_array($req)) {
        foreach (['ovp', 'uvp', 'fh', 'fl', 'restart'] as $k) {
            if (isset($req[$k])) {
                $legacy = INDEX_PROTECTION_PARAM_CONFIG[$k]['legacy_key'];
                $val = number_format((float)$req[$k], INDEX_PROTECTION_PARAM_CONFIG[$k]['decimals'], '.', '');
                $tags[] = "<p>{$legacy}={$val}</p>";
                $tags[] = "<p>" . strtoupper($k) . "={$val}</p>";
            }
        }
    }
    // Always instruct microcontroller to reply immediately with read-back values
    $tags[] = "<p>READBACK=1</p>";
    return implode('', $tags);
}

function recordInverterTelemetryHistory(
    mysqli $conn,
    string $serial,
    ?float $powerKw,
    ?float $todayKwh,
    ?float $vgrid,
    ?float $igrid,
    ?float $vpanel,
    ?float $ipanel,
    ?float $freq,
    ?float $temp
): void {
    if ($serial === '') {
        return;
    }
    ensureInverterParamTables($conn);
    $sEsc = $conn->real_escape_string($serial);
    // Avoid spamming duplicate rows within 45 seconds for the same inverter
    $recent = @$conn->query("SELECT `id` FROM `inverter_telemetry_history` WHERE `serial` = '$sEsc' AND `recorded_at` >= DATE_SUB(NOW(), INTERVAL 45 SECOND) LIMIT 1");
    if ($recent && $recent->num_rows > 0) {
        return;
    }

    $fmt = function (?float $v, int $d): string {
        return $v === null ? 'NULL' : number_format($v, $d, '.', '');
    };
    $sql = sprintf(
        "INSERT INTO `inverter_telemetry_history` (`serial`, `recorded_at`, `power_kw`, `today_kwh`, `vgrid`, `igrid`, `vpanel`, `ipanel`, `freq`, `temp`)
         VALUES ('%s', NOW(), %s, %s, %s, %s, %s, %s, %s, %s)",
        $sEsc,
        $fmt($powerKw, 3),
        $fmt($todayKwh, 3),
        $fmt($vgrid, 2),
        $fmt($igrid, 2),
        $fmt($vpanel, 2),
        $fmt($ipanel, 2),
        $fmt($freq, 2),
        $fmt($temp, 2)
    );
    @$conn->query($sql);
}
