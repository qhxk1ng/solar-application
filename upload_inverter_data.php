<?php
require_once __DIR__ . '/inverter_param_config.php';
// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Safe logging (prevents crash on Windows systems missing /tmp)
$raw_input = file_get_contents("php://input");
if (is_dir('/tmp') && is_writable('/tmp')) {
    @file_put_contents('/tmp/debug_json.log', "[" . date('Y-m-d H:i:s') . "] RAW JSON:\n" . $raw_input . "\n" . str_repeat("=", 50) . "\n", FILE_APPEND);
}

// Connect to database
@mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($mysqli->connect_error) {
    http_response_code(500);
    die(json_encode(["status" => "error", "message" => "Database connection failed: " . $mysqli->connect_error]));
}
$mysqli->query("SET time_zone = '+05:30'");

// Read and decode JSON
$json = file_get_contents("php://input");
$data = json_decode($json, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    die(json_encode(["status" => "error", "message" => json_last_error_msg()]));
}

// Validate JSON structure
if (!is_array($data) || count($data) !== 5) {
    http_response_code(400);
    die(json_encode(["status" => "error", "message" => "Invalid JSON format: Expected array with 5 sets"]));
}

// Global column map to normalize incoming microcontroller keys to lowercase DB column names
$columnMap = [
    'Serial'        => 'serial',
    'Customer'      => 'customer',
    'Model'         => 'model',
    'model'         => 'model',
    'Capacity'      => 'model',
    'capacity'      => 'model',
    'kw'            => 'model',
    'KW'            => 'model',
    'P'             => 'power',
    'Today'         => 'today',
    'Month'         => 'month',
    'Year'          => 'year',
    'Total'         => 'total',
    'Fault'         => 'fault',
    'Date'          => 'date',
    'Time'          => 'time',
    'Phone'         => 'phone',
    'Apppass'       => 'apppass',
    'Email'         => 'email',
    'Appuser'       => 'dealercode',
    'Va'            => 'vgrid',
    'Ia'            => 'igrid',
    'Vp'            => 'vpanel',
    'Ip'            => 'ipanel',
    'f'             => 'freq',
    'T'             => 'temp',
    'Serial_yymmdd' => 'serial_yymmdd',
    'Serial_yymm'   => 'serial_yymm',
    'Serial_yy'     => 'serial_yy',
];

// STEP 1: Normalize keys across ALL 5 datasets FIRST before reading credentials
foreach ($data as $idx => $set) {
    if (is_array($set)) {
        $normalized = [];
        foreach ($set as $k => $v) {
            $mappedKey = isset($columnMap[$k]) ? $columnMap[$k] : strtolower($k);
            $normalized[$mappedKey] = $v;
        }
        $data[$idx] = $normalized;
    }
}

// Auto-populate or normalize current date & time in dataset 0
if (empty($data[0]['date'])) {
    $data[0]['date'] = date('Y-m-d');
} else {
    $rawD = trim($data[0]['date']);
    if (strpos($rawD, '/') !== false) {
        $parts = explode('/', $rawD);
        if (count($parts) === 3) {
            $d = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
            $m = str_pad($parts[1], 2, '0', STR_PAD_LEFT);
            $y = strlen($parts[2]) === 2 ? '20' . $parts[2] : $parts[2];
            $data[0]['date'] = "$y-$m-$d";
        }
    }
}
if (empty($data[0]['time'])) {
    $data[0]['time'] = date('H:i:s');
}

// Extract user credentials AFTER key normalization
$user_phone     = !empty($data[0]['phone'])    ? $mysqli->real_escape_string($data[0]['phone'])    : null;
$user_password  = !empty($data[0]['apppass'])  ? $mysqli->real_escape_string($data[0]['apppass'])  : null;
$user_name      = !empty($data[0]['customer']) ? $mysqli->real_escape_string($data[0]['customer']) : null;
$user_email     = !empty($data[0]['email'])    ? $mysqli->real_escape_string($data[0]['email'])    : null;
$serial_number  = !empty($data[0]['serial'])   ? $mysqli->real_escape_string($data[0]['serial'])   : null;

