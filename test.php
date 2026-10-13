<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
 = getDbConnection();
 = ->query("SELECT serial, toinverter, echo FROM inverter_data_now WHERE serial = 'INVJSON3'")->fetch_assoc();
 = ->query("SELECT Serial, echo, mainshighcut, mainslowcut, fhighcut, flowcut, restartdelay FROM customer_data WHERE Serial = 'INVJSON3'")->fetch_assoc();
echo json_encode(['now' => , 'cust' => ]);
