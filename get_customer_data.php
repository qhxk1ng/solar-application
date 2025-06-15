<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Enable error reporting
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

// Get dealer code from request
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;

if ($appuser !== null) {
    // First get dealer's phone number from dealer_data
    $dealerQuery = "SELECT phone FROM dealer_data WHERE dealer_code = '$appuser'";
    $dealerResult = $conn->query($dealerQuery);
    
    if ($dealerResult && $dealerResult->num_rows > 0) {
        $dealer = $dealerResult->fetch_assoc();
        $dealerPhone = $dealer['phone'];
        
        // Now get customers linked to this dealer in two ways:
        // 1. Customers with matching phone prefix
        // 2. Customers with explicit dealer_id
        $sql = "SELECT c.* FROM customer_data c
                JOIN users u ON c.Phone = u.phone OR c.Phone LIKE CONCAT('%', u.username, '%')
                WHERE u.dealer_id = '$appuser' 
                OR c.Phone LIKE CONCAT('%', '$dealerPhone', '%')
                OR c.Appuser = '$appuser'";
                
        $result = $conn->query($sql);
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            
            echo json_encode([
                'status' => 'success',
                'records' => count($data),
                'data' => $data
            ], JSON_PRETTY_PRINT);
        } else {
            echo json_encode([
                'status' => 'success',
                'records' => 0,
                'data' => [],
                'message' => 'No customers found for this dealer'
            ]);
        }
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Dealer not found'
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Dealer code (appuser) parameter is required'
    ]);
}

$conn->close();
?>