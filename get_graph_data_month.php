<?php
header('Content-Type: application/json');

// Supabase configuration
$supabaseUrl = "https://vouatuihilcfcpqcxyqo.supabase.co";
$supabaseKey = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZvdWF0dWloaWxjZmNwcWN4eXFvIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NDU2Njg0NzcsImV4cCI6MjA2MTI0NDQ3N30.D0G5n3tqHcvjwiEvJ3hAXu3LYXmz-poU96SHcwr1Gl4";

// Check if 'id' parameter is present
if (!isset($_GET['id'])) {
    echo json_encode(["error" => "Missing id"]);
    exit();
}

$id = $_GET['id'];

// Build Supabase REST API endpoint with filter
$table = "inverter_month_data";
$endpoint = "$supabaseUrl/rest/v1/$table?id=eq.$id";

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
        'error' => 'cURL error: ' . curl_error($ch)
    ]);
    exit;
}

$httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpStatus !== 200) {
    echo json_encode([
        'error' => "Supabase returned status $httpStatus",
        'response' => $response
    ]);
    exit;
}

// Decode JSON response
$data = json_decode($response, true);

if ($data && count($data) > 0) {
    // Remove 'id' from output
    unset($data[0]['id']);
    // Output only the 288 values as a numeric array
    echo json_encode(array_values($data[0]));
} else {
    echo json_encode(["error" => "No data found"]);
}
?>
