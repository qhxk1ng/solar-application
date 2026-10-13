<?php
header('Content-Type: application/json; charset=utf-8');
$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
$r1 = $conn->query("SELECT Serial, mainslowcut, mainshighcut, flowcut, fhighcut, restartdelay, echo FROM customer_data WHERE Serial = 'INVJSON3'");
$r2 = $conn->query("SELECT serial, echo, toinverter FROM inverter_data_now WHERE serial = 'INVJSON3'");
echo json_encode([
    'customer_data' => $r1 ? $r1->fetch_assoc() : null,
    'inverter_data_now' => $r2 ? $r2->fetch_assoc() : null
], JSON_PRETTY_PRINT);
$conn->close();
