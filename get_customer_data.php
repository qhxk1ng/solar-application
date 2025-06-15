<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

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
$appuser = isset($_GET['appuser']) ? trim($conn->real_escape_string($_GET['appuser'])) : null;

if ($appuser !== null) {
    // First get dealer information
    $dealerQuery = "SELECT * FROM dealer_data WHERE dealer_code = '$appuser'";
    $dealerResult = $conn->query($dealerQuery);
    
    if ($dealerResult && $dealerResult->num_rows > 0) {
        $dealer = $dealerResult->fetch_assoc();
        $dealerPhone = $dealer['phone'];
        
        // Get all customers for this dealer using multiple matching methods
        $sql = "SELECT cd.* 
                FROM customer_data cd
                JOIN users u ON (
                    cd.Phone = u.phone 
                    OR cd.Phone LIKE CONCAT('%', u.phone, '%')
                    OR cd.Phone LIKE CONCAT('%', u.username, '%')
                )
                WHERE u.dealer_id = '$appuser'
                OR cd.Appuser = '$appuser'
                OR cd.Phone LIKE CONCAT('%', '$dealerPhone', '%')";
        
        $result = $conn->query($sql);
        $data = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            
            echo json_encode([
                'status' => 'success',
                'records' => count($data),
                'data' => $data,
                'dealer_info' => [
                    'name' => $dealer['name'],
                    'code' => $dealer['dealer_code']
                ]
            ]);
        } else {
            echo json_encode([
                'status' => 'success',
                'records' => 0,
                'data' => [],
                'message' => 'No customer data found for dealer '.$appuser,
                'debug_info' => [
                    'dealer_phone' => $dealerPhone,
                    'query_used' => $sql
                ]
            ]);
        }
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Dealer not found',
            'received_code' => $appuser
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