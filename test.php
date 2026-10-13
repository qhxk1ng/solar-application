<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    require_once __DIR__ . '/db.php';
    $conn = getDbConnection();
    
    $resNow = $conn->query("DESCRIBE inverter_data_now");
    $colsNow = $resNow ? $resNow->fetch_all(MYSQLI_ASSOC) : [];

    $resCust = $conn->query("DESCRIBE customer_data");
    $colsCust = $resCust ? $resCust->fetch_all(MYSQLI_ASSOC) : [];

    $invertersNow = $conn->query("SELECT * FROM inverter_data_now LIMIT 5")->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'cols_now' => array_column($colsNow, 'Field'),
        'cols_cust' => array_column($colsCust, 'Field'),
        'inverters_now' => $invertersNow
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
