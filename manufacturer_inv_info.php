<?php
header('Content-Type: application/json');

// Database connection
$host = 'database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com';
$user = 'admin';
$password = 'zeroday3259';
$database = 'dbsolar';

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit;
}

// Set timezone
date_default_timezone_set('Asia/Kolkata');
$currentTime = new DateTime();

$sql = "SELECT model, power, today, total, fault, date, time FROM inverter_data_now";
$result = $conn->query($sql);

$totalInverters = 0;
$installedCapacity = 0.0;
$currentPower = 0.0;
$todaysProduction = 0.0;
$totalProduction = 0.0;
$online = 0;
$offline = 0;
$faulty = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $totalInverters++;

        // Installed Capacity
        $model = floatval($row['model']);
        $installedCapacity += $model;

        // Current Power
        $currentPower += floatval($row['power']) / 1000.0; // convert W to kW

        // Production
        $todaysProduction += floatval($row['today']);
        $totalProduction += floatval($row['total']);

        // Faulty
        if (isset($row['fault']) && $row['fault'] !== '0' && $row['fault'] !== '') {
            $faulty++;
        }

        // Online/offline check
        $datetimeStr = $row['date'] . ' ' . $row['time'];
        $inverterTime = DateTime::createFromFormat('Y-m-d H:i:s', $datetimeStr);
        if (!$inverterTime) {
            // Try alternate format if needed
            $inverterTime = DateTime::createFromFormat('d-m-Y H:i:s', $datetimeStr);
        }

        if ($inverterTime instanceof DateTime) {
            $interval = $currentTime->getTimestamp() - $inverterTime->getTimestamp();
            if ($interval <= 600) {
                $online++;
            } else {
                $offline++;
            }
        } else {
            // If time parsing fails, treat as offline
            $offline++;
        }
    }
}

$response = [
    "total_inverters" => $totalInverters,
    "installed_capacity_kw" => round($installedCapacity, 1),
    "current_power_kw" => round($currentPower, 2),
    "todays_production_kwh" => round($todaysProduction, 2),
    "total_production_kwh" => round($totalProduction, 2),
    "systems_online" => $online,
    "systems_offline" => $offline,
    "systems_faulty" => $faulty
];

echo json_encode($response);

$conn->close();
?>
