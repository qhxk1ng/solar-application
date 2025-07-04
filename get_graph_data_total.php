<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database credentials
$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

try {
    // Check if 'id' parameter is present (should be called 'serial' to match your table)
    if (!isset($_GET['id'])) {
        throw new Exception("Missing serial parameter");
    }

    $serial = $_GET['id'];
    
    // Connect to database
    $conn = new mysqli($host, $user, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Prepare and execute the query - using 'serial' instead of 'id'
    $stmt = $conn->prepare("SELECT * FROM inverter_data_graph_total WHERE serial = ?");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    if (!$stmt->bind_param("s", $serial)) {
        throw new Exception("Bind failed: " . $stmt->error);
    }

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Remove the serial from output
        unset($row['serial']); 
        
        // Prepare the output data - only include year_XX columns
        $output = [];
        foreach ($row as $key => $value) {
            if (strpos($key, 'year_') === 0) {
                $output[] = (float)$value;
            }
        }
        
        echo json_encode([
            "status" => "success",
            "data" => $output
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "No data found for serial: $serial"
        ]);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>