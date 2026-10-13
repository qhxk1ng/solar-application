<?php
// Simple text output
header('Content-Type: text/plain; charset=utf-8');
echo "SCRIPT STARTED\n";

$servername = "192.168.1.10";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    echo "CONNECTED SUCCESSFULLY!\n";
    $conn->close();
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "SCRIPT ENDED";
