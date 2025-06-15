<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

// Enable detailed error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database credentials
$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

// Create connection
$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

// Debug: Log all received parameters
error_log("Received GET parameters: " . print_r($_GET, true));

// Get and validate dealer code
$appuser = isset($_GET['appuser']) ? trim($conn->real_escape_string($_GET['appuser'])) : null;

if (empty($appuser)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Dealer code is empty',
        'debug' => [
            'received_get' => $_GET,
            'server_params' => $_SERVER
        ]
    ]);
    exit;
}

// Query dealer first
$dealerQuery = "SELECT * FROM dealer_data WHERE dealer_code = '$appuser'";
error_log("Executing dealer query: " . $dealerQuery);
$dealerResult = $conn->query($dealerQuery);

if (!$dealerResult) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database query failed',
        'error' => $conn->error
    ]);
    exit;
}

if ($dealerResult->num_rows === 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Dealer not found',
        'debug' => [
            'searched_code' => $appuser,
            'available_dealers' => []
        ]
    ]);
    exit;
}

// Get dealer's customers
$sql = "SELECT u.*, cd.* 
        FROM users u
        LEFT JOIN customer_data cd ON cd.Phone LIKE CONCAT('%', u.phone, '%') OR cd.Phone LIKE CONCAT('%', u.username, '%')
        WHERE u.dealer_id = '$appuser'";

error_log("Executing customer query: " . $sql);
$result = $conn->query($sql);

if (!$result) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Customer query failed',
        'error' => $conn->error
    ]);
    exit;
}

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data,
    'dealer' => $dealerResult->fetch_assoc()
]);

$conn->close();
?>