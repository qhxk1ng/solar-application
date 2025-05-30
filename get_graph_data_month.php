<?php
header('Content-Type: application/json');

// Supabase Configuration
$supabaseUrl = "https://vouatuihilcfcpqcxyqo.supabase.co";
$supabaseKey = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...";
$log_file = 'supabase_detailed.log';

// Logging
function write_log($message) {
    global $log_file;
    $log_message = is_string($message) ? $message : print_r($message, true);
    file_put_contents($log_file, "[" . date('Y-m-d H:i:s') . "] " . $log_message . "\n", FILE_APPEND);
}

// Supabase Request
function makeSupabaseRequest($url, $method, $data = [], $apiKey, $additionalHeaders = []) {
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
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    if ($method !== 'GET' && !empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['error' => 'cURL error: ' . $curlError, 'status' => $httpCode];
    }

    $responseData = json_decode($response, true);
    if ($httpCode >= 400) {
        return ['error' => 'Supabase API error: ' . ($responseData['message'] ?? $response), 'status' => $httpCode];
    }

    return ['data' => $responseData, 'status' => $httpCode];
}

// --- Main Logic ---
if (!isset($_GET['id'])) {
    echo json_encode(["error" => "Missing id"]);
    exit();
}

$id = $_GET['id'];
write_log("Fetching graph month data for id: $id");

// Supabase GET request to 'inverter_month_data' table
$url = "$supabaseUrl/rest/v1/inverter_month_data?id=eq.$id";
$result = makeSupabaseRequest($url, 'GET', [], $supabaseKey);

if (isset($result['error'])) {
    echo json_encode(["error" => $result['error']]);
    write_log("Error fetching graph month data: " . $result['error']);
} elseif (!empty($result['data'])) {
    $row = $result['data'][0];
    unset($row['id']);
    echo json_encode(array_values($row)); // Output array of values
    write_log("Graph month data fetched for id $id.");
} else {
    echo json_encode(["error" => "No data found"]);
    write_log("No graph month data found for id: $id");
}
?>
