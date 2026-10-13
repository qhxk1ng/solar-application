<?php
header('Content-Type: application/json');

$out = [];
// 1. Check recent nginx access log
$logFiles = ['/var/log/nginx/access.log', '/var/log/nginx/solar_access.log', '/var/log/nginx/indexinformatics.access.log'];
foreach ($logFiles as $lf) {
    if (file_exists($lf) && is_readable($lf)) {
        $lines = file($lf);
        $out['nginx_' . basename($lf)] = array_slice($lines, -40);
    }
}

// 2. Check recent rows in inverter_data_now
require_once __DIR__ . '/db_config.php';
try {
    $conn = getDbConnection();
    $nowRows = [];
    $res = $conn->query("SELECT serial, power, vgrid, freq, time, date, last_update, echo, toinverter FROM inverter_data_now ORDER BY last_update DESC LIMIT 5");
    if ($res) {
        while ($r = $res->fetch_assoc()) $nowRows[] = $r;
    }
    $out['recent_inverters'] = $nowRows;
} catch (Throwable $e) {
    $out['db_err'] = $e->getMessage();
}

echo json_encode($out, JSON_PRETTY_PRINT);
