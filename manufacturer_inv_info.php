<?php
header('Content-Type: application/json');

// Database connection
$host = '192.168.1.10';
$user = 'admin';
$password = 'zeroday3259';
$database = 'dbsolar';

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit;
}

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
        $installedCapacity += floatval($row['model']);

        // Current Power
        $currentPower += floatval($row['power']) / 1000.0; // convert W to kW

        // Production
        $todaysProduction += floatval($row['today']);
        $totalProduction += floatval($row['total']);

        // Faulty
        if (!empty($row['fault']) && $row['fault'] !== '0') {
            $faulty++;
        }

        // Online/offline status
        $inverterTime = null;
        if (!empty($row['last_update'])) {
            try { $inverterTime = new DateTime($row['last_update']); } catch (Exception $e) {}
        }
        if (!$inverterTime && !empty($row['date'])) {
            $dStr = trim($row['date']);
            $tStr = !empty($row['time']) ? trim($row['time']) : '00:00:00';
            $dtStr = "$dStr $tStr";
            $formats = ['Y-m-d H:i:s', 'd/m/Y H:i:s', 'd/m/y H:i:s', 'Y-m-d H:i', 'd/m/Y H:i', 'd/m/y H:i'];
            foreach ($formats as $fmt) {
                $dt = DateTime::createFromFormat($fmt, $dtStr);
                if ($dt instanceof DateTime) {
                    $inverterTime = $dt;
                    break;
                }
            }
        }

        if ($inverterTime instanceof DateTime) {
            $interval = abs($currentTime->getTimestamp() - $inverterTime->getTimestamp());
            if ($interval <= 900) { // 15 minutes
                $online++;
            } else {
                $offline++;
            }
        } else {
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
