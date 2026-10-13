<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
$conn = getDbConnection();

$now = $conn->query("SELECT serial, customer, phone, toinverter, echo, mainshighcut, mainslowcut, fhighcut, flowcut, restartdelay FROM inverter_data_now")->fetch_all(MYSQLI_ASSOC);
$cust = $conn->query("SELECT Serial, Customer, Phone, echo, mainshighcut, mainslowcut, fhighcut, flowcut, restartdelay FROM customer_data")->fetch_all(MYSQLI_ASSOC);

echo json_encode(['now' => $now, 'cust' => $cust], JSON_PRETTY_PRINT);
