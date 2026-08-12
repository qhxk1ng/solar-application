<?php
// TEMPORARY DEBUG - Log raw JSON input
$raw_input = file_get_contents("php://input");
file_put_contents('/tmp/debug_json.log', "[" . date('Y-m-d H:i:s') . "] RAW JSON:\n" . $raw_input . "\n" . str_repeat("=", 50) . "\n", FILE_APPEND);


// Connect to database
$mysqli = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($mysqli->connect_error) {
    die("Connection failed");
}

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

// Extract user credentials from the first dataset (inverter_data_now)
$user_phone = null;
$user_password = null;
$user_name = null;
$user_email = null;
$serial_number = null;

if (isset($data[0]['phone'])) {
    $user_phone = $mysqli->real_escape_string($data[0]['phone']);
}
if (isset($data[0]['apppass'])) {
    $user_password = $mysqli->real_escape_string($data[0]['apppass']);
}
if (isset($data[0]['customer'])) {
    $user_name = $mysqli->real_escape_string($data[0]['customer']);
}
if (isset($data[0]['email'])) {
    $user_email = $mysqli->real_escape_string($data[0]['email']);
}
if (isset($data[0]['serial'])) {
    $serial_number = $mysqli->real_escape_string($data[0]['serial']);
}

// Normalize column names in $data[0] to match inverter_data_now MySQL schema
$columnMap = [
    'Serial'   => 'serial',
    'Customer' => 'customer',
    'Model'    => 'model',
    'P'        => 'power',
    'Today'    => 'today',
    'Month'    => 'month',
    'Year'     => 'year',
    'Total'    => 'total',
    'Fault'    => 'fault',
    'Date'     => 'date',
    'Time'     => 'time',
    'Phone'    => 'phone',
    'Apppass'  => 'apppass',
    'Email'    => 'email',
    'Appuser'  => 'dealercode',
    'Va'       => 'vgrid',
    'Ia'       => 'igrid',
    'Vp'       => 'vpanel',
    'Ip'       => 'ipanel',
    'f'        => 'freq',
    'T'        => 'temp',
];

if (is_array($data[0])) {
    $normalized0 = [];
    foreach ($data[0] as $k => $v) {
        $mappedKey = isset($columnMap[$k]) ? $columnMap[$k] : $k;
        $normalized0[$mappedKey] = $v;
    }
    $data[0] = $normalized0;
}

// Auto-populate current date & time if omitted by microcontroller
date_default_timezone_set('Asia/Kolkata');
if (empty($data[0]['date'])) {
    $data[0]['date'] = date('Y-m-d');
}
if (empty($data[0]['time'])) {
    $data[0]['time'] = date('H:i:s');
}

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
        
        // Use the REGISTERED phone and password (don't overwrite with microcontroller's data)
        $user_phone = $registered_phone;
        $user_password = $registered_password;
        
        // Update $data[0] so inverter_data_now table gets the registered phone number
        $data[0]['phone'] = $registered_phone;
        if (!empty($registered_password)) {
            $data[0]['apppass'] = $registered_password;
        }
        
        // Update only non-sensitive fields (name, email)
        $update_parts = [];
        if ($user_email) $update_parts[] = "email = '$user_email'";
        if ($user_name) $update_parts[] = "username = '" . substr($user_name, 0, 15) . "'";
        
        if (!empty($update_parts)) {
            $update_user_sql = "UPDATE users SET " . implode(", ", $update_parts) . " WHERE serial = '$serial_number'";
            if (!$mysqli->query($update_user_sql)) {
                error_log("Failed to update user: " . $mysqli->error);
            } else {
                error_log("[Account Interception] Updated user record for serial $serial_number");
            }
        }
    } else if ($user_phone && $user_password) {
        $cleanPhone10 = substr(preg_replace('/\D/', '', $user_phone), -10);
        $check_del = $mysqli->query("SELECT id FROM deletion_requests WHERE phone LIKE '%$cleanPhone10%' LIMIT 1");
        if ($check_del && $check_del->num_rows > 0) {
            error_log("[Account Creation Suppressed] Phone $user_phone requested account deletion. Skipping auto-creation.");
        } else {
            // Device NOT registered yet - create new account with microcontroller's data
            error_log("[New Account] Creating new account for serial $serial_number with phone $user_phone");
            
            // Use phone as username if name not available (truncate to 15 chars max)
            $username = $user_name ? substr($user_name, 0, 15) : substr($user_phone, 0, 15);
            
            // Create user in users table - matching your exact table structure
            $create_user_sql = "INSERT INTO users (username, password, serial, email, phone, role, is_verified) 
                               VALUES ('$username', '$user_password', '$serial_number', '$user_email', '$user_phone', 'customer', 1)";
        
        if ($mysqli->query($create_user_sql)) {
            error_log("[New Account] Created account for serial $serial_number with phone $user_phone");
            
            // NEW: Sync to Support app backend
            require 'microcontroller_sync.php';
            processAccountSyncOnDataUpload(
                $user_phone,
                $user_password,
                $user_name,
                $user_email,
                $serial_number
            );
        } else {
            // Log error but don't stop the inverter data process
            error_log("Failed to create user: " . $mysqli->error);
        }
    }
}

