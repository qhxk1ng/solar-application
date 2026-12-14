<?php
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/inverter_param_config.php';

$conn = getDbConnection();

//===========================================================================
echo "<p>Done</p>";		//for inverter updation

//echo "<p>mainshighcut=264</p>";
//Reset the lcd dispaly on inverter so that address etc of the Customer is sent 
//echo "<p>WEBRESET=1</p>";

/* Provision to update parameters on the system from web site*/
/*


echo "<p>today=1</p>";
echo "<p>cmonth=2</p>";
echo "<p>cyear=3</p>";
echo "<p>lastday=4</p>";
echo "<p>lastmonth=5</p>";
echo "<p>lastyear=6</p>";
echo "<p>total=7</p>";
*/
/*
echo "<p>STime=10:10:10</p>";
echo "<p>SDate=11:11:23</p>";
echo "<p>serial=101</p>";
echo "<p>phase=3</p>";
echo "<p>model=xyx</p>";
echo "<p>string=2</p>";
*/

/*
echo "<p>Name=Ram</p>";
echo "<p>Addrl1=Lanka</p>";
echo "<p>Addrl2=Goa</p>";
echo "<p>City=Chad</p>";
echo "<p>District=Nur</p>";
echo "<p>State=KL</p>";
echo "<p>PIN=100111</p>";
echo "<p>Phone=5555</p>";
echo "<p>Email=a1@d.com</p>";
echo "<p>Appuser=qw</p>";
echo "<p>Apppass=123</p>";
*/

/*
echo "<p>mainslowcut=190</p>";
echo "<p>mainshighcut=264</p>";
echo "<p>flowcut=49.3</p>";
echo "<p>fhighcut=51.3</p>";
echo "<p>islanddelay=23</p>";
echo "<p>restartdelay=63</p>";
echo "<p>InstDate=05/01/2023</p>";
echo "<p>ManfDate=05/02/2022</p>";
*/

date_default_timezone_set('Asia/Kolkata');
$c_date = date('d:m:y');
$c_time = date('H:i:s');
echo '<p>SDate='.$c_date.'</p>';
echo '<p>STime='.$c_time.'</p>';
//============================================================================


//Read posted data
$htmlContent = $_POST["name"];

// Remove the <br> tags and split the string by line
$lines = explode("<br>", $htmlContent);

// Initialize result array
$result = [];

foreach ($lines as $line) {
	// Skip empty lines or 'end'
	if (trim($line) === '' || trim($line) === 'end') {
		continue;
	}
	// Split key=value
	$parts = explode("=", $line, 2);
	if (count($parts) == 2) {
		$key = trim($parts[0]);
		$value = trim($parts[1]);
		$result[$key] = $value;
	}
}

// Convert array to JSON
$jsonData = json_encode($result, JSON_PRETTY_PRINT);
//=================================================================================
echo $jsonData;
// Decode JSON into PHP array
$dataArray = json_decode($jsonData, true);

echo $dataArray;
//add new serial automatically
// Check if decoding was successful and Serial is present

