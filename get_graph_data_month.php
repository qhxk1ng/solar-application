<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

try {
    if (!isset($_GET['id'])) {
        throw new Exception("Missing id parameter");
    }

    $serial_yymm = $_GET['id'];
    $conn = new mysqli($host, $user, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Use the correct column name 'serial_yymm'
    $stmt = $conn->prepare("SELECT * FROM inverter_data_graph_month WHERE serial_yymm = ?");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    if (!$stmt->bind_param("s", $serial_yymm)) {
        throw new Exception("Bind failed: " . $stmt->error);
    }

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Remove the identifier column from output
        unset($row['serial_yymm']); 
        
        // Prepare the output data
        $output = [];
        foreach ($row as $key => $value) {
            if (strpos($key, 'day_') === 0) {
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
            "message" => "No data found for serial: $serial_yymm"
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