// Pure Serial-Number Binding: Map telemetry strictly by Serial Number
if ($serial_number) {
    // 1. Look up registered owner in customer_data
    $owner_sql = "SELECT Phone, Customer, Appuser FROM customer_data WHERE Serial = '$serial_number' LIMIT 1";
    $owner_res = $mysqli->query($owner_sql);
    
    if ($owner_res && $owner_res->num_rows > 0) {
        $owner_row = $owner_res->fetch_assoc();
        $user_phone = $owner_row['Phone'];
        $data[0]['phone'] = $owner_row['Phone'];
        if (!empty($owner_row['Customer'])) {
            $data[0]['customer'] = $owner_row['Customer'];
        }
        if (!empty($owner_row['Appuser'])) {
            $data[0]['dealercode'] = $owner_row['Appuser'];
        }
    } else {
        // 2. Fallback: Check users table for linked serial
        $user_check = $mysqli->query("SELECT phone, username, dealer_id FROM users WHERE serial = '$serial_number' LIMIT 1");
        if ($user_check && $user_check->num_rows > 0) {
            $u_row = $user_check->fetch_assoc();
            $user_phone = $u_row['phone'];
            $data[0]['phone'] = $u_row['phone'];
            if (!empty($u_row['dealer_id'])) {
                $data[0]['dealercode'] = $u_row['dealer_id'];
            }
        }
    }
}

if (!empty($user_phone)) {
    $data[0]['phone'] = $user_phone;
}

// Table and key definitions
$tables = [
    ["table" => "inverter_data_now",           "key" => "serial"],
    ["table" => "inverter_data_graph_day",     "key" => "serial_yymmdd"],
    ["table" => "inverter_data_graph_month",   "key" => "serial_yymm"],
    ["table" => "inverter_data_graph_year",    "key" => "serial_yy"],
    ["table" => "inverter_data_graph_total",   "key" => "serial"]
];

// Process each dataset
foreach ($tables as $i => $info) {
    $row = $data[$i];
    if (!is_array($row) || empty($row)) {
        continue;
    }

    $keyName = $info["key"];
    if (!isset($row[$keyName])) {
        // Search case-insensitively for key
        foreach ($row as $rk => $rv) {
            if (strcasecmp($rk, $keyName) === 0) {
                $row[$keyName] = $rv;
                break;
            }
        }
    }

    if (!isset($row[$keyName])) {
        http_response_code(400);
        die(json_encode(["status" => "error", "message" => "Missing primary key '{$keyName}' in set $i"]));
    }

    // Fetch real columns for target table so optional metadata (e.g. kind==9) never breaks INSERT
    static $tableColsCache = [];
    $tblName = $info["table"];
    if (!isset($tableColsCache[$tblName])) {
        $colsMap = [];
        $colRes = @$mysqli->query("SHOW COLUMNS FROM `$tblName`");
        if ($colRes) {
            while ($cr = $colRes->fetch_assoc()) {
                if (!empty($cr['Field'])) {
                    $colsMap[strtolower($cr['Field'])] = $cr['Field'];
                }
            }
        }
        $tableColsCache[$tblName] = $colsMap;
    }
    $validCols = $tableColsCache[$tblName];

    $columns = [];
    $values = [];
    $updates = [];

    // Fields that must NEVER be written as columns by microcontroller payloads
    $disallowedFromMicrocontroller = [
        'customer', 'plant_name', 'site_name', 'device_name',
        'addrl1', 'addrl2', 'city', 'district', 'state', 'pincode',
        'apppass', 'cmd_id', 'command_id', 'param_report'
    ];

    foreach ($row as $key => $value) {
        $keyLower = strtolower($key);
        // Strictly ignore any name or address fields sent by microcontroller
        if (in_array($keyLower, $disallowedFromMicrocontroller)) {
            continue;
        }
        if (!empty($validCols) && !isset($validCols[$keyLower])) {
            continue;
        }

        $actualCol = !empty($validCols) ? $validCols[$keyLower] : $key;
        $safe_key = $mysqli->real_escape_string($actualCol);
        $safe_val = $mysqli->real_escape_string((string)$value);
        $columns[] = "`$safe_key`";
        $values[] = "'$safe_val'";
        if (strcasecmp($actualCol, $keyName) !== 0) {
            $updates[] = "`$safe_key`='$safe_val'";
        }
    }

    if ($info["table"] === "inverter_data_now") {
        $updates[] = "`last_update`=NOW()";
    }
    if (empty($updates)) {
        $safeKeyName = $mysqli->real_escape_string($keyName);
        $updates[] = "`$safeKeyName`=`$safeKeyName`";
    }

    $sql = "INSERT INTO `{$info["table"]}` (" . implode(", ", $columns) . ") 
            VALUES (" . implode(", ", $values) . ") 
            ON DUPLICATE KEY UPDATE " . implode(", ", $updates);

    try {
        if (!$mysqli->query($sql)) {
            error_log("SQL Error on {$info["table"]}: " . $mysqli->error);
        }
    } catch (Throwable $e) {
        error_log("Exception on {$info["table"]}: " . $e->getMessage());
    }
}


