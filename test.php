<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';

try {
    $conn = getDbConnection();
    
    // 1. debug log
    $log = '';
    if (file_exists('/tmp/debug_json.log')) {
        $log = substr(file_get_contents('/tmp/debug_json.log'), -3000);
    }
    
    // 2. Latest rows from inverter_data
    $latestInvData = [];
    $res = $conn->query('SELECT * FROM inverter_data ORDER BY id DESC LIMIT 3');
    if ($res) {
        while ($row = $res->fetch_assoc()) $latestInvData[] = $row;
    }
    
    // 3. Columns of inverter_data
    $colsInvData = [];
    $res = $conn->query('DESCRIBE inverter_data');
    if ($res) {
        while ($row = $res->fetch_assoc()) $colsInvData[] = $row['Field'];
    }

    // 4. Check if any row in customer_data has cut settings
    $cutsInCust = [];
    $res = $conn->query('SELECT Serial, mainshighcut, mainslowcut, fhighcut, flowcut, restartdelay, echo FROM customer_data WHERE mainshighcut IS NOT NULL OR mainslowcut IS NOT NULL LIMIT 5');
    if ($res) {
        while ($row = $res->fetch_assoc()) $cutsInCust[] = $row;
    }

    echo json_encode([
        'debug_log' => $log,
        'cols_inverter_data' => $colsInvData,
        'latest_inverter_data' => $latestInvData,
        'cuts_in_customer_data' => $cutsInCust
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
