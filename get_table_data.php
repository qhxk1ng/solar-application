<?php
// Enable mysqli error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Database credentials

$host = '192.168.1.10';
$user = 'admin';
$password = 'zeroday3259';
$database = 'dbsolar';

try {
    // Connect to database
    $mysqli = new mysqli($host, $user, $password, $database);
    $mysqli->set_charset("utf8");
    $mysqli->query("SET time_zone = '+05:30'");

    // Get table and key from URL parameters
    $table = $_GET['table'] ?? '';
    $key_value = $_GET['key'] ?? '';

    // Validate inputs
    if (empty($table) || empty($key_value)) {
        throw new Exception("Missing table or key.");
    }

    // Escape identifiers (basic)
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $key_value = $mysqli->real_escape_string($key_value);

    // Get primary key column name
    $result = $mysqli->query("SHOW KEYS FROM `$table` WHERE Key_name = 'PRIMARY'");
    if ($row = $result->fetch_assoc()) {
        $primary_key_column = $row['Column_name'];
    } else {
        throw new Exception("Primary key not found for table `$table`.");
    }

    // Prepare and execute query
    $stmt = $mysqli->prepare("SELECT * FROM `$table` WHERE `$primary_key_column` = ?");
    $stmt->bind_param("s", $key_value);
    $stmt->execute();
    $res = $stmt->get_result();

    // Output as JSON
    if ($row = $res->fetch_assoc()) {
        header('Content-Type: application/json');
        echo json_encode($row, JSON_PRETTY_PRINT);
    } else {
        echo json_encode(["error" => "No data found for key '$key_value'."], JSON_PRETTY_PRINT);
    }

} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
} finally {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }
}
?>
