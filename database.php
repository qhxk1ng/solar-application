<?php
$db = mysqli_connect(
    'awseb-e-6bakv6wtxs-stack-awsebrdsdatabase-9n0byfktbipu.cenucg2a8wsq.us-east-1.rds.amazonaws.com', // RDS endpoint
    'admin',             // Your RDS username
    'zeroday3259',// Your RDS password
    'dbsolar'        // Your database name in RDS
);

if (!$db) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
