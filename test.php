<?php
header('Content-Type: application/json; charset=utf-8');
$out = [];

// Check recent nginx access log
if (file_exists('/var/log/nginx/access.log')) {
    $lines = file('/var/log/nginx/access.log');
    $recent = array_slice($lines, -30);
    $out['recent_nginx'] = $recent;
}

// Check if inverter_data table has anything
$conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if (!$conn->connect_error) {
    $r = $conn->query("SELECT * FROM inverter_data_now LIMIT 5");
    $now = [];
    while ($row = $r->fetch_assoc()) $now[] = $row;
    $out['inverter_data_now'] = $now;

    $r2 = $conn->query("SELECT * FROM customer_data LIMIT 5");
    $cust = [];
    while ($row = $r2->fetch_assoc()) $cust[] = $row;
    $out['customer_data'] = $cust;
}

echo json_encode($out, JSON_PRETTY_PRINT);
