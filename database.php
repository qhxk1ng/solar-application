<?php
$db = mysqli_connect(
    'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com
', // RDS endpoint
    'admin',             // Your RDS username
    'zeroday3259',// Your RDS password
    'dbsolar'        // Your database name in RDS
);

if (!$db) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
