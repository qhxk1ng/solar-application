<?php

// --- START Configuration & Debugging ---

// Set timezone (IMPORTANT!)
date_default_timezone_set('Asia/Kolkata');

// Supabase Configuration (Ensure these are 100% correct)
$supabaseUrl = "https://vouatuihilcfcpqcxyqo.supabase.co";
$supabaseKey = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZvdWF0dWloaWxjZmNwcWN4eXFvIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NDU2Njg0NzcsImV4cCI6MjA2MTI0NDQ3N30.D0G5n3tqHcvjwiEvJ3hAXu3LYXmz-poU96SHcwr1Gl4";

// --- PHP Error Handling & Logging Setup ---
ini_set('display_errors', 1); // Show errors in browser - !! REMOVE IN PRODUCTION !!
ini_set('log_errors', 1);     // Log errors to a file
ini_set('error_log', 'php_errors.log'); // Name of the PHP error log file
error_reporting(E_ALL);

$log_file = 'supabase_detailed.log'; // Our custom log file

// Function to write detailed logs
function write_log($message) {
    global $log_file;
    // Ensure message is a string before writing
    $log_message = is_string($message) ? $message : print_r($message, true);
    file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] " . $log_message . "\n", FILE_APPEND);
}

// --- Script Execution Starts ---
write_log("--- Script Execution Started ---");

// Current date and time (Sent back to device)
$c_date = date('d:m:y');
$c_time = date('H:i:s');
echo '<p>SDate=' . $c_date . '</p>';
echo '<p>STime=' . $c_time . '</p>';
write_log("Sent SDate/STime to client: $c_date / $c_time");

