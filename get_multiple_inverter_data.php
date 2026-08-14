<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$host = '192.168.1.10';
$user = 'admin';
$password = 'zeroday3259';
$database = 'dbsolar';

$mysqli = new mysqli($host, $user, $password, $database);

// Check connection
if ($mysqli->connect_error) {
    die(json_encode(["error" => "Database connection failed: " . $mysqli->connect_error]));
}
$mysqli->query("SET time_zone = '+05:30'");

// Read phone and apppass from GET or POST
$phone = $_REQUEST['phone'] ?? '';
$apppass = $_REQUEST['apppass'] ?? '';

if (empty($phone) || empty($apppass)) {
    die(json_encode(["error" => "Missing phone or apppass"]));
}

// Prepare SQL to find matching records
$stmt = $mysqli->prepare("SELECT serial, customer, model, power, today, total, fault, time, date FROM inverter_data_now WHERE phone = ? AND apppass = ?");
$stmt->bind_param("ss", $phone, $apppass);
$stmt->execute();
$result = $stmt->get_result();

// Initialize result array
$response = [];
$sl = 1;

// Aggregation variables
$total_model = 0;
$total_power = 0;
$total_today = 0;
$total_total = 0;

while ($row = $result->fetch_assoc()) {
    $entry = [
        "sl" => strval($sl++),
        "serial" => $row["serial"],
        "customer" => $row["customer"],
        "model" => $row["model"],
        "power" => $row["power"],
        "today" => $row["today"],
        "total" => $row["total"],
        "fault" => $row["fault"],
		"time" => $row["time"],
		"date" => $row["date"]
    ];

    // Append this entry to response
    $response[] = $entry;

    // Update totals
    $total_model += floatval($row["model"]);
    $total_power += floatval($row["power"]);
    $total_today += floatval($row["today"]);
    $total_total += floatval($row["total"]);
}

// Add total row if there was at least one match
if ($sl > 1) {
    $response[] = [
        "sl" => "Total",
        "serial" => "",
        "customer" => "",
        "model" => number_format($total_model, 2),
        "power" => number_format($total_power, 2),
        "today" => number_format($total_today, 2),
        "total" => number_format($total_total, 2),
        "fault" => "",
		"time" => "",
		"date" => ""
    ];
} else {
    $response[] = ["sl" => "0", "error" => "No matching records found"];
}

// Output final JSON
header('Content-Type: application/json');
echo json_encode($response);
?>
