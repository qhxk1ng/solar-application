<?php
$servername = "index-db.cr8ms204oxq1.ap-south-1.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
