<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = 'database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$dbname = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'DB connect fail']));
}

$serial = $_GET['serial'] ?? null;
if (!$serial) {
    echo json_encode(['status' => 'error', 'message' => 'Missing serial']);
    exit;
}

// Format ID like INV001_190525
$today = date('dmy');
$id = $serial . "_" . $today;

$sql = "SELECT * FROM inverter_day_data WHERE id = '$id'";
$res = $conn->query($sql);
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo json_encode(['status' => 'success', 'data' => $row]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'No data for ' . $id]);
}
?>
