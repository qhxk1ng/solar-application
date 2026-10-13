<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
$conn = getDbConnection();

$rows = $conn->query("SELECT serial, data FROM inverter_data LIMIT 5")->fetch_all(MYSQLI_ASSOC);
echo json_encode($rows, JSON_PRETTY_PRINT);
