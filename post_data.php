<?php
// --- START DEBUGGING ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$log_file = 'supabase_debug.log';
file_put_contents($log_file, "--- Script Accessed: " . date('Y-m-d H:i:s') . " ---\n", FILE_APPEND);
file_put_contents($log_file, "POST Data: " . print_r($_POST, true) . "\n", FILE_APPEND);
// --- END DEBUGGING ---

// Supabase Configuration
$supabaseUrl = "https://vouatuihilcfcpqcxyqo.supabase.co";

// Supabase Configuration
$supabaseUrl = "https://vouatuihilcfcpqcxyqo.supabase.co";
$supabaseKey = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZvdWF0dWloaWxjZmNwcWN4eXFvIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NDU2Njg0NzcsImV4cCI6MjA2MTI0NDQ3N30.D0G5n3tqHcvjwiEvJ3hAXu3LYXmz-poU96SHcwr1Gl4"; 

// Set timezone
date_default_timezone_set('Asia/Kolkata'); [cite: 1]

// Current date and time
$c_date = date('d:m:y'); [cite: 1]
$c_time = date('H:i:s'); [cite: 1]

echo '<p>SDate=' . $c_date . '</p>'; [cite: 1]
echo '<p>STime=' . $c_time . '</p>'; [cite: 1]

// Function to make cURL requests to Supabase
function makeSupabaseRequest($url, $method, $data = [], $apiKey) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'apikey: ' . $apiKey,
        'Authorization: Bearer ' . $apiKey
    ]);
    if ($method !== 'GET' && !empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        return ['error' => 'cURL error: ' . curl_error($ch)];
    }

    $responseData = json_decode($response, true);
    if ($httpCode >= 400) {
        return ['error' => 'Supabase API error: ' . ($responseData['message'] ?? $response), 'status' => $httpCode];
    }

    return $responseData;
}

// Read posted data
$htmlContent = $_POST["name"]; [cite: 2]

// Remove the <br> tags and split the string by line
$lines = explode("<br>", $htmlContent); [cite: 2]

// Initialize result array
$result = []; [cite: 2]

foreach ($lines as $line) { [cite: 2]
    // Skip empty lines or 'end'
    if (trim($line) === '' || trim($line) === 'end') { [cite: 2]
        continue; [cite: 2]
    }

    // Split key=value
    $parts = explode("=", $line, 2); [cite: 2]
    if (count($parts) == 2) { [cite: 2]
        $key = trim($parts[0]); [cite: 2]
        $value = trim($parts[1]); [cite: 2]
        $result[$key] = $value; [cite: 2]
    }
}

// Convert array to JSON
$jsonData = json_encode($result, JSON_PRETTY_PRINT); [cite: 2]

// Decode JSON into PHP array
$dataArray = json_decode($jsonData, true); [cite: 2]

