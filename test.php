<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
$conn = getDbConnection();

$sqls = [
    "ALTER TABLE inverter_data_now ADD COLUMN IF NOT EXISTS vgrid_min DECIMAL(6,2) DEFAULT NULL",
    "ALTER TABLE inverter_data_now ADD COLUMN IF NOT EXISTS vgrid_max DECIMAL(6,2) DEFAULT NULL",
    "ALTER TABLE inverter_data_now ADD COLUMN IF NOT EXISTS freq_min DECIMAL(5,2) DEFAULT NULL",
    "ALTER TABLE inverter_data_now ADD COLUMN IF NOT EXISTS freq_max DECIMAL(5,2) DEFAULT NULL",
    "ALTER TABLE inverter_data_now ADD COLUMN IF NOT EXISTS telemetry_date DATE DEFAULT NULL",
    "ALTER TABLE customer_data ADD COLUMN IF NOT EXISTS Va_min DECIMAL(6,2) DEFAULT NULL",
    "ALTER TABLE customer_data ADD COLUMN IF NOT EXISTS Va_max DECIMAL(6,2) DEFAULT NULL",
    "ALTER TABLE customer_data ADD COLUMN IF NOT EXISTS f_min DECIMAL(5,2) DEFAULT NULL",
    "ALTER TABLE customer_data ADD COLUMN IF NOT EXISTS f_max DECIMAL(5,2) DEFAULT NULL"
];

$res = [];
foreach ($sqls as $sql) {
    try {
        $conn->query($sql);
        $res[$sql] = 'ok';
    } catch (Throwable $e) {
        $res[$sql] = $e->getMessage();
    }
}

// Initial populate from current live data in inverter_data_now
$today = date('Y-m-d');
$conn->query("UPDATE inverter_data_now SET vgrid_min = vgrid, vgrid_max = vgrid, freq_min = freq, freq_max = freq, telemetry_date = '$today' WHERE vgrid IS NOT NULL AND vgrid > 0");
$conn->query("UPDATE customer_data SET Va_min = Va, Va_max = Va, f_min = f, f_max = f WHERE Va IS NOT NULL AND Va > 0");

echo json_encode($res, JSON_PRETTY_PRINT);
