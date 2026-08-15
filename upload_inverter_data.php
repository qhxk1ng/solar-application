<?php
// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Safe logging (prevents crash on Windows systems missing /tmp)
$raw_input = file_get_contents("php://input");
if (is_dir('/tmp') && is_writable('/tmp')) {
    @file_put_contents('/tmp/debug_json.log', "[" . date('Y-m-d H:i:s') . "] RAW JSON:\n" . $raw_input . "\n" . str_repeat("=", 50) . "\n", FILE_APPEND);
}

// Connect to database
$mysqli = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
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

// Create or update user if serial number is provided
if ($serial_number) {
    // STEP 1: Check if device (serial) is already registered
    $check_serial_sql = "SELECT id, phone, password FROM users WHERE serial = '$serial_number' LIMIT 1";
    $serial_result = $mysqli->query($check_serial_sql);
    
    if ($serial_result && $serial_result->num_rows > 0) {
        // Device already registered - INTERCEPT microcontroller data
        $existing_user = $serial_result->fetch_assoc();
        $registered_phone = $existing_user['phone'];
        $registered_password = $existing_user['password'];
        
        error_log("[Account Interception] Serial $serial_number already registered to phone $registered_phone. Using registered phone instead of microcontroller phone $user_phone");
        
        // Use the REGISTERED phone and password
        $user_phone = $registered_phone;
        $user_password = $registered_password;
        
        // Update $data[0] so inverter_data_now table gets the registered phone number
        $data[0]['phone'] = $registered_phone;
        if (!empty($registered_password)) {
            $data[0]['apppass'] = $registered_password;
        }
        
        // Update non-sensitive fields
        $update_parts = [];
        if ($user_email) $update_parts[] = "email = '$user_email'";
        if ($user_name)  $update_parts[] = "username = '" . substr($user_name, 0, 15) . "'";
        
        if (!empty($update_parts)) {
            $update_user_sql = "UPDATE users SET " . implode(", ", $update_parts) . " WHERE serial = '$serial_number'";
            $mysqli->query($update_user_sql);
        }
    } else if ($user_phone && $user_password) {
        $cleanPhone10 = substr(preg_replace('/\D/', '', $user_phone), -10);
        $check_del = $mysqli->query("SELECT id FROM deletion_requests WHERE phone LIKE '%$cleanPhone10%' LIMIT 1");
        if ($check_del && $check_del->num_rows > 0) {
            error_log("[Account Creation Suppressed] Phone $user_phone requested account deletion. Skipping auto-creation.");
        } else {
            // Device NOT registered yet - create new account with microcontroller's data
            $username = $user_name ? substr($user_name, 0, 15) : substr($user_phone, 0, 15);
            
            $create_user_sql = "INSERT INTO users (username, password, serial, email, phone, role, is_verified) 
                               VALUES ('$username', '$user_password', '$serial_number', '$user_email', '$user_phone', 'customer', 1)";
        
            if ($mysqli->query($create_user_sql)) {
                error_log("[New Account] Created account for serial $serial_number with phone $user_phone");
                
                // Sync to Support app backend if helper exists
                if (file_exists(__DIR__ . '/microcontroller_sync.php')) {
                    require_once __DIR__ . '/microcontroller_sync.php';
                    if (function_exists('processAccountSyncOnDataUpload')) {
                        processAccountSyncOnDataUpload(
                            $user_phone,
                            $user_password,
                            $user_name,
                            $user_email,
                            $serial_number
                        );
                    }
                }
            } else {
                error_log("Failed to create user: " . $mysqli->error);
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

    $columns = [];
    $values = [];
    $updates = [];

    $profileFieldsToPreserve = ['phone', 'customer', 'email', 'addrl1', 'addrl2', 'city', 'district', 'state', 'pincode', 'dealercode', 'apppass'];

    foreach ($row as $key => $value) {
        $safe_key = $mysqli->real_escape_string($key);
        $safe_val = $mysqli->real_escape_string((string)$value);
        $columns[] = "`$safe_key`";
        $values[] = "'$safe_val'";
        if ($key !== $keyName) {
            if (in_array($key, $profileFieldsToPreserve) && trim($safe_val) === '') {
                continue;
            }
            $updates[] = "`$safe_key`='$safe_val'";
        }
    }

    if ($info["table"] === "inverter_data_now") {
        $updates[] = "`last_update`=NOW()";
    }

    $sql = "INSERT INTO `{$info["table"]}` (" . implode(", ", $columns) . ") 
            VALUES (" . implode(", ", $values) . ") 
            ON DUPLICATE KEY UPDATE " . implode(", ", $updates);

    if (!$mysqli->query($sql)) {
        error_log("SQL Error on {$info["table"]}: " . $mysqli->error);
    }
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
        if ($reg_password) $patch_parts[] = "apppass = IF(apppass IS NULL OR apppass = '', '$reg_password', apppass)";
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
    $cust_date  = $data[0]['date'];
    $cust_time  = $data[0]['time'];

    $legacy_sql = "INSERT INTO customer_data (Serial, P, Today, Va, Ia, Vp, Ip, Fault, Date, Time)
                   VALUES ('$serial_number', '$cust_p', '$cust_today', '$cust_vgrid', '$cust_igrid', '$cust_vpan', '$cust_ipan', '$cust_fault', '$cust_date', '$cust_time')
                   ON DUPLICATE KEY UPDATE 
                   P='$cust_p', Today='$cust_today', Va='$cust_vgrid', Ia='$cust_igrid', Vp='$cust_vpan', Ip='$cust_ipan', Fault='$cust_fault', Date='$cust_date', Time='$cust_time'";
    $mysqli->query($legacy_sql);
}

// Microcontroller expected output response
http_response_code(200);
echo "<p>Done</p>";
$c_date = date('d:m:y');
$c_time = date('H:i:s');
echo '<p>SDate=' . $c_date . '</p>';
echo '<p>STime=' . $c_time . '</p>';

// Echo `toinverter` commands if pending
if (!empty($serial_number)) {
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

$mysqli->close();
?>