if (!empty($user_phone)) {
    $data[0]['phone'] = $user_phone;
}

// Table and key definitions
$tables = [
    ["table" => "inverter_data_now",               "key" => "serial"],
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

    if (!isset($row[$info["key"]])) {
        http_response_code(400);
        die(json_encode(["status" => "error", "message" => "Missing primary key '{$info["key"]}' in set $i"]));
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
        if ($key !== $info["key"]) {
            // Do not overwrite existing DB values with empty microcontroller string
            if (in_array($key, $profileFieldsToPreserve) && trim($safe_val) === '') {
                continue;
            }
            $updates[] = "`$safe_key`='$safe_val'";
        }
    }

    $sql = "INSERT INTO `{$info["table"]}` (" . implode(", ", $columns) . ") 
            VALUES (" . implode(", ", $values) . ") 
            ON DUPLICATE KEY UPDATE " . implode(", ", $updates);

    if (!$mysqli->query($sql)) {
        http_response_code(500);
        die(json_encode(["status" => "error", "message" => "SQL Error on {$info["table"]}: " . $mysqli->error]));
    }
}

// ── BACKFILL: Restore NULL profile fields in inverter_data_now from users table ──
// When inverter sends empty phone/customer/etc, they come in as NULL/empty.
// We look up the users table by serial and patch those fields back.
if (!empty($serial_number)) {
    $backfill_sql = "SELECT phone, password, username, email FROM users WHERE serial = '$serial_number' LIMIT 1";
    $backfill_result = $mysqli->query($backfill_sql);

    if ($backfill_result && $backfill_result->num_rows > 0) {
        $u = $backfill_result->fetch_assoc();
        $reg_phone    = $mysqli->real_escape_string($u['phone']    ?? '');
        $reg_password = $mysqli->real_escape_string($u['password'] ?? '');
        $reg_name     = $mysqli->real_escape_string($u['username'] ?? '');
        $reg_email    = $mysqli->real_escape_string($u['email']    ?? '');

        // Build list of fields to patch only where they are currently NULL or empty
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

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Output basic response
echo "<p>Done</p>";
date_default_timezone_set('Asia/Kolkata');
$c_date = date('d:m:y');
$c_time = date('H:i:s');
echo '<p>SDate=' . $c_date . '</p>';
echo '<p>STime=' . $c_time . '</p>';

// Check and echo `toinverter` from inverter_data_now if available
$serial = $mysqli->real_escape_string($data[0]['serial']);
$query = "SELECT toinverter FROM inverter_data_now WHERE serial = '$serial' LIMIT 1";
$result = $mysqli->query($query);

if ($result && $row = $result->fetch_assoc()) {
    $toinverter = trim($row['toinverter']);
    if (!is_null($toinverter) && $toinverter !== "") {
        echo "$toinverter";

        // Clear the field after echoing
        $clear_sql = "UPDATE inverter_data_now SET toinverter = '' WHERE serial = '$serial'";
        $mysqli->query($clear_sql);  // Optional: check result and log error if needed
    }
}

$mysqli->close();
?>