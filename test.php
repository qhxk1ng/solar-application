<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
$conn = getDbConnection();

// Clear test cut values from customer_data and inverter_data_now
$conn->query("UPDATE customer_data SET mainslowcut = NULL, mainshighcut = NULL, fhighcut = NULL, flowcut = NULL, restartdelay = NULL, islanddelay = NULL, echo = NULL WHERE Serial = 'INVJSON3'");
$conn->query("UPDATE inverter_data_now SET toinverter = '', echo = NULL WHERE serial = 'INVJSON3'");

echo json_encode(['status' => 'cleared_test_data']);
