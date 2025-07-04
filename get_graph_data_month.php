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
    // Check if 'id' parameter is present
    if (!isset($_GET['id'])) {
        throw new Exception("Missing id parameter");
    }

    $id = $_GET['id'];

    // Connect to database
    $conn = new mysqli($host, $user, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Verify table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'inverter_data_graph_month'");
    if ($tableCheck->num_rows == 0) {
        throw new Exception("Table inverter_data_graph_month does not exist");
    }

    // Prepare and execute the query
    $stmt = $conn->prepare("SELECT * FROM inverter_data_graph_month WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    if (!$stmt->bind_param("s", $id)) {
        throw new Exception("Bind failed: " . $stmt->error);
    }

    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    if (!$result) {
        throw new Exception("Get result failed: " . $stmt->error);
    }

    if ($row = $result->fetch_assoc()) {
        unset($row['id']); // Remove 'id' from output
        echo json_encode([
            "status" => "success",
            "data" => array_values($row) // Send only the 288 values
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "No data found for id: $id"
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