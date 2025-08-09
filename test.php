<?php
// Enable maximum error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Simple text output
echo "SCRIPT STARTED\n";

// Test database connection
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

echo "CONNECTING TO DATABASE...\n";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "CONNECTED SUCCESSFULLY!\n";
    
    // Test simple query
    echo "TESTING QUERY...\n";
    $result = $conn->query("SELECT 1");
    if ($result) {
        echo "QUERY SUCCESSFUL!\n";
    } else {
        throw new Exception("Query failed: " . $conn->error);
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}

echo "SCRIPT ENDED";
?>