// Check if decoding was successful and Serial is present
if (json_last_error() === JSON_ERROR_NONE && isset($dataArray['Serial'])) { [cite: 2]
    $serial = $dataArray['Serial']; [cite: 2]

    // === Day-level data processing (inverter_day_data) ===
    if (isset($dataArray['P'])) { [cite: 3]
        $power = floatval($dataArray['P']); [cite: 3]

        // Round current time down to the nearest 5-minute interval
        $now = time(); [cite: 3]
        $rounded = floor(date('i', $now) / 5) * 5; [cite: 3]
        $hh = date('H', $now); [cite: 3]
        $mm = str_pad($rounded, 2, '0', STR_PAD_LEFT); [cite: 3]
        $column = "p" . $hh . $mm; // e.g., p0930 [cite: 3]

        $today = date('dmy'); [cite: 2]
        $id = $serial . $today; [cite: 2]

        // Check if row exists in inverter_day_data
        $checkUrl = "$supabaseUrl/rest/v1/inverter_day_data?id=eq.$id&select=id";
        $checkResult = makeSupabaseRequest($checkUrl, 'GET', [], $supabaseKey);

        if (empty($checkResult)) {
            // Create 288-zero row if needed
            $initialData = ['id' => $id];
            for ($i = 0; $i < 288; $i++) { [cite: 3]
                $minutes = $i * 5; [cite: 3]
                $hh_col = str_pad(intdiv($minutes, 60), 2, "0", STR_PAD_LEFT); [cite: 3]
                $mm_col = str_pad($minutes % 60, 2, "0", STR_PAD_LEFT); [cite: 3]
                $initialData["p" . $hh_col . $mm_col] = 0; // generates p0000, p0005, ..., p2355 [cite: 3]
            }

            $insertUrl = "$supabaseUrl/rest/v1/inverter_day_data";
            $insertResult = makeSupabaseRequest($insertUrl, 'POST', $initialData, $supabaseKey);
            if (isset($insertResult['error'])) {
                echo "Error creating zero-filled row for day data: " . $insertResult['error'];
            }
        }

        // Update power value for the specific column
        $updateData = [$column => $power];
        $updateUrl = "$supabaseUrl/rest/v1/inverter_day_data?id=eq.$id";
        $updateResult = makeSupabaseRequest($updateUrl, 'PATCH', $updateData, $supabaseKey);
        if (isset($updateResult['error'])) {
            echo "Error updating day power data: " . $updateResult['error'];
        }
    }

    // === Month-level data processing (inverter_month_data) ===
    if (isset($dataArray['Today'])) { [cite: 3]
        $monthkwh = floatval($dataArray['Today']); [cite: 3] // daily production

        // Generate monthly ID like 0_0525
        $month = date('m'); [cite: 3] // 2-digit month
        $year = date('y'); [cite: 3] // 2-digit year
        $monthId = $serial . '' . $month . $year; [cite: 3]

        // Check if the row exists
        $checkUrl = "$supabaseUrl/rest/v1/inverter_month_data?id=eq.$monthId&select=id";
        $checkResult = makeSupabaseRequest($checkUrl, 'GET', [], $supabaseKey);

        if (empty($checkResult)) { [cite: 3]
            // Create p01 to p31 and fill with 0s
            $initialData = ['id' => $monthId];
            for ($i = 1; $i <= 31; $i++) { [cite: 3]
                $initialData["p" . str_pad($i, 2, "0", STR_PAD_LEFT)] = 0; [cite: 3]
            }
            $insertUrl = "$supabaseUrl/rest/v1/inverter_month_data";
            $insertResult = makeSupabaseRequest($insertUrl, 'POST', $initialData, $supabaseKey);
            if (isset($insertResult['error'])) {
                echo "Error creating month row: " . $insertResult['error'];
            }
        }

        // Determine today's day number
        $dayOfMonth = date('d'); [cite: 4] // 2-digit day (01-31)
        $monthCol = "p" . $dayOfMonth; [cite: 4]

        // Update current day's production value
        $updateData = [$monthCol => $monthkwh];
        $updateUrl = "$supabaseUrl/rest/v1/inverter_month_data?id=eq.$monthId";
        $updateResult = makeSupabaseRequest($updateUrl, 'PATCH', $updateData, $supabaseKey);
        if (isset($updateResult['error'])) {
            echo "Error updating month data: " . $updateResult['error'];
        }
    }

    // === Year-level data processing (inverter_year_data) ===
    if (isset($dataArray['Month'])) { [cite: 4]
        $yearkwh = floatval($dataArray['Month']); [cite: 4] // monthly production

        // Generate yearly ID like 0_25
        $year = date('y'); [cite: 4] // 2-digit year
        $yearId = $serial . '' . $year; [cite: 4]

        // Check if the row exists
        $checkUrl = "$supabaseUrl/rest/v1/inverter_year_data?id=eq.$yearId&select=id";
        $checkResult = makeSupabaseRequest($checkUrl, 'GET', [], $supabaseKey);

        if (empty($checkResult)) { [cite: 4]
            // Create p01 to p12 and fill with 0s
            $initialData = ['id' => $yearId];
            for ($i = 1; $i <= 12; $i++) { [cite: 4]
                $initialData["p" . str_pad($i, 2, "0", STR_PAD_LEFT)] = 0; [cite: 4]
            }
            $insertUrl = "$supabaseUrl/rest/v1/inverter_year_data";
            $insertResult = makeSupabaseRequest($insertUrl, 'POST', $initialData, $supabaseKey);
            if (isset($insertResult['error'])) {
                echo "Error creating year row: " . $insertResult['error'];
            }
        }

        // Determine current month number
        $monthNum = date('m'); [cite: 4] // 01 to 12
        $yearCol = "p" . $monthNum; [cite: 4]

        // Update current month's production value
        $updateData = [$yearCol => $yearkwh];
        $updateUrl = "$supabaseUrl/rest/v1/inverter_year_data?id=eq.$yearId";
        $updateResult = makeSupabaseRequest($updateUrl, 'PATCH', $updateData, $supabaseKey);
        if (isset($updateResult['error'])) {
            echo "Error updating year data: " . $updateResult['error'];
        }
    }

    // === Total-level data processing (inverter_total_data) ===
    if (isset($dataArray['Year'])) { [cite: 5]
        $totalkwh = floatval($dataArray['Year']); [cite: 5] // yearly total production
        $totalId = $serial; [cite: 5] // ID is just the serial

        // Check if row exists
        $checkUrl = "$supabaseUrl/rest/v1/inverter_total_data?id=eq.$totalId&select=id";
        $checkResult = makeSupabaseRequest($checkUrl, 'GET', [], $supabaseKey);

        if (empty($checkResult)) { [cite: 5]
            // Create p25 to p75 and fill with 0s (assuming these columns represent something like years)
            $totalColumns = []; [cite: 5]
            $initialData = ['id' => $totalId];
            for ($i = 25; $i <= 75; $i++) { [cite: 5]
                $initialData["p" . $i] = 0; [cite: 5]
            }
            $insertUrl = "$supabaseUrl/rest/v1/inverter_total_data";
            $insertResult = makeSupabaseRequest($insertUrl, 'POST', $initialData, $supabaseKey);
            if (isset($insertResult['error'])) {
                echo "Error creating total row: " . $insertResult['error'];
            }
        }

        // Choose a column to update, here p25 as an example
        $targetColumn = "p25"; [cite: 5]
        $updateData = [$targetColumn => $totalkwh];
        $updateUrl = "$supabaseUrl/rest/v1/inverter_total_data?id=eq.$totalId";
        $updateResult = makeSupabaseRequest($updateUrl, 'PATCH', $updateData, $supabaseKey);
        if (isset($updateResult['error'])) {
            echo "Error updating total data: " . $updateResult['error'];
        }
    }

    // === Update inverter_data table (for raw JSON data) ===
    $inverterData = ['serial' => $serial, 'data' => json_encode($dataArray)];

    // Check if row exists for inverter_data
    $checkUrl = "$supabaseUrl/rest/v1/inverter_data?serial=eq.$serial&select=serial";
    $checkResult = makeSupabaseRequest($checkUrl, 'GET', [], $supabaseKey);

    if (empty($checkResult)) {
        // Insert new row
        $insertUrl = "$supabaseUrl/rest/v1/inverter_data";
        $insertResult = makeSupabaseRequest($insertUrl, 'POST', $inverterData, $supabaseKey);
        if (isset($insertResult['error'])) {
            echo "Error inserting inverter data: " . $insertResult['error'];
        } else {
            //echo "Data for Serial $serial saved successfully."; [cite: 5]
        }
    } else {
        // Update existing row
        $updateUrl = "$supabaseUrl/rest/v1/inverter_data?serial=eq.$serial";
        $updateResult = makeSupabaseRequest($updateUrl, 'PATCH', $inverterData, $supabaseKey);
        if (isset($updateResult['error'])) {
            echo "Error updating inverter data: " . $updateResult['error'];
        } else {
            //echo "Data for Serial $serial saved successfully."; [cite: 5]
        }
    }

    // === Update customer_data table ===
    if (isset($dataArray['Serial'])) { [cite: 5]
        $customerSerial = $dataArray['Serial']; [cite: 6]
        $customerUpdateData = ['Serial' => $customerSerial];
        $fields = [
            'Customer', 'Today', 'Month', 'Year', 'Total', 'Fault', 'Va', 'Ia', 'Ip', 'Vp',
            'f', 'T', 'P', 'Time', 'Date', 'Packet', 'model', 'phase', 'string', 'ManfDate', 'InstDate',
            'mainslowcut', 'mainshighcut', 'fhighcut', 'flowcut', 'islanddelay',
            'restartdelay', 'Addrl1', 'Addr12', 'City', 'District', 'State', 'PIN', 'Phone', 'Email',
            'Appuser', 'Apppass', 'Protocol', 'Host', 'File'
        ]; [cite: 6]

        foreach ($fields as $field) { [cite: 6]
            if (isset($dataArray[$field])) { [cite: 6]
                $value = $dataArray[$field]; [cite: 6]
                // Convert only the 'Date' field from dd/mm/yy to yyyy-mm-dd
                if ($field === 'Date' && preg_match('/^\d{2}\/\d{2}\/\d{2}$/', $value)) { [cite: 6]
                    list($dd, $mm, $yy) = explode('/', $value); [cite: 6]
                    $yyyy = intval($yy) < 50 ? "20$yy" : "19$yy"; [cite: 6] // Convert to full year
                    $value = "$yyyy-$mm-$dd"; [cite: 6]
                }
                $customerUpdateData[$field] = $value;
            }
        }

        if (!empty($customerUpdateData)) {
            // Supabase handles UPSERT directly by including the primary key in the payload for PATCH requests
            // and relying on the 'on_conflict' header for POST if the table is set up for it.
            // For simplicity, we'll try a PATCH (update) first, and if it fails (e.g., row doesn't exist), then a POST (insert).

            $updateCustomerUrl = "$supabaseUrl/rest/v1/customer_data?Serial=eq.$customerSerial";
            $updateCustomerResult = makeSupabaseRequest($updateCustomerUrl, 'PATCH', $customerUpdateData, $supabaseKey);

            if (isset($updateCustomerResult['error'])) {
                // If update failed (e.g., row not found, which Supabase PATCH returns 404 for when no rows match filter), try inserting
                if ($updateCustomerResult['status'] == 404 || strpos($updateCustomerResult['error'], 'No rows found') !== false) {
                    $insertCustomerUrl = "$supabaseUrl/rest/v1/customer_data";
                    $insertCustomerResult = makeSupabaseRequest($insertCustomerUrl, 'POST', $customerUpdateData, $supabaseKey);
                    if (isset($insertCustomerResult['error'])) {
                        echo "Error inserting customer_data: " . $insertCustomerResult['error'];
                    }
                } else {
                    echo "Error updating customer_data: " . $updateCustomerResult['error'];
                }
            }
        }
    }

} else { [cite: 5]
    echo "Invalid JSON or missing Serial key."; [cite: 5]
}

echo "<p>Done</p>"; [cite: 1] // Output "Done" as in the original script [cite: 1]

?>
