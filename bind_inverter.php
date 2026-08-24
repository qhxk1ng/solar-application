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

    $serial      = trim((string)($data['serial'] ?? $data['Serial'] ?? $data['serial_number'] ?? ''));
    $phone       = trim((string)($data['phone'] ?? $data['Phone'] ?? $data['mobile'] ?? ''));
    $plantName   = trim((string)($data['plant_name'] ?? 'Solar Plant'));
    $deviceName  = trim((string)($data['device_name'] ?? $data['customer_name'] ?? $data['Customer'] ?? ''));
    if (empty($deviceName)) {
        $deviceName = $plantName;
    }
    $dealerCode  = trim((string)($data['dealer_code'] ?? $data['Appuser'] ?? $data['installer_code'] ?? ''));
    $email       = trim((string)($data['email'] ?? $data['Email'] ?? ''));
    $address     = trim((string)($data['address'] ?? $data['Addrl1'] ?? ''));
    $city        = trim((string)($data['city'] ?? $data['City'] ?? ''));
    $district    = trim((string)($data['district'] ?? $data['District'] ?? ''));
    $state       = trim((string)($data['state'] ?? $data['State'] ?? ''));
    $pin         = trim((string)($data['pin'] ?? $data['PIN'] ?? $data['pincode'] ?? ''));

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
    $plantEsc= $conn->real_escape_string($plantName);
    $devEsc  = $conn->real_escape_string($deviceName);
    $dEsc    = $conn->real_escape_string($dealerCode);
    $eEsc    = $conn->real_escape_string($email);
    $aEsc    = $conn->real_escape_string($address);
    $ciEsc   = $conn->real_escape_string($city);
    $diEsc   = $conn->real_escape_string($district);
    $stEsc   = $conn->real_escape_string($state);
    $piEsc   = $conn->real_escape_string($pin);

    $conn->begin_transaction();

    // 1. Upsert customer_data table: Customer = device name, Addrl2 = plant name header
    $sql1 = "INSERT INTO customer_data (Serial, Phone, Customer, Addrl2, Appuser, Email, Addrl1, City, District, State, PIN)
             VALUES ('$sEsc', '$pEsc', '$devEsc', '$plantEsc', '$dEsc', '$eEsc', '$aEsc', '$ciEsc', '$diEsc', '$stEsc', '$piEsc')
             ON DUPLICATE KEY UPDATE 
                Phone = '$pEsc',
                Customer = '$devEsc',
                Addrl2 = '$plantEsc',
                Appuser = IF('$dEsc' != '', '$dEsc', Appuser),
                Email = IF('$eEsc' != '', '$eEsc', Email),
                Addrl1 = IF('$aEsc' != '', '$aEsc', Addrl1),
                City = IF('$ciEsc' != '', '$ciEsc', City),
                District = IF('$diEsc' != '', '$diEsc', District),
                State = IF('$stEsc' != '', '$stEsc', State),
                PIN = IF('$piEsc' != '', '$piEsc', PIN)";
    $conn->query($sql1);

    // 2. Update existing telemetry record metadata if it exists
    $sql2 = "UPDATE inverter_data_now 
             SET phone = '$pEsc', 
                 customer = '$devEsc', 
                 dealercode = IF('$dEsc' != '', '$dEsc', dealercode)
             WHERE serial = '$sEsc'";
    $conn->query($sql2);

    // 3. Update users table with serial
    $sql3 = "UPDATE users SET serial = '$sEsc' WHERE phone IN ($phoneInSql) OR username IN ($phoneInSql)";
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
