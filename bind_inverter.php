<?php
// bind_inverter.php — Cloud-authoritative Inverter Binding Endpoint
// Binds an Inverter Serial Number to a User's Phone Number in the SQL Database.
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

error_reporting(0);
ini_set('display_errors', 0);

$servername = "192.168.1.10";
$dbuser     = "admin";
$dbpass     = "zeroday3259";
$dbname     = "dbsolar";

try {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!$data || !is_array($data)) $data = $_REQUEST;

    $serial       = trim((string)($data['serial'] ?? $data['Serial'] ?? $data['serial_number'] ?? ''));
    $phone        = trim((string)($data['phone'] ?? $data['Phone'] ?? $data['mobile'] ?? ''));
    $customerName = isset($data['customer_name']) ? trim((string)$data['customer_name']) : (isset($data['user_name']) ? trim((string)$data['user_name']) : (isset($data['owner_name']) ? trim((string)$data['owner_name']) : ''));
    $plantName    = isset($data['plant_name']) ? trim((string)$data['plant_name']) : (isset($data['site_name']) ? trim((string)$data['site_name']) : '');
    $deviceName   = isset($data['device_name']) ? trim((string)$data['device_name']) : (isset($data['inverter_name']) ? trim((string)$data['inverter_name']) : (isset($data['Customer']) ? trim((string)$data['Customer']) : ''));
    $capacity     = isset($data['capacity']) ? trim((string)$data['capacity']) : (isset($data['model']) ? trim((string)$data['model']) : '');
    $dealerCode   = isset($data['dealer_code']) ? trim((string)$data['dealer_code']) : (isset($data['Appuser']) ? trim((string)$data['Appuser']) : (isset($data['installer_code']) ? trim((string)$data['installer_code']) : ''));
    $email        = isset($data['email']) ? trim((string)$data['email']) : (isset($data['Email']) ? trim((string)$data['Email']) : '');
    $address      = isset($data['address']) ? trim((string)$data['address']) : (isset($data['Addrl1']) ? trim((string)$data['Addrl1']) : '');
    $city         = isset($data['city']) ? trim((string)$data['city']) : (isset($data['City']) ? trim((string)$data['City']) : '');
    $district     = isset($data['district']) ? trim((string)$data['district']) : (isset($data['District']) ? trim((string)$data['District']) : '');
    $state        = isset($data['state']) ? trim((string)$data['state']) : (isset($data['State']) ? trim((string)$data['State']) : '');
    $pin          = isset($data['pin']) ? trim((string)$data['pin']) : (isset($data['PIN']) ? trim((string)$data['PIN']) : (isset($data['pincode']) ? trim((string)$data['pincode']) : ''));

    if (empty($serial) || empty($phone)) {
        echo json_encode([
            'success' => false,
            'message' => 'Serial number and Phone number are required'
        ]);
        exit;
    }

    @mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($servername, $dbuser, $dbpass, $dbname);
    if ($conn->connect_error) {
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $conn->connect_error
        ]);
        exit;
    }
    $conn->set_charset('utf8mb4');

    $cleanPhone = preg_replace('/\D/', '', $phone);
    $raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
    $variants = array_values(array_unique([
        (string)$phone,
        $cleanPhone,
        $raw10,
        '+91' . $raw10,
        '91' . $raw10,
        '0' . $raw10,
    ]));
    $vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
    $phoneInSql = implode(',', $vEscaped);

    $sEsc    = $conn->real_escape_string($serial);
    $pEsc    = $conn->real_escape_string($raw10);
    $custEsc = $conn->real_escape_string($customerName);
    $plantEsc= $conn->real_escape_string($plantName);
    $devEsc  = $conn->real_escape_string($deviceName);
    $capEsc  = $conn->real_escape_string($capacity);
    $dEsc    = $conn->real_escape_string($dealerCode);
    $eEsc    = $conn->real_escape_string($email);
    $aEsc    = $conn->real_escape_string($address);
    $ciEsc   = $conn->real_escape_string($city);
    $diEsc   = $conn->real_escape_string($district);
    $stEsc   = $conn->real_escape_string($state);
    $piEsc   = $conn->real_escape_string($pin);

    $initialDev   = !empty($devEsc) ? $devEsc : "Inverter $sEsc";
    $initialPlant = !empty($plantEsc) ? $plantEsc : "All Solar Plants";
    $initialCap   = !empty($capEsc) ? $capEsc : "3.3";

    // Ensure given_name column exists (safe auto-migration)
    // Check if column already exists before trying ALTER TABLE
    $colCheck = $conn->query("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_data' AND COLUMN_NAME = 'given_name' LIMIT 1");
    $givenNameColExists = ($colCheck && $colCheck->num_rows > 0);
    if (!$givenNameColExists) {
        $alterResult = @$conn->query("ALTER TABLE customer_data ADD COLUMN given_name VARCHAR(100) DEFAULT NULL");
        $givenNameColExists = ($alterResult === true);
    }

    $conn->begin_transaction();

    // 1. Upsert customer_data table:
    //    Customer   = device display name (can be changed by both customer & installer)
    //    Addrl2     = plant/site name header
    //    model      = capacity in kW
    //    given_name = original installer-assigned name (only set once; never overwritten by customer)
    if ($givenNameColExists) {
        $sql1 = "INSERT INTO customer_data (Serial, Phone, Customer, Addrl2, model, Appuser, Email, Addrl1, City, District, State, PIN, given_name)
                 VALUES ('$sEsc', '$pEsc', '$initialDev', '$initialPlant', '$initialCap', '$dEsc', '$eEsc', '$aEsc', '$ciEsc', '$diEsc', '$stEsc', '$piEsc', '$initialDev')
                 ON DUPLICATE KEY UPDATE 
                    Phone    = IF('$pEsc' != '', '$pEsc', Phone),
                    Customer = IF('$devEsc' != '', '$devEsc', Customer),
                    Addrl2   = IF('$plantEsc' != '', '$plantEsc', Addrl2),
                    model    = IF('$capEsc' != '', '$capEsc', model),
                    Appuser  = IF('$dEsc' != '', '$dEsc', Appuser),
                    Email    = IF('$eEsc' != '', '$eEsc', Email),
                    Addrl1   = IF('$aEsc' != '', '$aEsc', Addrl1),
                    City     = IF('$ciEsc' != '', '$ciEsc', City),
                    District = IF('$diEsc' != '', '$diEsc', District),
                    State    = IF('$stEsc' != '', '$stEsc', State),
                    PIN      = IF('$piEsc' != '', '$piEsc', PIN),
                    given_name = IF(given_name IS NULL OR given_name = '', '$initialDev', given_name)";
    } else {
        // Fallback: column not available, insert without given_name
        $sql1 = "INSERT INTO customer_data (Serial, Phone, Customer, Addrl2, model, Appuser, Email, Addrl1, City, District, State, PIN)
                 VALUES ('$sEsc', '$pEsc', '$initialDev', '$initialPlant', '$initialCap', '$dEsc', '$eEsc', '$aEsc', '$ciEsc', '$diEsc', '$stEsc', '$piEsc')
                 ON DUPLICATE KEY UPDATE 
                    Phone    = IF('$pEsc' != '', '$pEsc', Phone),
                    Customer = IF('$devEsc' != '', '$devEsc', Customer),
                    Addrl2   = IF('$plantEsc' != '', '$plantEsc', Addrl2),
                    model    = IF('$capEsc' != '', '$capEsc', model),
                    Appuser  = IF('$dEsc' != '', '$dEsc', Appuser),
                    Email    = IF('$eEsc' != '', '$eEsc', Email),
                    Addrl1   = IF('$aEsc' != '', '$aEsc', Addrl1),
                    City     = IF('$ciEsc' != '', '$ciEsc', City),
                    District = IF('$diEsc' != '', '$diEsc', District),
                    State    = IF('$stEsc' != '', '$stEsc', State),
                    PIN      = IF('$piEsc' != '', '$piEsc', PIN)";
    }
    $conn->query($sql1);

    // 2. Update existing telemetry record metadata if it exists
    $sql2 = "UPDATE inverter_data_now 
             SET phone = IF('$pEsc' != '', '$pEsc', phone), 
                 customer = IF('$devEsc' != '', '$devEsc', customer), 
                 dealercode = IF('$dEsc' != '', '$dEsc', dealercode),
                 model = IF('$capEsc' != '', '$capEsc', model)
             WHERE serial = '$sEsc'";
    $conn->query($sql2);

    // 3. Update users table with serial and customer name if provided
    $usrUpdates = ["serial = '$sEsc'"];
    if (!empty($custEsc)) {
        $usrUpdates[] = "username = '$custEsc'";
    }
    $sql3 = "UPDATE users SET " . implode(', ', $usrUpdates) . " WHERE phone IN ($phoneInSql) OR username IN ($phoneInSql)";
    $conn->query($sql3);

    $conn->commit();

    echo json_encode([
        'success'      => true,
        'message'      => "Inverter $serial successfully bound to phone $raw10",
        'serial'       => $serial,
        'phone'        => $raw10,
        'customer'     => $plantName,
        'dealer_code'  => $dealerCode,
    ]);

    $conn->close();

} catch (Exception $e) {
    if (isset($conn) && $conn) $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error binding inverter: ' . $e->getMessage()
    ]);
}
?>
