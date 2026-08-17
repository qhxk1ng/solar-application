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
    $sql = "SELECT * FROM inverter_data_graph_year WHERE serial_yy = '$paramEsc' OR id = '$paramEsc' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        unset($row['serial_yy']);
        unset($row['id']);
        echo json_encode([
            "status" => "success",
            "data" => $row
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
