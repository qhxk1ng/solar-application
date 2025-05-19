<?php
	// Database configuration
	$servername = "database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com";
	$username = "admin";
	$password = "zeroday3259";
	$dbname = "dbsolar";

	// Create MySQL connection
	$conn = new mysqli($servername, $username, $password, $dbname);

	// Check connection
	if ($conn->connect_error) {
		die("Connection failed: " . $conn->connect_error);
		echo "<p>Failye</p>";
	}
	else{
		echo "<p>Success</p>";
	}	
	$conn->close();
?>