<?php
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com
";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
