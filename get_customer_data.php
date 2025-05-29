<?php
// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Supabase Configuration
$supabaseUrl = "https://vouatuihilcfcpqcxyqo.supabase.co";
$supabaseKey = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZvdWF0dWloaWxjZmNwcWN4eXFvIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NDU2Njg0NzcsImV4cCI6MjA2MTI0NDQ3N30.D0G5n3tqHcvjwiEvJ3hAXu3LYXmz-poU96SHcwr1Gl4";

// Table name in Supabase
$table = 'customer_data';

// Filters from query params
$serial  = isset($_GET['serial'])  ? $_GET['serial']  : null;
$appuser = isset($_GET['appuser']) ? $_GET['appuser'] : null;
$phone   = isset($_GET['phone'])   ? $_GET['phone']   : null;

// Build the filter query
$queryParams = [];

if ($serial !== null) {
    $queryParams[] = "Serial=eq.$serial";
} elseif ($appuser !== null) {
    $queryParams[] = "Appuser=eq.$appuser";
} elseif ($phone !== null) {
    $queryParams[] = "Phone=eq.$phone";
}

// Construct final URL
$endpoint = "$supabaseUrl/rest/v1/$table";
if (!empty($queryParams)) {
    $endpoint .= '?' . implode('&', $queryParams);
}

// Initialize cURL
$ch = curl_init($endpoint);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: $supabaseKey",
    "Authorization: Bearer $supabaseKey",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'cURL error: ' . curl_error($ch)
    ]);
    exit;
}

$httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpStatus !== 200) {
    echo json_encode([
        'status' => 'error',
        'message' => "Supabase returned status $httpStatus",
        'response' => $response
    ]);
    exit;
}

// Decode JSON response
$data = json_decode($response, true);

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

?>
