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
}

//===========================================================================

echo "<p>Done</p>";

date_default_timezone_set('Asia/Kolkata');
$c_date = date('d:m:y');
$c_time = date('H:i:s');
echo '<p>SDate=' . $c_date . '</p>';
echo '<p>STime=' . $c_time . '</p>';

//============================================================================
// Read posted data — support both JSON and <br> legacy format

$dataArray = [];
$raw = $_POST["name"] ?? '';

if (stripos($raw, '{') === 0) {
    // JSON input
    $dataArray = json_decode($raw, true);
    if (!is_array($dataArray)) {
        die("Invalid JSON received.");
    }
} else {
    // Legacy <br> delimited
    $lines = explode("<br>", $raw);
    foreach ($lines as $line) {
        if (trim($line) === '' || trim($line) === 'end') continue;
        $parts = explode("=", $line, 2);
        if (count($parts) == 2) {
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            $dataArray[$key] = $value;
        }
    }
}

//===============================
// From here onward: $dataArray is guaranteed to contain parsed key-value pairs

if (!isset($dataArray['Serial'])) {
    die("Missing Serial.");
}

$serial = $conn->real_escape_string($dataArray['Serial']);

// Create or update inverter_data row
$jsonStr = $conn->real_escape_string(json_encode($dataArray, JSON_PRETTY_PRINT));

$sql = "
    INSERT INTO inverter_data (serial, data) 
    VALUES ('$serial', '$jsonStr')
    ON DUPLICATE KEY UPDATE data = '$jsonStr'
";

$conn->query($sql); // silent on purpose

//================ Inverter Daily Data ====================
$today = date('dmy');
$id = $serial . '_' . $today;

$checkSql = "SELECT id FROM inverter_day_data WHERE id = '$id'";
$result = $conn->query($checkSql);

if ($result->num_rows === 0) {
    $columns = [];
    for ($i = 0; $i < 288; $i++) {
        $minutes = $i * 5;
        $hh = str_pad(intdiv($minutes, 60), 2, "0", STR_PAD_LEFT);
        $mm = str_pad($minutes % 60, 2, "0", STR_PAD_LEFT);
        $columns[] = "p$hh$mm";
    }
    $zeroValues = implode(",", array_fill(0, 288, 0));
    $insertSql = "INSERT INTO inverter_day_data (id, " . implode(", ", $columns) . 
                 ") VALUES ('$id', $zeroValues)";
    $conn->query($insertSql);
}

// Insert current power value
if (isset($dataArray['P'])) {
    $power = floatval($dataArray['P']);
    $now = time();
    $rounded = floor(date('i', $now) / 5) * 5;
    $hh = date('H', $now);
    $mm = str_pad($rounded, 2, '0', STR_PAD_LEFT);
    $column = "p" . $hh . $mm;
    $updateSql = "UPDATE inverter_day_data SET `$column` = $power WHERE id = '$id'";
    $conn->query($updateSql);
}

//================ Month Data ====================
if (isset($dataArray['Today'])) {
    $monthkwh = floatval($dataArray['Today']);
    $month = date('m');
    $year = date('y');
    $monthId = $serial . '_' . $month . $year;
    $checkMonthSql = "SELECT id FROM inverter_month_data WHERE id = '$monthId'";
    $monthResult = $conn->query($checkMonthSql);

    if ($monthResult->num_rows === 0) {
        $monthColumns = [];
        for ($i = 1; $i <= 31; $i++) {
            $monthColumns[] = "p" . str_pad($i, 2, "0", STR_PAD_LEFT);
        }
        $monthValues = implode(",", array_fill(0, 31, 0));
        $insertMonthSql = "INSERT INTO inverter_month_data (id, " . implode(", ", $monthColumns) . 
                          ") VALUES ('$monthId', $monthValues)";
        $conn->query($insertMonthSql);
    }

    $dayOfMonth = date('d');
    $monthCol = "p" . $dayOfMonth;
    $updateMonthSql = "UPDATE inverter_month_data SET `$monthCol` = $monthkwh WHERE id = '$monthId'";
    $conn->query($updateMonthSql);
}

