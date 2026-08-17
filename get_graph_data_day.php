<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

error_reporting(E_ALL);
ini_set('display_errors', 0);

$host = '192.168.1.10';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

try {
    $param = $_GET['serial_yymmdd'] ?? $_GET['id'] ?? '';
    if (empty($param)) {
        throw new Exception("Missing serial_yymmdd or id parameter");
    }

    $conn = new mysqli($host, $user, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    $conn->query("SET time_zone = '+05:30'");

    // Build candidate keys (e.g. INV_260817 and INV_170826, handling serials with underscores)
    $candidateKeys = [$param];
    $lastUnderscore = strrpos($param, '_');
    if ($lastUnderscore !== false) {
        $serial = substr($param, 0, $lastUnderscore);
        $datePart = substr($param, $lastUnderscore + 1);
        if (strlen($datePart) === 6) {
            // Convert YYMMDD (260817) -> DDMMYY (170826) or vice versa
            $altDate = substr($datePart, 4, 2) . substr($datePart, 2, 2) . substr($datePart, 0, 2);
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

    $sql = "SELECT * FROM inverter_data_graph_day WHERE serial_yymmdd IN ($inClause) OR id IN ($inClause) LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        unset($row['serial_yymmdd']);
        unset($row['id']);

        // Normalize columns so both val_HHMM and pHHMM are available
        $normalized = [];
        foreach ($row as $k => $v) {
            $normalized[$k] = $v;
            if (preg_match('/^p(\d{4})$/i', $k, $m)) {
                $normalized['val_' . $m[1]] = $v;
                $normalized['p' . $m[1]] = $v;
            } elseif (preg_match('/^val_(\d{4})$/i', $k, $m)) {
                $normalized['val_' . $m[1]] = $v;
                $normalized['p' . $m[1]] = $v;
            }
        }

        echo json_encode([
            "status" => "success",
            "data" => $normalized
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "No data found for key: $param"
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
