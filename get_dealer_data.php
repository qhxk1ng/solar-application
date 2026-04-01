<?php
$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    die("[]");
}
$result = $conn->query("SELECT * FROM dealer_data");
$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}
echo json_encode($data);
$conn->close();
?>
