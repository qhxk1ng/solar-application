<?php
// ===== get_customer_data.php =====
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed', 'debug' => $conn->connect_error]));
}

$serial = isset($_GET['serial']) ? $conn->real_escape_string($_GET['serial']) : null;
$appuser = isset($_GET['appuser']) ? $conn->real_escape_string($_GET['appuser']) : null;
$phone = isset($_GET['phone']) ? $conn->real_escape_string($_GET['phone']) : null;

if (!$serial && !$appuser && !$phone) {
    die(json_encode(['status' => 'error', 'message' => 'Missing parameter: appuser, serial or phone required']));
}

$matchedAppusers = [];
if ($phone) {
    $res = $conn->query("SELECT Appuser FROM customer_data WHERE Phone = '$phone'");
    while ($row = $res->fetch_assoc()) {
        $matchedAppusers[] = $conn->real_escape_string($row['Appuser']);
    }
}

$conditions = [];
if ($serial) {
    $conditions[] = "JSON_UNQUOTE(JSON_EXTRACT(data, '$.Serial')) = '$serial'";
}
if ($appuser) {
    $conditions[] = "JSON_UNQUOTE(JSON_EXTRACT(data, '$.Appuser')) = '$appuser'";
}
if ($phone && count($matchedAppusers)) {
    $orAppuser = array_map(fn($a) => "JSON_UNQUOTE(JSON_EXTRACT(data, '$.Appuser')) = '$a'", $matchedAppusers);
    $conditions[] = '(' . implode(' OR ', $orAppuser) . ')';
}

$sql = "SELECT JSON_UNQUOTE(data) AS json_data FROM inverter_data WHERE " . implode(' OR ', $conditions);

$result = $conn->query($sql);
if (!$result) {
    die(json_encode(['status' => 'error', 'message' => 'Query failed', 'sql' => $sql, 'error' => $conn->error]));
}

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = json_decode($row['json_data'], true);
}

echo json_encode([
    'status' => 'success',
    'records' => count($data),
    'data' => $data
], JSON_PRETTY_PRINT);

$conn->close();
