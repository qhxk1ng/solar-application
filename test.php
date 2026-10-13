<?php
header('Content-Type: application/json; charset=utf-8');
$conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) { echo json_encode(['error' => $conn->connect_error]); exit; }

$res = $conn->query('SELECT serial, data FROM inverter_data LIMIT 5');
$invData = [];
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $invData[] = $r;
    }
}

$cols = [];
$cRes = $conn->query('SHOW COLUMNS FROM customer_data');
if ($cRes) {
    while ($c = $cRes->fetch_assoc()) $cols[] = $c['Field'];
}

echo json_encode([
    'inverter_data' => $invData,
    'customer_data_columns' => $cols
], JSON_PRETTY_PRINT);
$conn->close();
