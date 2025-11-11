<?php
$db = mysqli_connect(
    'index-db.cr8ms204oxq1.ap-south-1.rds.amazonaws.com', // RDS endpoint
    'admin',             // Your RDS username
    'zeroday3259',// Your RDS password
    'dbsolar'        // Your database name in RDS
);

if (!$db) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
