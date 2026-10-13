<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';

try {
    $conn = getDbConnection();
    
    // 1. Show tables
    $tables = [];
    $res = $conn->query('SHOW TABLES');
    if ($res) {
        while ($row = $res->fetch_row()) {
            $tables[] = $row[0];
        }
    }
    
    // 2. Sample from inverter_data_now
    $sampleNow = [];
    $res = $conn->query('SELECT serial, model, power, vgrid, freq, echo, toinverter FROM inverter_data_now ORDER BY serial DESC LIMIT 5');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $sampleNow[] = $row;
        }
    }
    
    // 3. Columns of customer_data
    $colsCust = [];
    $res = $conn->query('DESCRIBE customer_data');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $colsCust[] = $row['Field'];
        }
    }
    
    // 4. Sample from customer_data
    $sampleCust = [];
    $res = $conn->query('SELECT Serial, Phone, Customer, mainshighcut, mainslowcut, fhighcut, flowcut, restartdelay, echo FROM customer_data ORDER BY Serial DESC LIMIT 5');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $sampleCust[] = $row;
        }
    }
    
    echo json_encode([
        'tables' => $tables,
        'cols_cust' => $colsCust,
        'sample_now' => $sampleNow,
        'sample_cust' => $sampleCust
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['error' => $e->getMessage()]);
}
