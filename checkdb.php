<?php
// Set timezone
date_default_timezone_set('Asia/Kolkata');
$currentTime = date("H:i:s");
$currentDate = date("Y-m-d");

// Database configuration
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com
";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

// Create MySQL connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get Serial from POST or GET
$serial = $_POST['Serial'] ?? $_GET['Serial'] ?? '';

//$serial = "INV001";

if (empty($serial)) {
    echo "<p>Error: Serial not provided.</p>";
    $conn->close();
    exit();
}

// Prepare and execute update statement
$sql = "UPDATE customer_data SET Time = ?, Date = ? WHERE Serial = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $currentTime, $currentDate, $serial);

if ($stmt->execute()) {
    echo "<p>Time updated to $currentTime and Date to $currentDate for Serial = $serial</p>";
} else {
    echo "<p>Error updating record: " . $stmt->error . "</p>";
}

$stmt->close();
$conn->close();
?>
