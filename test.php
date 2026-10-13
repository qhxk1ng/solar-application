<?php
header('Content-Type: application/json; charset=utf-8');
$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) { echo json_encode(["error" => $conn->connect_error]); exit; }

// Check columns in inverter_data_now and customer_data
$colsNow = [];
$r = $conn->query("SHOW COLUMNS FROM inverter_data_now");
while($row = $r->fetch_assoc()) $colsNow[] = $row['Field'];

$colsCust = [];
$r = $conn->query("SHOW COLUMNS FROM customer_data");
while($row = $r->fetch_assoc()) $colsCust[] = $row['Field'];

// Check rows in inverter_data_now
$rowsNow = [];
$r = $conn->query("SELECT serial, phone, dealercode, echo, toinverter, last_update FROM inverter_data_now LIMIT 10");
if ($r) {
    while($row = $r->fetch_assoc()) $rowsNow[] = $row;
}

// Check rows in customer_data
$rowsCust = [];
$r = $conn->query("SELECT Serial, Phone, Customer, Appuser, echo, Date, Time FROM customer_data LIMIT 10");
if ($r) {
    while($row = $r->fetch_assoc()) $rowsCust[] = $row;
}

echo json_encode([
    'columns_in_inverter_data_now' => $colsNow,
    'columns_in_customer_data' => $colsCust,
    'sample_inverter_data_now' => $rowsNow,
    'sample_customer_data' => $rowsCust
], JSON_PRETTY_PRINT);
$conn->close();