if (json_last_error() === JSON_ERROR_NONE && isset($dataArray['Serial'])) {
    $serial = $conn->real_escape_string($dataArray['Serial']);
    
    //-----------------------------------------------------------------------
    // Generate ID and create 288-zero row if needed
    $today = date('dmy');
    $id = $serial . '_' . $today;
    //$id = '0_101';

    $checkSql = "SELECT id FROM inverter_data_graph_day WHERE id = '$id'";
    $result = $conn->query($checkSql);

    if ($result->num_rows === 0) {
        $columns = [];
        for ($i = 0; $i < 288; $i++) {
            $minutes = $i * 5;
            $hh = str_pad(intdiv($minutes, 60), 2, "0", STR_PAD_LEFT);
            $mm = str_pad($minutes % 60, 2, "0", STR_PAD_LEFT);
            $columns[] = "p$hh$mm";  // generates p0000, p0005, ..., p2355
        }
    
        $zeroValues = implode(",", array_fill(0, 288, 0));
    
        $insertSql = "INSERT INTO inverter_data_graph_day (id, " . implode(", ", $columns) . 
                     ") VALUES ('$id', $zeroValues)";
    
        if (!$conn->query($insertSql)) {
            echo "Error creating zero-filled row: " . $conn->error;
        }
    }
    //-----------------------------------------------------------------------
    if (isset($dataArray['P'])) {
        $power = floatval($dataArray['P']);  // get the power value as float
    
        // Round current time down to the nearest 5-minute interval
        date_default_timezone_set('Asia/Kolkata');
        $now = time();
        $rounded = floor(date('i', $now) / 5) * 5;
        $hh = date('H', $now);
        $mm = str_pad($rounded, 2, '0', STR_PAD_LEFT);
        $column = "p" . $hh . $mm;  // e.g., p0930
    
        // Build update query
        $updateSql = "UPDATE inverter_data_graph_day SET `$column` = $power WHERE id = '$id'";
        
        if (!$conn->query($updateSql)) {
            echo "Error updating power: " . $conn->error;
        }
    }
    //================ Month-level data processing ====================

    if (isset($dataArray['Today'])) {
        $monthkwh = floatval($dataArray['Today']);  // daily production
    
        // Generate monthly ID like 0_0525
        $month = date('m');     // 2-digit month
        $year = date('y');      // 2-digit year
        $monthId = $serial . '_' . $month . $year;
    
        // Check if the row exists
        $checkMonthSql = "SELECT id FROM inverter_data_graph_month WHERE id = '$monthId'";
        $monthResult = $conn->query($checkMonthSql);
    
        if ($monthResult->num_rows === 0) {
            // Create p01 to p31 and fill with 0s
            $monthColumns = [];
            for ($i = 1; $i <= 31; $i++) {
                $monthColumns[] = "p" . str_pad($i, 2, "0", STR_PAD_LEFT);
            }
            $monthValues = implode(",", array_fill(0, 31, 0));
    
            $insertMonthSql = "INSERT INTO inverter_data_graph_month (id, " . implode(", ", $monthColumns) . 
                              ") VALUES ('$monthId', $monthValues)";
    
            if (!$conn->query($insertMonthSql)) {
                echo "Error creating month row: " . $conn->error;
            }
        }
    
        // Determine today's day number
        $dayOfMonth = date('d'); // 2-digit day (01-31)
        $monthCol = "p" . $dayOfMonth;
    
/*   
        // Update current day's production value
        $updateMonthSql = "UPDATE inverter_data_graph_month SET `$monthCol` = $monthkwh WHERE id = '$monthId'";
           
        if (!$conn->query($updateMonthSql)) {
            echo "Error updating month data: " . $conn->error;
        }
  */     

  
                   // Fetch existing value from the database
                   $selectSql = "SELECT `$monthCol` FROM inverter_data_graph_month WHERE id = '$monthId'";
                   $result = $conn->query($selectSql);
                   
                   if ($result && $result->num_rows > 0) {
                       $row = $result->fetch_assoc();
                       $existingValue = floatval($row[$monthCol]);
                   
                       // Only update if the new value is greater than the existing value
                       if ($monthkwh > $existingValue) {
                           $updateSql = "UPDATE inverter_data_graph_month SET `$monthCol` = $monthkwh WHERE id = '$monthId'";
                           $conn->query($updateSql);
                       } 
                       
                       if ($monthkwh < $existingValue){
                           echo "<p>today=$existingValue</p>";
                       }
                    }
  
        }

//================ Year-level data processing ====================

       if (isset($dataArray['Month'])) {
           $yearkwh = floatval($dataArray['Month']);  // monthly production
       
           // Generate yearly ID like 0_25
           $year = date('y');     // 2-digit year
           $yearId = $serial . '_' . $year;
       
           // Check if the row exists
           $checkYearSql = "SELECT id FROM inverter_data_graph_year WHERE id = '$yearId'";
           $yearResult = $conn->query($checkYearSql);
       
           if ($yearResult->num_rows === 0) {
               // Create p01 to p12 and fill with 0s
               $yearColumns = [];
               for ($i = 1; $i <= 12; $i++) {
                   $yearColumns[] = "p" . str_pad($i, 2, "0", STR_PAD_LEFT);
               }
               $yearValues = implode(",", array_fill(0, 12, 0));
       
               $insertYearSql = "INSERT INTO inverter_data_graph_year (id, " . implode(", ", $yearColumns) . 
                                ") VALUES ('$yearId', $yearValues)";
       
               if (!$conn->query($insertYearSql)) {
                   echo "Error creating year row: " . $conn->error;
               }
           }
       
           // Determine current month number
           $monthNum = date('m'); // 01 to 12
           $yearCol = "p" . $monthNum;
       
           // Update current month's production value
           $updateYearSql = "UPDATE inverter_data_graph_year SET `$yearCol` = $yearkwh WHERE id = '$yearId'";
       
           if (!$conn->query($updateYearSql)) {
               echo "Error updating year data: " . $conn->error;
           }
       }

//================ Total-level data processing ====================

        if (isset($dataArray['Year'])) {
            $totalkwh = floatval($dataArray['Year']);  // yearly total production
            $totalId = $serial;  // ID is just the serial
        
            // Check if row exists
            $checkTotalSql = "SELECT id FROM inverter_total_data WHERE id = '$totalId'";
            $totalResult = $conn->query($checkTotalSql);
        
            if ($totalResult->num_rows === 0) {
                // Create p25 to p75 and fill with 0s
                $totalColumns = [];
                for ($i = 15; $i <= 65; $i++) {
                    $totalColumns[] = "p$i";
                }
                $totalValues = implode(",", array_fill(0, count($totalColumns), 0));
        
                $insertTotalSql = "INSERT INTO inverter_total_data (id, " . implode(", ", $totalColumns) . 
                                  ") VALUES ('$totalId', $totalValues)";
        
                if (!$conn->query($insertTotalSql)) {
                    echo "Error creating total row: " . $conn->error;
                }
            }
        
            // Choose a column 
            $year = date('y'); 
            $targetColumn = 'p'.$year;
            
            
            $updateTotalSql = "UPDATE inverter_total_data SET `$targetColumn` = $totalkwh WHERE id = '$totalId'";
        
            if (!$conn->query($updateTotalSql)) {
                echo "Error updating total data: " . $conn->error;
            }
        }
    
// Try to get Appuser from customer_data based on Serial
if (!isset($dataArray['Appuser']) && isset($dataArray['Serial'])) {
    $serialEscaped = $conn->real_escape_string($dataArray['Serial']);
    $resultApp = $conn->query("SELECT Appuser FROM customer_data WHERE Serial = '$serialEscaped' LIMIT 1");

    if ($resultApp && $resultApp->num_rows > 0) {
        $rowApp = $resultApp->fetch_assoc();
        $dataArray['Appuser'] = $rowApp['Appuser'];
        $jsonData = json_encode($dataArray, JSON_PRETTY_PRINT); // update JSON with Appuser
    }
}

       $jsonStr = $conn->real_escape_string($jsonData);

       // Insert or update the row based on Serial number
       $sql = "
           INSERT INTO inverter_data (serial, data) 
           VALUES ('$serial', '$jsonStr')
           ON DUPLICATE KEY UPDATE data = '$jsonStr'
       ";
   
       if ($conn->query($sql) === TRUE) {
           //echo "Data for Serial $serial saved successfully.";
       } else {
           echo "Error: " . $conn->error;
       }

 } 
 else {
    echo "Invalid JSON or missing Serial key.";
 }