// Track Today's Min and Max Voltage & Frequency in inverter_data_now
if (!empty($serial_number) && isset($data[0])) {
    $vgrid_now = isset($data[0]['vgrid']) ? floatval($data[0]['vgrid']) : 0.0;
    $freq_now  = isset($data[0]['freq'])  ? floatval($data[0]['freq'])  : (isset($data[0]['f']) ? floatval($data[0]['f']) : 0.0);
    $today_str = date('Y-m-d');

    $minMaxParts = ["telemetry_date = '$today_str'"];
    if ($vgrid_now > 50) {
        $minMaxParts[] = "vgrid_max = IF(telemetry_date != '$today_str' OR vgrid_max IS NULL OR vgrid_max = 0, $vgrid_now, GREATEST(vgrid_max, $vgrid_now))";
        $minMaxParts[] = "vgrid_min = IF(telemetry_date != '$today_str' OR vgrid_min IS NULL OR vgrid_min = 0, $vgrid_now, LEAST(vgrid_min, $vgrid_now))";
    }
    if ($freq_now > 30) {
        $minMaxParts[] = "freq_max = IF(telemetry_date != '$today_str' OR freq_max IS NULL OR freq_max = 0, $freq_now, GREATEST(freq_max, $freq_now))";
        $minMaxParts[] = "freq_min = IF(telemetry_date != '$today_str' OR freq_min IS NULL OR freq_min = 0, $freq_now, LEAST(freq_min, $freq_now))";
    }
    $minMaxSql = "UPDATE inverter_data_now SET " . implode(", ", $minMaxParts) . " WHERE serial = '$serial_number'";
    try { @$mysqli->query($minMaxSql); } catch (Throwable $e) {}
}

// BACKFILL: Restore NULL profile fields in inverter_data_now from users table
if (!empty($serial_number)) {
    $backfill_sql = "SELECT phone, password, username, email FROM users WHERE serial = '$serial_number' LIMIT 1";
    $backfill_result = $mysqli->query($backfill_sql);

    if ($backfill_result && $backfill_result->num_rows > 0) {
        $u = $backfill_result->fetch_assoc();
        $reg_phone    = $mysqli->real_escape_string($u['phone']    ?? '');
        $reg_password = $mysqli->real_escape_string($u['password'] ?? '');
        $reg_name     = $mysqli->real_escape_string($u['username'] ?? '');
        $reg_email    = $mysqli->real_escape_string($u['email']    ?? '');

        $patch_parts = [];
        if ($reg_phone)    $patch_parts[] = "phone = IF(phone IS NULL OR phone = '', '$reg_phone', phone)";
        if ($reg_name)     $patch_parts[] = "customer = IF(customer IS NULL OR customer = '', '$reg_name', customer)";
        if ($reg_email)    $patch_parts[] = "email = IF(email IS NULL OR email = '', '$reg_email', email)";

        if (!empty($patch_parts)) {
            $patch_sql = "UPDATE inverter_data_now SET " . implode(", ", $patch_parts) . " WHERE serial = '$serial_number'";
            $mysqli->query($patch_sql);
        }
    }
}

