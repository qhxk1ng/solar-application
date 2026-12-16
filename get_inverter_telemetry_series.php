<?php
/**
 * get_inverter_telemetry_series.php
 * Returns ONE telemetry metric over a date range, sorted by timestamp,
 * downsampled server-side, with explicit NULL markers for offline gaps.
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-cache, no-store, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/inverter_param_config.php';

$serial = trim((string)($_GET['serial'] ?? ''));
$metric = strtolower(trim((string)($_GET['metric'] ?? 'production')));
$range = strtolower(trim((string)($_GET['range'] ?? 'today')));
$customDate = trim((string)($_GET['date'] ?? ''));
$maxPoints = max(24, min(180, intval($_GET['max_points'] ?? 96)));

if ($serial === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: serial']);
    exit;
}

$metricMeta = [
    'ac_voltage'  => ['col' => 'vgrid',    'label' => 'AC Voltage',  'unit' => 'V',   'decimals' => 1],
    'ac_current'  => ['col' => 'igrid',    'label' => 'AC Current',  'unit' => 'A',   'decimals' => 2],
    'dc_voltage'  => ['col' => 'vpanel',   'label' => 'DC Voltage',  'unit' => 'V',   'decimals' => 1],
    'dc_current'  => ['col' => 'ipanel',   'label' => 'DC Current',  'unit' => 'A',   'decimals' => 2],
    'temperature' => ['col' => 'temp',     'label' => 'Temperature', 'unit' => '°C',  'decimals' => 1],
    'production'  => ['col' => 'power_kw', 'label' => 'Production',  'unit' => 'kW',  'decimals' => 2],
];

if (!isset($metricMeta[$metric])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => "Invalid metric: $metric"]);
    exit;
}

$conn = getDbConnection();
ensureInverterParamTables($conn);

date_default_timezone_set('Asia/Kolkata');
$nowTs = time();

if ($range === 'yesterday') {
    $dayStartTs = strtotime('yesterday 00:00:00');
    $dayEndTs   = strtotime('yesterday 23:59:59');
    $title      = 'Yesterday, ' . date('d M', $dayStartTs);
    $gapSec     = 3600; // >60 min offline gap breaks the line
} elseif ($range === '7d') {
    $dayStartTs = strtotime('-6 days 00:00:00');
    $dayEndTs   = $nowTs;
    $title      = 'Last 7 days';
    $gapSec     = 14400; // >4 hour offline gap breaks the line
    if ($metric === 'production') {
        $metricMeta['production']['unit'] = 'kWh';
    }
} elseif ($range === 'custom' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customDate)) {
    $dayStartTs = strtotime($customDate . ' 00:00:00');
    $dayEndTs   = strtotime($customDate . ' 23:59:59');
    $title      = date('D, d M Y', $dayStartTs);
    $gapSec     = 3600;
} else {
    $range      = 'today';
    $dayStartTs = strtotime('today 00:00:00');
    $dayEndTs   = $nowTs;
    $title      = 'Today, ' . date('d M', $dayStartTs);
    $gapSec     = 3600;
}

$meta = $metricMeta[$metric];
$col = $meta['col'];
$sEsc = $conn->real_escape_string($serial);
$startSql = date('Y-m-d H:i:s', $dayStartTs);
$endSql = date('Y-m-d H:i:s', $dayEndTs);

$points = [];

// Special handling for 7-day production in kWh (per-day bars/line from daily max today_kwh or graph_month)
if ($range === '7d' && $metric === 'production') {
    $dailyTotals = [];
    $sql7 = "SELECT DATE(`recorded_at`) AS d, MAX(`today_kwh`) AS kwh
             FROM `inverter_telemetry_history`
             WHERE `serial` = '$sEsc' AND `recorded_at` BETWEEN '$startSql' AND '$endSql' AND `today_kwh` IS NOT NULL
             GROUP BY DATE(`recorded_at`)
             ORDER BY d ASC";
    $res7 = $conn->query($sql7);
    if ($res7) {
        while ($r = $res7->fetch_assoc()) {
            $dailyTotals[$r['d']] = round(floatval($r['kwh']), 2);
        }
    }

    // Fallback to inverter_data_graph_month for days missing from telemetry history
    $monthsLoaded = [];
    for ($d = 6; $d >= 0; $d--) {
        $ts = strtotime("-$d days 12:00:00");
        $ymd = date('Y-m-d', $ts);
        if (!isset($dailyTotals[$ymd])) {
            $ym = date('ym', $ts);
            if (!isset($monthsLoaded[$ym])) {
                $id1 = $conn->real_escape_string($serial . '_' . $ym);
                $id2 = $conn->real_escape_string($serial . '_' . date('my', $ts));
                $mr = $conn->query("SELECT * FROM `inverter_data_graph_month` WHERE `serial_yymm` IN ('$id1','$id2') OR `id` IN ('$id1','$id2') LIMIT 1");
                $monthsLoaded[$ym] = ($mr && $mr->num_rows > 0) ? $mr->fetch_assoc() : [];
            }
            $dayCol = 'p' . date('d', $ts);
            if (isset($monthsLoaded[$ym][$dayCol]) && is_numeric($monthsLoaded[$ym][$dayCol])) {
                $val = floatval($monthsLoaded[$ym][$dayCol]);
                if ($val > 0 || $ymd === date('Y-m-d')) {
                    $dailyTotals[$ymd] = round($val, 2);
                }
            }
        }
        $valOut = isset($dailyTotals[$ymd]) ? $dailyTotals[$ymd] : null;
        $points[] = [
            't_ms'       => $ts * 1000,
            'label'      => date('d M', $ts),
            'full_label' => date('D, d M Y', $ts),
            'value'      => $valOut,
        ];
    }
} else {
    $sql = "SELECT UNIX_TIMESTAMP(`recorded_at`) AS ts, `$col` AS val
            FROM `inverter_telemetry_history`
            WHERE `serial` = '$sEsc'
              AND `recorded_at` BETWEEN '$startSql' AND '$endSql'
              AND `$col` IS NOT NULL
            ORDER BY `recorded_at` ASC";
    $res = $conn->query($sql);
    $raw = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $raw[] = [
                'ts'  => intval($r['ts']),
                'val' => floatval($r['val']),
            ];
        }
    }

    // Fallback for historical Production (1-day ranges) from inverter_data_graph_day when telemetry history has not been recorded yet
    if (empty($raw) && $metric === 'production' && $range !== '7d') {
        $yymmdd = date('ymd', $dayStartTs);
        $ddmmyy = date('dmy', $dayStartTs);
        $k1 = $conn->real_escape_string($serial . '_' . $yymmdd);
        $k2 = $conn->real_escape_string($serial . '_' . $ddmmyy);
        $gr = $conn->query("SELECT * FROM `inverter_data_graph_day` WHERE `serial_yymmdd` IN ('$k1','$k2') OR `id` IN ('$k1','$k2') LIMIT 1");
        if ($gr && $row = $gr->fetch_assoc()) {
            $dayMidnight = strtotime(date('Y-m-d 00:00:00', $dayStartTs));
            for ($m = 0; $m < 1440; $m += 5) {
                $ts = $dayMidnight + ($m * 60);
                if ($ts > $nowTs) {
                    break;
                }
                $hhmm = sprintf('%02d%02d', intdiv($m, 60), $m % 60);
                $vRaw = $row['p' . $hhmm] ?? $row['val_' . $hhmm] ?? $row[$hhmm] ?? null;
                if ($vRaw === null || !is_numeric($vRaw)) {
                    continue;
                }
                $watts = floatval($vRaw);
                // Keep daylight window 06:00..19:00 continuous cleanly, skip unrecorded night zeros
                if ($watts <= 0 && ($m < 360 || $m > 1140)) {
                    continue;
                }
                $raw[] = [
                    'ts'  => $ts,
                    'val' => round($watts / 1000.0, 3),
                ];
            }
        }
    }

    if (!empty($raw)) {
        // Downsample server-side into <= $maxPoints chronological buckets while preserving gap breaks
        $minTs = $raw[0]['ts'];
        $maxTs = $raw[count($raw) - 1]['ts'];
        $span = max(300, $maxTs - $minTs);
        $bucketSec = max(300, (int)ceil($span / $maxPoints));

        $buckets = [];
        foreach ($raw as $pt) {
            $bKey = intval(floor(($pt['ts'] - $minTs) / $bucketSec));
            if (!isset($buckets[$bKey])) {
                $buckets[$bKey] = ['sum' => 0.0, 'cnt' => 0, 'ts_sum' => 0];
            }
            $buckets[$bKey]['sum'] += $pt['val'];
            $buckets[$bKey]['cnt']++;
            $buckets[$bKey]['ts_sum'] += $pt['ts'];
        }
        ksort($buckets);

        $prevTs = null;
        foreach ($buckets as $b) {
            $avgTs = intval(round($b['ts_sum'] / $b['cnt']));
            if ($prevTs !== null && ($avgTs - $prevTs) > max($gapSec, $bucketSec * 2)) {
                // Explicit gap marker so chart draws a break instead of dropping to 0 or interpolating across offline gap
                $gapTs = intval(($prevTs + $avgTs) / 2);
                $points[] = [
                    't_ms'       => $gapTs * 1000,
                    'label'      => $range === '7d' ? date('d M', $gapTs) : date('H:i', $gapTs),
                    'full_label' => date('d M, H:i', $gapTs),
                    'value'      => null,
                ];
            }
            $avgVal = round($b['sum'] / $b['cnt'], (int)$meta['decimals']);
            $points[] = [
                't_ms'       => $avgTs * 1000,
                'label'      => $range === '7d' ? date('d M', $avgTs) : date('H:i', $avgTs),
                'full_label' => date('d M, H:i', $avgTs),
                'value'      => $avgVal,
            ];
            $prevTs = $avgTs;
        }
    }
}

echo json_encode([
    'status'   => 'success',
    'serial'   => $serial,
    'metric'   => $metric,
    'label'    => $meta['label'],
    'unit'     => $meta['unit'],
    'decimals' => $meta['decimals'],
    'range'    => $range,
    'title'    => $title,
    'points'   => $points,
]);

$conn->close();
?>
