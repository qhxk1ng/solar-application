<?php
/**
 * esp_cmd.php
 * Lightweight command-poll endpoint for ESP32/ESP8266 devices (`GET /esp_cmd.php?serial=...`).
 * Lets the ESP poll every 3-5 seconds with minimal bandwidth instead of waiting 5 minutes
 * for the next full telemetry POST, while keeping the exact <p>CMD=...</p> payload format.
 */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/inverter_param_config.php';

$serial = trim((string)($_GET['serial'] ?? $_POST['serial'] ?? ''));
if ($serial === '') {
    http_response_code(400);
    echo '<p>ERROR=missing_serial</p>';
    exit;
}

$conn = getDbConnection();
ensureInverterParamTables($conn);

// Mark device heartbeat fresh while ESP polls, without overwriting energy/power metrics
$sEsc = $conn->real_escape_string($serial);
@$conn->query("UPDATE `inverter_data_now` SET `last_update` = NOW() WHERE `serial` = '$sEsc'");

$cmd = popNextQueuedParamCommand($conn, $serial);
if ($cmd !== '') {
    echo '<p>Done</p>' . $cmd;
    $conn->close();
    exit;
}

// Legacy fallback if web `settings.php` queued `toinverter`
$res = @$conn->query("SELECT `toinverter` FROM `inverter_data_now` WHERE `serial` = '$sEsc' AND `toinverter` IS NOT NULL AND `toinverter` != '' LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    $legacy = trim((string)$row['toinverter']);
    if ($legacy !== '') {
        @$conn->query("UPDATE `inverter_data_now` SET `toinverter` = '' WHERE `serial` = '$sEsc'");
        echo '<p>Done</p>' . $legacy;
        $conn->close();
        exit;
    }
}

echo '<p>NONE</p>';
$conn->close();
?>
