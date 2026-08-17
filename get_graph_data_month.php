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
    $param = $_GET['serial_yymm'] ?? $_GET['id'] ?? '';
    if (empty($param)) {
        throw new Exception("Missing serial_yymm parameter");
    }

    $conn = new mysqli($host, $user, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    $conn->query("SET time_zone = '+05:30'");

    $candidateKeys = [$param];
    $lastUnderscore = strrpos($param, '_');
    if ($lastUnderscore !== false) {
        $serial = substr($param, 0, $lastUnderscore);
        $datePart = substr($param, $lastUnderscore + 1);
        if (strlen($datePart) === 4) {
            // Convert YYMM (2608) -> MMYY (0826) or vice versa
            $altDate = substr($datePart, 2, 2) . substr($datePart, 0, 2);
            $candidateKeys[] = $serial . '_' . $altDate;
            $candidateKeys[] = $datePart;
            $candidateKeys[] = $altDate;
        }
    }

    $candidateKeys = array_values(array_unique(array_filter($candidateKeys)));
    $escapedKeys = array_map(function($k) use ($conn) {
        return "'" . $conn->real_escape_string($k) . "'";
    }, $candidateKeys);
    $inClause = implode(',', $escapedKeys);

    // Dynamically detect table columns to prevent "Unknown column" SQL errors
    $colRes = $conn->query("SHOW COLUMNS FROM inverter_data_graph_month");
    $hasSerialCol = false;
    $hasIdCol = false;
    if ($colRes) {
        while ($c = $colRes->fetch_assoc()) {
            if (strcasecmp($c['Field'], 'serial_yymm') === 0) $hasSerialCol = true;
            if (strcasecmp($c['Field'], 'id') === 0) $hasIdCol = true;
        }
    }

    $whereParts = [];
    if ($hasSerialCol) $whereParts[] = "serial_yymm IN ($inClause)";
    if ($hasIdCol) $whereParts[] = "id IN ($inClause)";
    if (empty($whereParts)) $whereParts[] = "1=1";

    $sql = "SELECT * FROM inverter_data_graph_month WHERE " . implode(' OR ', $whereParts) . " LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        unset($row['serial_yymm']);
        unset($row['id']);

        // Normalize columns so day_01, p01, val_01, and '1' are all populated
        $normalized = [];
        foreach ($row as $k => $v) {
            $normalized[$k] = $v;
            if (preg_match('/^(?:day_|val_|p)?(\d{1,2})$/i', $k, $m)) {
                $dInt = intval($m[1]);
                $dPad = str_pad($dInt, 2, '0', STR_PAD_LEFT);
                $normalized['day_' . $dPad] = $v;
                $normalized['val_' . $dPad] = $v;
                $normalized['p' . $dPad] = $v;
                $normalized[$dPad] = $v;
                $normalized[(string)$dInt] = $v;
            }
        }

        echo json_encode([
            "status" => "success",
            "data" => $normalized
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "No data found for serial_yymm: $param"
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
