<?php
header('Content-Type: application/json');
date_default_timezone_set('Asia/Kolkata');

// Supabase Configuration
$supabaseUrl = "https://vouatuihilcfcpqcxyqo.supabase.co";
$supabaseKey = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZvdWF0dWloaWxjZmNwcWN4eXFvIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NDU2Njg0NzcsImV4cCI6MjA2MTI0NDQ3N30.D0G5n3tqHcvjwiEvJ3hAXu3LYXmz-poU96SHcwr1Gl4";

// Log file for this script
$log_file = 'get_data_supabase.log';

function write_log($message) {
    global $log_file;
    $log_message = is_string($message) ? $message : print_r($message, true);
    file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] " . $log_message . "\n", FILE_APPEND);
}

// cURL function for Supabase request (GET only here)
function makeSupabaseRequest($url, $apiKey) {
    write_log("Making GET request to: $url");

    $ch = curl_init($url);
    $headers = [
        'Content-Type: application/json',
        'apikey: ' . $apiKey,
        'Authorization: Bearer ' . $apiKey,
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    write_log("Curl Error: " . ($curlError ?: 'None'));
    write_log("HTTP Code: $httpCode");
    write_log("Response: $response");

    if ($response === false) {
        return ['error' => 'cURL error: ' . $curlError, 'status' => $httpCode];
    }

    $responseData = json_decode($response, true);
    if ($httpCode >= 400) {
        return ['error' => 'Supabase API error: ' . ($responseData['message'] ?? $response), 'status' => $httpCode];
    }

    return ['data' => $responseData, 'status' => $httpCode];
}

// Check for 'id' parameter
if (!isset($_GET['id']) || empty(trim($_GET['id']))) {
    echo json_encode(["error" => "Missing id"]);
    exit();
}

$id = $_GET['id'];
write_log("Received request for id: $id");

// Compose Supabase REST endpoint URL to query inverter_year_data by id
// Supabase expects eq filter for exact match, returns array
$url = "$supabaseUrl/rest/v1/inverter_year_data?id=eq.$id&select=*";

// Call Supabase
$result = makeSupabaseRequest($url, $supabaseKey);

if (isset($result['error'])) {
    write_log("Error fetching data: " . $result['error']);
    echo json_encode(["error" => $result['error']]);
    exit();
}

$data = $result['data'];

if (empty($data)) {
    write_log("No data found for id $id");
    echo json_encode(["error" => "No data found"]);
    exit();
}

// Supabase returns an array of rows (should be 1 because id is unique)
$row = $data[0];

// Remove 'id' field from output
unset($row['id']);

// Output only the values (assuming 288 columns) as an indexed array
echo json_encode(array_values($row));

write_log("Data sent for id $id successfully.");
?>
