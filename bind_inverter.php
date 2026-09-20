<?php
// bind_inverter.php — Cloud-authoritative Inverter Binding Endpoint
// Binds an Inverter Serial Number to a User's Phone Number in the SQL Database.
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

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

    $cleanPhone = preg_replace('/\D/', '', $phone);
    $raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;

    if (!checkRateLimit('bind_inverter_' . $raw10, 15, 600)) {
        echo json_encode([
            'success' => false,
            'message' => 'Too many bind requests. Please try again later.'
        ]);
        exit;
    }

    $conn = getDbConnection();

    // Sanitize values
    $customerName = strip_tags($customerName);
    $plantName    = strip_tags($plantName);
    $deviceName   = strip_tags($deviceName);
    $capacity     = strip_tags($capacity);
    $dealerCode   = strip_tags($dealerCode);
    $email        = filter_var($email, FILTER_SANITIZE_EMAIL);
    $address      = strip_tags($address);
    $city         = strip_tags($city);
    $district     = strip_tags($district);
    $state        = strip_tags($state);
    $pin          = strip_tags($pin);

    $initialDev   = !empty($deviceName) ? $deviceName : '';
    $initialPlant = !empty($plantName) ? $plantName : "All Solar Plants";
    $initialCap   = !empty($capacity) ? $capacity : "3.3";

    $conn->begin_transaction();

    // 1. Upsert customer_data table with prepared statement
    $sql1 = "INSERT INTO customer_data (Serial, Phone, Customer, Addrl2, model, Appuser, Email, Addrl1, City, District, State, PIN, given_name)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE 
                Phone    = IF(? != '', ?, Phone),
                Customer = IF(? != '', ?, Customer),
                Addrl2   = IF(? != '', ?, Addrl2),
                model    = IF(? != '', ?, model),
                Appuser  = IF(? != '', ?, Appuser),
                Email    = IF(? != '', ?, Email),
                Addrl1   = IF(? != '', ?, Addrl1),
                City     = IF(? != '', ?, City),
                District = IF(? != '', ?, District),
                State    = IF(? != '', ?, State),
                PIN      = IF(? != '', ?, PIN),
                given_name = IF(given_name IS NULL OR given_name = '', ?, given_name)";

    $stmt1 = $conn->prepare($sql1);
    if ($stmt1) {
        $stmt1->bind_param(
            "sssssssssssssssssssssssss",
            $serial, $raw10, $initialDev, $initialPlant, $initialCap, $dealerCode, $email, $address, $city, $district, $state, $pin, $initialDev,
            $raw10, $raw10,
            $deviceName, $deviceName,
            $plantName, $plantName,
            $capacity, $capacity,
            $dealerCode, $dealerCode,
            $email, $email,
            $address, $address,
            $city, $city,
            $district, $district,
            $state, $state,
            $pin, $pin,
            $initialDev
        );
        $stmt1->execute();
        $stmt1->close();
    }

    // 2. Update existing telemetry record metadata if it exists
    $sql2 = "UPDATE inverter_data_now 
             SET phone = IF(? != '', ?, phone), 
                 customer = IF(? != '', ?, customer), 
                 dealercode = IF(? != '', ?, dealercode),
                 model = IF(? != '', ?, model)
             WHERE serial = ?";
    $stmt2 = $conn->prepare($sql2);
    if ($stmt2) {
        $stmt2->bind_param("sssssssss", 
            $raw10, $raw10, 
            $deviceName, $deviceName, 
            $dealerCode, $dealerCode, 
            $capacity, $capacity, 
            $serial
        );
        $stmt2->execute();
        $stmt2->close();
    }

    // 3. Update users table with serial and customer name
    $variants = array_values(array_unique([$phone, $cleanPhone, $raw10, '+91' . $raw10, '91' . $raw10, '0' . $raw10]));
    $phCount = count($variants);
    $placeholders = implode(',', array_fill(0, $phCount, '?'));
    $types = str_repeat('s', $phCount * 2);
    $merged = array_merge($variants, $variants);

    if (!empty($dealerCode)) {
        if (!empty($customerName)) {
            $sql3 = "UPDATE users SET serial = ?, username = ?, dealer_id = ? WHERE phone IN ($placeholders) OR username IN ($placeholders)";
            $stmt3 = $conn->prepare($sql3);
            if ($stmt3) {
                $stmt3->bind_param("sss" . $types, $serial, $customerName, $dealerCode, ...$merged);
                $stmt3->execute();
                $stmt3->close();
            }
        } else {
            $sql3 = "UPDATE users SET serial = ?, dealer_id = ? WHERE phone IN ($placeholders) OR username IN ($placeholders)";
            $stmt3 = $conn->prepare($sql3);
            if ($stmt3) {
                $stmt3->bind_param("ss" . $types, $serial, $dealerCode, ...$merged);
                $stmt3->execute();
                $stmt3->close();
            }
        }
    } else {
        if (!empty($customerName)) {
            $sql3 = "UPDATE users SET serial = ?, username = ? WHERE phone IN ($placeholders) OR username IN ($placeholders)";
            $stmt3 = $conn->prepare($sql3);
            if ($stmt3) {
                $stmt3->bind_param("ss" . $types, $serial, $customerName, ...$merged);
                $stmt3->execute();
                $stmt3->close();
            }
        } else {
            $sql3 = "UPDATE users SET serial = ? WHERE phone IN ($placeholders) OR username IN ($placeholders)";
            $stmt3 = $conn->prepare($sql3);
            if ($stmt3) {
                $stmt3->bind_param("s" . $types, $serial, ...$merged);
                $stmt3->execute();
                $stmt3->close();
            }
        }
    }

    $conn->commit();

    echo json_encode([
        'success'      => true,
        'message'      => "Inverter {$serial} successfully bound to phone {$raw10}",
        'serial'       => $serial,
        'phone'        => $raw10,
        'customer'     => $plantName,
        'dealer_code'  => $dealerCode,
    ]);

} catch (Exception $e) {
    if (isset($conn) && $conn) $conn->rollback();
    error_log("Error binding inverter: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error binding inverter. Please verify information and try again.'
    ]);
}
