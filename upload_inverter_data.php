<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log file
//$json_log_file = "json_log.txt";

// Connect to database
$mysqli = new mysqli("database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");
if ($mysqli->connect_error) {
    die("Connection failed");
}

// Read and decode JSON
$json = file_get_contents("php://input");
//file_put_contents($json_log_file, $json . PHP_EOL, FILE_APPEND);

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

// Auto-generate proper keys for date-based tables
if ($info["key"] === "serial_yymmdd" && isset($row["serial"])) {
    $row[$info["key"]] = $row["serial"] . '_' . date('ymd');
} elseif ($info["key"] === "serial_yymm" && isset($row["serial"])) {
    $row[$info["key"]] = $row["serial"] . '_' . date('ym');
} elseif ($info["key"] === "serial_yy" && isset($row["serial"])) {
    $row[$info["key"]] = $row["serial"] . '_' . date('y');
}

    }

    if (!isset($row[$info["key"]])) {
        http_response_code(400);
        die(json_encode(["status" => "error", "message" => "Missing primary key '{$info["key"]}' in set $i"]));
    }

    $columns = [];
    $values = [];
    $updates = [];

    foreach ($row as $key => $value) {
        $safe_key = $mysqli->real_escape_string($key);
        $safe_val = $mysqli->real_escape_string((string)$value);
        $columns[] = "`$safe_key`";
        $values[] = "'$safe_val'";
        if ($key !== $info["key"]) {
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
