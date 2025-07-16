<?php
require_once 'db_connect.php';
header("Content-Type: application/json");

try {
    $query = "SELECT id, phone, user_type, created_at FROM users";
    $result = $conn->query($query);
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    echo json_encode([
        "status" => "success",
        "data" => $users
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>