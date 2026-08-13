<?php
$servername = "192.168.1.10";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
$conn->query("SET time_zone = '+05:30'");
?>
