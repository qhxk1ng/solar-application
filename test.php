<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';

try {
     = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
    
    // 1. Show tables
     = ->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    
    // 2. Sample from inverter_data_now
     = ->query('SELECT serial, model, power, vgrid, freq, echo, toinverter FROM inverter_data_now LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. Columns of customer_data
     = ->query('DESCRIBE customer_data')->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. Sample from customer_data
     = ->query('SELECT * FROM customer_data LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'tables' => ,
        'sample_now' => ,
        'cols_cust' => array_column(, 'Field'),
        'sample_cust' => 
    ], JSON_PRETTY_PRINT);
} catch (Exception ) {
    echo json_encode(['error' => ->getMessage()]);
}
