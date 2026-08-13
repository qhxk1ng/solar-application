<?php
$db = mysqli_connect(
    '192.168.1.10', // RDS endpoint
    'admin',             // Your RDS username
    'zeroday3259',// Your RDS password
    'dbsolar'        // Your database name in RDS
);

if (!$db) {
    die("Connection failed: " . mysqli_connect_error());
}
$db->query("SET time_zone = '+05:30'");
?>
