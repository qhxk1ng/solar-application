<?php
header('Content-Type: application/json; charset=utf-8');
$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) { echo json_encode(["error" => $conn->connect_error]); exit; }

$r1 = $conn->query("SELECT Serial, mainslowcut, mainshighcut, flowcut, fhighcut, restartdelay, islanddelay, echo, Va, f, Date, Time FROM customer_data");
$custRows = [];
while ($row = $r1->fetch_assoc()) $custRows[] = $row;

$r2 = $conn->query("SELECT serial, vgrid, freq, echo, toinverter, last_update FROM inverter_data_now");
$nowRows = [];
while ($row = $r2->fetch_assoc()) $nowRows[] = $row;

echo json_encode([
    'customer_data_all' => $custRows,
    'inverter_data_now_all' => $nowRows
], JSON_PRETTY_PRINT);
$conn->close();
