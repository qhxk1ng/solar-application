<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = '192.168.1.10';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

try {
    $param = $_GET['serial_yy'] ?? $_GET['id'] ?? '';
    if (empty($param)) {
        throw new Exception("Missing serial_yy parameter");
    }

    $conn = new mysqli($host, $user, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    $conn->query("SET time_zone = '+05:30'");

    $paramEsc = $conn->real_escape_string($param);

    // Dynamically detect table columns to prevent "Unknown column" SQL errors
    $colRes = $conn->query("SHOW COLUMNS FROM inverter_data_graph_year");
    $hasSerialCol = false;
    $hasIdCol = false;
    if ($colRes) {
        while ($c = $colRes->fetch_assoc()) {
            if (strcasecmp($c['Field'], 'serial_yy') === 0) $hasSerialCol = true;
            if (strcasecmp($c['Field'], 'id') === 0) $hasIdCol = true;
        }
    }

    $whereParts = [];
    if ($hasSerialCol) $whereParts[] = "serial_yy = '$paramEsc'";
    if ($hasIdCol) $whereParts[] = "id = '$paramEsc'";
    if (empty($whereParts)) $whereParts[] = "1=1";

    $sql = "SELECT * FROM inverter_data_graph_year WHERE " . implode(' OR ', $whereParts) . " LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        unset($row['serial_yy']);
        unset($row['id']);

        // Normalize columns so month_01, p01, val_01, and '1' are all populated
        $normalized = [];
        foreach ($row as $k => $v) {
            $normalized[$k] = $v;
            if (preg_match('/^(?:month_|val_|p|m)?(\d{1,2})$/i', $k, $m)) {
                $mInt = intval($m[1]);
                $mPad = str_pad($mInt, 2, '0', STR_PAD_LEFT);
                $normalized['month_' . $mPad] = $v;
                $normalized['val_' . $mPad] = $v;
                $normalized['p' . $mPad] = $v;
                $normalized['m' . $mPad] = $v;
                $normalized[$mPad] = $v;
                $normalized[(string)$mInt] = $v;
            }
        }

        echo json_encode([
            "status" => "success",
            "data" => $normalized
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "No data found for serial_yy: $param"
        ]);
    }

    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>
