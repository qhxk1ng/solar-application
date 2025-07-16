<?php
require_once 'db_connect.php';
header("Content-Type: application/json");

try {
    $query = "SELECT * FROM inverter_data_now ORDER BY last_update DESC";
    $result = $conn->query($query);
    
    $customers = [];
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
    
    echo json_encode([
        "status" => "success",
        "data" => $customers
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>