// =================== Update customer_data table ===================
if (isset($dataArray['Serial'])) {
    $serial = $conn->real_escape_string($dataArray['Serial']);

    // Telemetry & Technical operational fields (safe to update from microcontroller)
    $telemetryFields = [
        'Today', 'Month', 'Year', 'Total', 'Fault', 'Va', 'Ia', 'Ip', 'Vp', 'f', 'T', 'P',
        'Time', 'Date', 'Packet', 'model', 'phase', 'string', 'ManfDate', 'InstDate',
        'mainslowcut', 'mainshighcut', 'fhighcut', 'flowcut', 'islanddelay', 'restartdelay',
        'Protocol', 'Host', 'File'
    ];

    $columns = ['Serial'];
    $values = ["'$serial'"];
    $setClauses = [];

    foreach ($telemetryFields as $field) {
        if (isset($dataArray[$field])) {
            $val = $dataArray[$field];
            if ($field === 'Date' && preg_match('/^\d{2}\/\d{2}\/\d{2}$/', $val)) {
                [$dd, $mm, $yy] = explode('/', $val);
                $yyyy = intval($yy) < 50 ? "20$yy" : "19$yy";
                $val = "$yyyy-$mm-$dd";
            }
            $esc = "'" . $conn->real_escape_string($val) . "'";
            $columns[] = "`$field`";
            $values[] = $esc;
            $setClauses[] = "`$field` = $esc";
        }
    }

    // Also extract cuts from echo if echo is passed in dataArray or raw payload
    $searchForCuts = ($dataArray['echo'] ?? '') . ' ' . ($htmlContent ?? '');
    $cutKeys = ['mainslowcut', 'mainshighcut', 'flowcut', 'fhighcut', 'restartdelay', 'islanddelay'];
    foreach ($cutKeys as $ck) {
        if (!isset($dataArray[$ck]) && preg_match('/' . $ck . '\s*[:=]\s*([0-9\.]+)/i', $searchForCuts, $m)) {
            $val = $m[1];
            $esc = "'" . $conn->real_escape_string($val) . "'";
            $columns[] = "`$ck`";
            $values[] = $esc;
            $setClauses[] = "`$ck` = $esc";
        }
    }

    // Check existing server-side customer ownership
    $checkOwner = $conn->query("SELECT Phone, Customer, Appuser, Email, Addrl1, City, State FROM customer_data WHERE Serial = '$serial' LIMIT 1");
    $hasExistingRow = ($checkOwner && $checkOwner->num_rows > 0);
    $existingRow = $hasExistingRow ? $checkOwner->fetch_assoc() : null;

    // Strictly ignore any Customer / Plant names from microcontroller payload
    // All account ownership and names are server-authoritative and managed via App / Cloud Database

    if (!empty($setClauses)) {
        $updateCustomerSQL = "
            INSERT INTO customer_data (" . implode(", ", $columns) . ")
            VALUES (" . implode(", ", $values) . ")
            ON DUPLICATE KEY UPDATE " . implode(", ", $setClauses);

        if (!$conn->query($updateCustomerSQL)) {
            echo "Error updating customer_data: " . $conn->error;
        }
    }

    // ── SYNC TO inverter_data_now TABLE (Used by Mobile App & API) ──
    $pSerial   = $serial;
    $pModel    = isset($dataArray['model']) ? "'" . $conn->real_escape_string($dataArray['model']) . "'" : "NULL";
    $pPower    = isset($dataArray['P'])     ? floatval($dataArray['P'])     : "NULL";
    $pToday    = isset($dataArray['Today']) ? floatval($dataArray['Today']) : "NULL";
    $pMonth    = isset($dataArray['Month']) ? floatval($dataArray['Month']) : "NULL";
    $pYear     = isset($dataArray['Year'])  ? floatval($dataArray['Year'])  : "NULL";
    $pTotal    = isset($dataArray['Total']) ? floatval($dataArray['Total']) : "NULL";
    $pFault    = isset($dataArray['Fault']) ? "'" . $conn->real_escape_string($dataArray['Fault']) . "'" : "NULL";
    $pVa       = isset($dataArray['Va'])    ? floatval($dataArray['Va'])    : "NULL";
    $pIa       = isset($dataArray['Ia'])    ? floatval($dataArray['Ia'])    : "NULL";
    $pVp       = isset($dataArray['Vp'])    ? floatval($dataArray['Vp'])    : "NULL";
    $pIp       = isset($dataArray['Ip'])    ? floatval($dataArray['Ip'])    : "NULL";
    $pFreq     = isset($dataArray['f'])     ? floatval($dataArray['f'])     : "NULL";
    $pTemp     = isset($dataArray['T'])     ? floatval($dataArray['T'])     : "NULL";

    // Inherit Phone, Customer, Dealer from customer_data (server-authoritative)
    $srvPhone  = !empty($existingRow['Phone']) ? "'" . $conn->real_escape_string($existingRow['Phone']) . "'" : "NULL";
    $srvCust   = !empty($existingRow['Customer']) ? "'" . $conn->real_escape_string($existingRow['Customer']) . "'" : "NULL";
    $srvDealer = !empty($existingRow['Appuser']) ? "'" . $conn->real_escape_string($existingRow['Appuser']) . "'" : "NULL";

    date_default_timezone_set('Asia/Kolkata');
    $pDate     = isset($dataArray['Date']) ? "'" . $conn->real_escape_string($dataArray['Date']) . "'" : "'" . date('Y-m-d') . "'";
    $pTime     = isset($dataArray['Time']) ? "'" . $conn->real_escape_string($dataArray['Time']) . "'" : "'" . date('H:i:s') . "'";

    $sqlNowSync = "
        INSERT INTO inverter_data_now (serial, customer, model, power, today, month, year, total, fault, time, date, phone, dealercode, vgrid, igrid, vpanel, ipanel, freq, temp)
        VALUES ('$pSerial', $srvCust, $pModel, $pPower, $pToday, $pMonth, $pYear, $pTotal, $pFault, $pTime, $pDate, $srvPhone, $srvDealer, $pVa, $pIa, $pVp, $pIp, $pFreq, $pTemp)
        ON DUPLICATE KEY UPDATE 
            power = IF($pPower IS NOT NULL, $pPower, power),
            today = IF($pToday IS NOT NULL, $pToday, today),
            month = IF($pMonth IS NOT NULL, $pMonth, month),
            year = IF($pYear IS NOT NULL, $pYear, year),
            total = IF($pTotal IS NOT NULL, $pTotal, total),
            fault = IF($pFault IS NOT NULL, $pFault, fault),
            vgrid = IF($pVa IS NOT NULL, $pVa, vgrid),
            igrid = IF($pIa IS NOT NULL, $pIa, igrid),
            vpanel = IF($pVp IS NOT NULL, $pVp, vpanel),
            ipanel = IF($pIp IS NOT NULL, $pIp, ipanel),
            freq = IF($pFreq IS NOT NULL, $pFreq, freq),
            temp = IF($pTemp IS NOT NULL, $pTemp, temp),
            dealercode = IF($srvDealer IS NOT NULL AND $srvDealer != 'NULL', $srvDealer, dealercode),
            phone = IF($srvPhone IS NOT NULL AND $srvPhone != 'NULL', $srvPhone, phone),
            customer = IF($srvCust IS NOT NULL AND $srvCust != 'NULL', $srvCust, customer),
            time = $pTime,
            date = $pDate,
            last_update = NOW()
    ";
    $conn->query($sqlNowSync);

    // Record time-series snapshot (power in W -> kW) & any microcontroller parameter reply
    recordInverterTelemetryHistory(
        $conn,
        $serial,
        isset($dataArray['P']) && is_numeric($dataArray['P']) ? floatval($dataArray['P']) / 1000.0 : null,
        isset($dataArray['Today']) && is_numeric($dataArray['Today']) ? floatval($dataArray['Today']) : null,
        isset($dataArray['Va']) && is_numeric($dataArray['Va']) ? floatval($dataArray['Va']) : null,
        isset($dataArray['Ia']) && is_numeric($dataArray['Ia']) ? floatval($dataArray['Ia']) : null,
        isset($dataArray['Vp']) && is_numeric($dataArray['Vp']) ? floatval($dataArray['Vp']) : null,
        isset($dataArray['Ip']) && is_numeric($dataArray['Ip']) ? floatval($dataArray['Ip']) : null,
        isset($dataArray['f']) && is_numeric($dataArray['f']) ? floatval($dataArray['f']) : null,
        isset($dataArray['T']) && is_numeric($dataArray['T']) ? floatval($dataArray['T']) : null
    );

    $paramReport = extractMicrocontrollerParamReport($dataArray, '');
    if (!empty($paramReport['params'])) {
        processMicrocontrollerParamReport($conn, $serial, $paramReport['params'], $paramReport['cmd_id']);
    }
}

// =================== Echo web instructions if available ===================
if (!empty($serial)) {
    $toSend = popNextQueuedParamCommand($conn, $serial);

    if (empty($toSend)) {
        $checkEcho = "SELECT echo FROM customer_data WHERE Serial = '$serial' AND echo IS NOT NULL AND echo != ''";
        $res = $conn->query($checkEcho);

        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $toSend = $row['echo'];
            $conn->query("UPDATE customer_data SET echo = NULL WHERE Serial = '$serial'");
        }
    }

    if (empty($toSend)) {
        $checkToInv = "SELECT toinverter FROM inverter_data_now WHERE serial = '$serial' AND toinverter IS NOT NULL AND toinverter != ''";
        $res2 = $conn->query($checkToInv);
        if ($res2 && $res2->num_rows > 0) {
            $row2 = $res2->fetch_assoc();
            $toSend = $row2['toinverter'];
            $conn->query("UPDATE inverter_data_now SET toinverter = '' WHERE serial = '$serial'");
        }
    }

    if (!empty($toSend)) {
        echo $toSend;
    }
}


$conn->close();
?>
