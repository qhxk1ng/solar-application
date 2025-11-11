<?php
$conn = new mysqli("index-db.cr8ms204oxq1.ap-south-1.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");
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
