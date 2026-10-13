<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    require_once __DIR__ . '/db_config.php';
    $conn = getDbConnection();
    
    $resNow = $conn->query("DESCRIBE inverter_data_now");
    $colsNow = $resNow ? $resNow->fetch_all(MYSQLI_ASSOC) : [];

    $resCust = $conn->query("DESCRIBE customer_data");
    $colsCust = $resCust ? $resCust->fetch_all(MYSQLI_ASSOC) : [];

    $invertersNow = $conn->query("SELECT * FROM inverter_data_now ORDER BY last_update DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);
    $invertersCust = $conn->query("SELECT * FROM customer_data ORDER BY Date DESC, Time DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'cols_now' => array_column($colsNow, 'Field'),
        'cols_cust' => array_column($colsCust, 'Field'),
        'inverters_now' => $invertersNow,
        'inverters_cust' => $invertersCust
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
