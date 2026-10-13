<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
$conn = getDbConnection();
$tables = $conn->query('SHOW TABLES')->fetch_all();
echo json_encode(['tables' => array_column($tables, 0)], JSON_PRETTY_PRINT);
