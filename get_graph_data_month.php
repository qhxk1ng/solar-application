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

    $sql = "SELECT * FROM inverter_data_graph_month WHERE serial_yymm IN ($inClause) OR id IN ($inClause) LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        unset($row['serial_yymm']);
        unset($row['id']);
        echo json_encode([
            "status" => "success",
            "data" => $row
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