//================ Year Data ====================
if (isset($dataArray['Month'])) {
    $yearkwh = floatval($dataArray['Month']);
    $year = date('y');
    $yearId = $serial . '_' . $year;

    $checkYearSql = "SELECT id FROM inverter_year_data WHERE id = '$yearId'";
    $yearResult = $conn->query($checkYearSql);

    if ($yearResult->num_rows === 0) {
        $yearColumns = [];
        for ($i = 1; $i <= 12; $i++) {
            $yearColumns[] = "p" . str_pad($i, 2, "0", STR_PAD_LEFT);
        }
        $yearValues = implode(",", array_fill(0, 12, 0));
        $insertYearSql = "INSERT INTO inverter_year_data (id, " . implode(", ", $yearColumns) . 
                         ") VALUES ('$yearId', $yearValues)";
        $conn->query($insertYearSql);
    }

    $monthNum = date('m');
    $yearCol = "p" . $monthNum;
    $updateYearSql = "UPDATE inverter_year_data SET `$yearCol` = $yearkwh WHERE id = '$yearId'";
    $conn->query($updateYearSql);
}

//================ Total Data ====================
if (isset($dataArray['Year'])) {
    $totalkwh = floatval($dataArray['Year']);
    $totalId = $serial;

    $checkTotalSql = "SELECT id FROM inverter_total_data WHERE id = '$totalId'";
    $totalResult = $conn->query($checkTotalSql);

    if ($totalResult->num_rows === 0) {
        $totalColumns = [];
        for ($i = 25; $i <= 75; $i++) {
            $totalColumns[] = "p$i";
        }
        $totalValues = implode(",", array_fill(0, count($totalColumns), 0));
        $insertTotalSql = "INSERT INTO inverter_total_data (id, " . implode(", ", $totalColumns) . 
                          ") VALUES ('$totalId', $totalValues)";
        $conn->query($insertTotalSql);
    }

    $updateTotalSql = "UPDATE inverter_total_data SET `p25` = $totalkwh WHERE id = '$totalId'";
    $conn->query($updateTotalSql);
}

//================ Customer Data ====================
$fields = [
    'Customer', 'Today', 'Month', 'Year', 'Total', 'Fault', 'Va', 'Ia', 'Ip', 'Vp', 'f', 'T', 'P',
    'Time', 'Date', 'Packet', 'model', 'phase', 'string', 'ManfDate', 'InstDate',
    'mainslowcut', 'mainshighcut', 'fhighcut', 'flowcut', 'islanddelay', 'restartdelay',
    'Addrl1', 'Addrl2', 'City', 'District', 'State', 'PIN', 'Phone', 'Email', 'Appuser',
    'Apppass', 'Protocol', 'Host', 'File'
];

$columns = ['Serial'];
$values = ["'$serial'"];
$setClauses = [];

foreach ($fields as $field) {
    if (isset($dataArray[$field])) {
        $value = $dataArray[$field];
        if ($field === 'Date' && preg_match('/^\d{2}\/\d{2}\/\d{2}$/', $value)) {
            [$dd, $mm, $yy] = explode('/', $value);
            $yyyy = intval($yy) < 50 ? "20$yy" : "19$yy";
            $value = "$yyyy-$mm-$dd";
        }
        $escapedValue = "'" . $conn->real_escape_string($value) . "'";
        $columns[] = "`$field`";
        $values[] = $escapedValue;
        $setClauses[] = "`$field` = $escapedValue";
    }
}

if (!empty($setClauses)) {
    $updateCustomerSQL = "
        INSERT INTO customer_data (" . implode(", ", $columns) . ")
        VALUES (" . implode(", ", $values) . ")
        ON DUPLICATE KEY UPDATE " . implode(", ", $setClauses);
    $conn->query($updateCustomerSQL);
}

//================= Echo Web Instructions ===================
$checkEcho = "SELECT echo FROM customer_data WHERE Serial = '$serial' AND echo IS NOT NULL AND echo != ''";
$res = $conn->query($checkEcho);

if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo $row['echo'];
    $conn->query("UPDATE customer_data SET echo = NULL WHERE Serial = '$serial'");
}

$conn->close();
?>