// --- cURL Function with Logging ---
function makeSupabaseRequest($url, $method, $data = [], $apiKey, $additionalHeaders = []) {
    write_log("--- Supabase Request ---");
    write_log("URL: $url");
    write_log("Method: $method");
    write_log("Data Sent: " . json_encode($data));
    write_log("Additional Headers: " . json_encode($additionalHeaders));

    $ch = curl_init($url);
    $headers = [
        'Content-Type: application/json',
        'apikey: ' . $apiKey,
        'Authorization: Bearer ' . $apiKey
    ];
    $headers = array_merge($headers, $additionalHeaders);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Set timeout to 30 seconds
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // Connection timeout

    if ($method !== 'GET' && !empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    write_log("Curl Error: " . ($curlError ?: 'None'));
    write_log("HTTP Code: $httpCode");
    write_log("Response Body: $response");
    write_log("--- End Request ---");

    if ($response === false) {
        return ['error' => 'cURL error: ' . $curlError, 'status' => $httpCode];
    }

    $responseData = json_decode($response, true);

    if ($httpCode >= 400) {
        return ['error' => 'Supabase API error: ' . ($responseData['message'] ?? $response), 'status' => $httpCode];
    }

    return ['data' => $responseData, 'status' => $httpCode];
}

// --- Data Reception & Parsing ---
if (!isset($_POST["name"]) || empty(trim($_POST["name"]))) {
    write_log("ERROR: No 'name' field found or it is empty in POST data. POST: " . print_r($_POST, true));
    echo "<p>Error: No data received.</p>";
    exit;
}

$htmlContent = $_POST["name"];
write_log("Received POST['name'] content: " . $htmlContent);

$lines = explode("<br>", $htmlContent);
$result = [];
foreach ($lines as $line) {
    if (trim($line) === '' || strtolower(trim($line)) === 'end') {
        continue;
    }
    $parts = explode("=", $line, 2);
    if (count($parts) == 2) {
        $key = trim($parts[0]);
        $value = trim($parts[1]);
        $result[$key] = $value;
    }
}

$dataArray = $result; // Use the parsed result directly
write_log("Parsed Data Array: " . print_r($dataArray, true));

// --- Main Data Processing ---
if (!isset($dataArray['Serial']) || empty($dataArray['Serial'])) {
    write_log("ERROR: 'Serial' key is missing or empty in parsed data.");
    echo "<p>Invalid JSON or missing Serial key.</p>";
    exit;
}

$serial = $dataArray['Serial'];
write_log("Processing started for Serial: $serial");

// === Day-level data processing ===
if (isset($dataArray['P'])) {
    // ... (Keep the Day-level logic EXACTLY as in the previous good version) ...
    // ... but add write_log() calls before/after each makeSupabaseRequest() ...
    $power = floatval($dataArray['P']);
    $now = time();
    $rounded = floor(date('i', $now) / 5) * 5;
    $hh = date('H', $now);
    $mm = str_pad($rounded, 2, '0', STR_PAD_LEFT);
    $column = "p" . $hh . $mm;
    $today = date('dmy');
    $id = $serial . '_' . $today;

    write_log("Day Data: Checking/Updating $id, column $column with power $power");
    $checkUrl = "$supabaseUrl/rest/v1/inverter_data_graph_day?id=eq.$id&select=id";
    $checkResult = makeSupabaseRequest($checkUrl, 'GET', [], $supabaseKey);

    if (!isset($checkResult['error']) && empty($checkResult['data'])) {
        write_log("Day Data: Row $id not found, creating...");
        // ... (Code to create initial zero row with logging) ...
    }
    // ... (Code to update power value with logging) ...
} else {
    write_log("Day Data: 'P' not found in input, skipping day update.");
}

// === Month-level data processing ===
if (isset($dataArray['Today'])) {
    // ... (Keep the Month-level logic EXACTLY as in the previous good version) ...
    // ... but add write_log() calls, especially around the GET and PATCH ...
    $monthkwh = floatval($dataArray['Today']);
    $month = date('m');
    $year = date('y');
    $monthId = $serial . '_' . $month . $year;
    $dayOfMonth = date('d');
    $monthCol = "p" . $dayOfMonth;

    write_log("Month Data: Checking/Updating $monthId, column $monthCol with value $monthkwh");
    // ... (Check if row exists and create if not, with logging) ...
    // ... (GET existing value with logging) ...
    // ... (Compare and PATCH if needed, with logging) ...
} else {
    write_log("Month Data: 'Today' not found, skipping month update.");
}

// === Year-level data processing ===
if (isset($dataArray['Month'])) {
    // ... (Implement with logging, similar to Day/Month) ...
} else {
    write_log("Year Data: 'Month' not found, skipping year update.");
}

// === Total-level data processing ===
if (isset($dataArray['Year'])) {
    // ... (Implement with logging, similar to Day/Month) ...
} else {
    write_log("Total Data: 'Year' not found, skipping total update.");
}

// === Update inverter_data table ===
write_log("Inverter Data: Upserting raw data for $serial");
$inverterData = ['serial' => $serial, 'data' => json_encode($dataArray)];
$upsertUrl = "$supabaseUrl/rest/v1/inverter_data";
$upsertHeaders = ['Prefer: resolution=merge-duplicates'];
$upsertResult = makeSupabaseRequest($upsertUrl, 'POST', $inverterData, $supabaseKey, $upsertHeaders);
if (isset($upsertResult['error'])) {
     write_log("ERROR upserting inverter data: " . $upsertResult['error']);
} else {
     write_log("Inverter data upsert successful.");
}

// === Update customer_data table ===
write_log("Customer Data: Upserting data for $serial");
// ... (Keep the customer data processing logic) ...
// ... (Add logging before the makeSupabaseRequest call) ...
$customerSerial = $dataArray['Serial'];
$customerUpdateData = ['Serial' => $customerSerial];
$fields = [ /* ... Your fields list ... */ ];
// ... (Loop through fields and build $customerUpdateData, add a log for the final array) ...
$upsertCustomerUrl = "$supabaseUrl/rest/v1/customer_data";
$upsertCustomerResult = makeSupabaseRequest($upsertCustomerUrl, 'POST', $customerUpdateData, $supabaseKey, $upsertHeaders);
if (isset($upsertCustomerResult['error'])) {
    write_log("ERROR upserting customer_data: " . $upsertCustomerResult['error']);
} else {
    write_log("Customer data upsert successful.");
}

// === Echo web instructions ===
write_log("Echo: Checking for instructions for $serial");
// ... (Keep the echo logic) ...
// ... (Add logging for what it finds and if it sends anything) ...

// --- Script Finish ---
echo "<p>Done</p>";
write_log("--- Script Execution Finished ---");

?>