// LEGACY SYNC: Also sync to customer_data table if serial exists
if (!empty($serial_number)) {
    $cust_p     = isset($data[0]['power']) ? $mysqli->real_escape_string($data[0]['power']) : '0';
    $cust_today = isset($data[0]['today']) ? $mysqli->real_escape_string($data[0]['today']) : '0';
    $cust_vgrid = isset($data[0]['vgrid']) ? $mysqli->real_escape_string($data[0]['vgrid']) : '0';
    $cust_igrid = isset($data[0]['igrid']) ? $mysqli->real_escape_string($data[0]['igrid']) : '0';
    $cust_vpan  = isset($data[0]['vpanel']) ? $mysqli->real_escape_string($data[0]['vpanel']) : '0';
    $cust_ipan  = isset($data[0]['ipanel']) ? $mysqli->real_escape_string($data[0]['ipanel']) : '0';
    $cust_fault = isset($data[0]['fault']) ? $mysqli->real_escape_string($data[0]['fault']) : '0';
    $cust_freq  = isset($data[0]['freq']) ? $mysqli->real_escape_string($data[0]['freq']) : (isset($data[0]['f']) ? $mysqli->real_escape_string($data[0]['f']) : '0');
    $cust_date  = $data[0]['date'];
    $cust_time  = $data[0]['time'];

    // Extract cuts & echo from data[0] or raw payload
    $echoCandidate = isset($data[0]['echo']) ? (string)$data[0]['echo'] : '';
    if (empty($echoCandidate) && !empty($raw_input)) {
        if (preg_match('/"echo"\s*:\s*"([^"]+)"/i', $raw_input, $em)) {
            $echoCandidate = $em[1];
        }
    }

    $cuts = [];
    $cutKeys = ['mainslowcut', 'mainshighcut', 'flowcut', 'fhighcut', 'restartdelay', 'islanddelay'];
    $searchStr = $echoCandidate . ' ' . $raw_input;
    foreach ($cutKeys as $ck) {
        if (isset($data[0][$ck]) && trim((string)$data[0][$ck]) !== '') {
            $cuts[$ck] = trim((string)$data[0][$ck]);
        } elseif (preg_match('/' . $ck . '\s*[:=]\s*([0-9\.]+)/i', $searchStr, $cm)) {
            $cuts[$ck] = $cm[1];
        }
    }

    $legacy_cols = ["Serial", "P", "Today", "Va", "Ia", "Vp", "Ip", "f", "Fault", "Date", "Time"];
    $legacy_vals = ["'$serial_number'", "'$cust_p'", "'$cust_today'", "'$cust_vgrid'", "'$cust_igrid'", "'$cust_vpan'", "'$cust_ipan'", "'$cust_freq'", "'$cust_fault'", "'$cust_date'", "'$cust_time'"];
    $legacy_upd = [
        "P='$cust_p'", "Today='$cust_today'", "Va='$cust_vgrid'", "Ia='$cust_igrid'", "Vp='$cust_vpan'", "Ip='$cust_ipan'", "f='$cust_freq'", "Fault='$cust_fault'", "Date='$cust_date'", "Time='$cust_time'"
    ];

    if (floatval($cust_vgrid) > 50) {
        $legacy_cols[] = "`Va_max`";
        $legacy_vals[] = "'$cust_vgrid'";
        $legacy_upd[]  = "`Va_max`=IF(Date != '$cust_date' OR Va_max IS NULL OR Va_max = 0, '$cust_vgrid', GREATEST(Va_max, '$cust_vgrid'))";
        $legacy_cols[] = "`Va_min`";
        $legacy_vals[] = "'$cust_vgrid'";
        $legacy_upd[]  = "`Va_min`=IF(Date != '$cust_date' OR Va_min IS NULL OR Va_min = 0, '$cust_vgrid', LEAST(Va_min, '$cust_vgrid'))";
    }
    if (floatval($cust_freq) > 30) {
        $legacy_cols[] = "`f_max`";
        $legacy_vals[] = "'$cust_freq'";
        $legacy_upd[]  = "`f_max`=IF(Date != '$cust_date' OR f_max IS NULL OR f_max = 0, '$cust_freq', GREATEST(f_max, '$cust_freq'))";
        $legacy_cols[] = "`f_min`";
        $legacy_vals[] = "'$cust_freq'";
        $legacy_upd[]  = "`f_min`=IF(Date != '$cust_date' OR f_min IS NULL OR f_min = 0, '$cust_freq', LEAST(f_min, '$cust_freq'))";
    }

    foreach ($cuts as $ck => $cv) {
        $cvEsc = $mysqli->real_escape_string($cv);
        $legacy_cols[] = "`$ck`";
        $legacy_vals[] = "'$cvEsc'";
        $legacy_upd[]  = "`$ck`='$cvEsc'";
    }

    if (!empty($echoCandidate)) {
        $echoEsc = $mysqli->real_escape_string($echoCandidate);
        $legacy_cols[] = "`echo`";
        $legacy_vals[] = "'$echoEsc'";
        $legacy_upd[]  = "`echo`='$echoEsc'";
        @$mysqli->query("UPDATE inverter_data_now SET echo = '$echoEsc' WHERE serial = '$serial_number'");
    }

    $legacy_sql = "INSERT INTO customer_data (" . implode(", ", $legacy_cols) . ")
                   VALUES (" . implode(", ", $legacy_vals) . ")
                   ON DUPLICATE KEY UPDATE " . implode(", ", $legacy_upd);
    try {
        $mysqli->query($legacy_sql);
    } catch (Throwable $e) {
        error_log("Legacy sync error: " . $e->getMessage());
    }

    // Record time-series snapshot (power in W -> kW) & any active EEPROM parameter report
    recordInverterTelemetryHistory(
        $mysqli,
        $serial_number,
        isset($data[0]['power']) && is_numeric($data[0]['power']) ? floatval($data[0]['power']) / 1000.0 : null,
        isset($data[0]['today']) && is_numeric($data[0]['today']) ? floatval($data[0]['today']) : null,
        isset($data[0]['vgrid']) && is_numeric($data[0]['vgrid']) ? floatval($data[0]['vgrid']) : null,
        isset($data[0]['igrid']) && is_numeric($data[0]['igrid']) ? floatval($data[0]['igrid']) : null,
        isset($data[0]['vpanel']) && is_numeric($data[0]['vpanel']) ? floatval($data[0]['vpanel']) : null,
        isset($data[0]['ipanel']) && is_numeric($data[0]['ipanel']) ? floatval($data[0]['ipanel']) : null,
        (isset($data[0]['freq']) && is_numeric($data[0]['freq'])) ? floatval($data[0]['freq']) : (isset($data[0]['f']) && is_numeric($data[0]['f']) ? floatval($data[0]['f']) : null),
        (isset($data[0]['temp']) && is_numeric($data[0]['temp'])) ? floatval($data[0]['temp']) : (isset($data[0]['t']) && is_numeric($data[0]['t']) ? floatval($data[0]['t']) : null)
    );

    $paramReport = extractMicrocontrollerParamReport($data[0], '');
    if (!empty($paramReport['params'])) {
        processMicrocontrollerParamReport($mysqli, $serial_number, $paramReport['params'], $paramReport['cmd_id']);
    }
}

// Microcontroller expected output response
http_response_code(200);
echo "<p>Done</p>";
$c_date = date('d:m:y');
$c_time = date('H:i:s');
echo '<p>SDate=' . $c_date . '</p>';
echo '<p>STime=' . $c_time . '</p>';

// Echo structured param command first, else legacy `toinverter` commands if pending
if (!empty($serial_number)) {
    $paramCmd = popNextQueuedParamCommand($mysqli, $serial_number);
    if ($paramCmd !== '') {
        echo $paramCmd;
    } else {
        $query = "SELECT toinverter FROM inverter_data_now WHERE serial = '$serial_number' LIMIT 1";
        $result = $mysqli->query($query);

        if ($result && $row = $result->fetch_assoc()) {
            $toinverter = trim($row['toinverter'] ?? '');
            if ($toinverter !== '') {
                echo $toinverter;
                $clear_sql = "UPDATE inverter_data_now SET toinverter = '' WHERE serial = '$serial_number'";
                $mysqli->query($clear_sql);
            }
        }
    }
}

$mysqli->close();
?>