<?php
// update_customer_names.php
// Updates device name, plant name, customer name for a given serial.
// Both customer and installer can rename; installer changes propagate to customer view.
// The original installer-assigned name is preserved in `given_name`.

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
    if (!$data || !is_array($data)) $data = array_merge($_GET, $_POST);

    // Required: serial
    $serial      = trim((string)($data['serial'] ?? $data['Serial'] ?? ''));
    // caller_type: 'installer' or 'customer' (default: customer)
    $callerType  = strtolower(trim((string)($data['caller_type'] ?? $data['callerType'] ?? 'customer')));

    // Name fields
    $deviceName  = trim((string)($data['device_name'] ?? $data['deviceName'] ?? $data['Customer'] ?? ''));
    $plantName   = trim((string)($data['plant_name'] ?? $data['plantName'] ?? $data['site_name'] ?? $data['siteName'] ?? ''));
    // customer_name = the registered account owner's name
    $customerName = trim((string)($data['customer_name'] ?? $data['customerName'] ?? $data['user_name'] ?? $data['userName'] ?? ''));
    // given_name = original installer-assigned name (only installer can set/update)
    $givenName   = trim((string)($data['given_name'] ?? $data['givenName'] ?? ''));

    // Optional: phone and dealer_code for cross-verification
    $phone       = trim((string)($data['phone'] ?? $data['Phone'] ?? ''));
    $dealerCode  = trim((string)($data['dealer_code'] ?? $data['dealerCode'] ?? $data['Appuser'] ?? ''));

    if (empty($serial)) {
        echo json_encode([
            'success' => false,
            'message' => 'Serial number is required'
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
    $conn->query("SET time_zone = '+05:30'");

    $sEsc   = $conn->real_escape_string($serial);
    $devEsc = $conn->real_escape_string($deviceName);
    $pltEsc = $conn->real_escape_string($plantName);
    $custEsc= $conn->real_escape_string($customerName);
    $gvnEsc = $conn->real_escape_string($givenName);
    $phoneEsc = $conn->real_escape_string($phone);
    $dealerEsc= $conn->real_escape_string($dealerCode);

    // ── Ensure the `given_name` column exists (safe check via INFORMATION_SCHEMA) ──
    $colCheck = $conn->query("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_data' AND COLUMN_NAME = 'given_name' LIMIT 1");
    $givenNameColExists = ($colCheck && $colCheck->num_rows > 0);
    if (!$givenNameColExists) {
        $alterResult = @$conn->query("ALTER TABLE customer_data ADD COLUMN given_name VARCHAR(100) DEFAULT NULL");
        $givenNameColExists = ($alterResult === true);
    }

    $conn->begin_transaction();

    // ── 1. Update customer_data ──
    $custUpdates = [];

    // Both customer and installer can update device name (Customer column) and plant name (Addrl2)
    if (!empty($devEsc))  $custUpdates[] = "Customer = '$devEsc'";
    if (!empty($pltEsc))  $custUpdates[] = "Addrl2 = '$pltEsc'";

    // Only installer can update the given_name (original installer-assigned label)
    if ($callerType === 'installer' && $givenNameColExists) {
        // If installer provides a new device name and given_name is empty, auto-set given_name too
        if (!empty($devEsc) && empty($gvnEsc)) {
            // Only set given_name if it wasn't already set (preserve original)
            $checkGiven = $conn->query("SELECT given_name FROM customer_data WHERE Serial = '$sEsc' LIMIT 1");
            $existingGiven = '';
            if ($checkGiven && $checkGiven->num_rows > 0) {
                $row = $checkGiven->fetch_assoc();
                $existingGiven = trim((string)($row['given_name'] ?? ''));
            }
            if (empty($existingGiven)) {
                // First time installer sets a name — preserve it as given_name
                $custUpdates[] = "given_name = '$devEsc'";
            }
        }
        // Explicit given_name from installer overrides
        if (!empty($gvnEsc)) {
            $custUpdates[] = "given_name = '$gvnEsc'";
        }
        if (!empty($dealerEsc)) {
            $custUpdates[] = "Appuser = '$dealerEsc'";
        }
    } elseif ($callerType === 'installer' && !$givenNameColExists) {
        // given_name column not available yet; still allow dealer code update
        if (!empty($dealerEsc)) {
            $custUpdates[] = "Appuser = '$dealerEsc'";
        }
    }

    if (!empty($custUpdates)) {
        $sqlCust = "UPDATE customer_data SET " . implode(", ", $custUpdates) . " WHERE Serial = '$sEsc'";
        $conn->query($sqlCust);

        // If no row was updated and we have a serial, insert minimal record
        if ($conn->affected_rows === 0 && !empty($serial)) {
            $initialDev   = !empty($devEsc) ? $devEsc : "Inverter $sEsc";
            $initialPlant = !empty($pltEsc) ? $pltEsc : 'All Solar Plants';
            $initialGiven = ($callerType === 'installer' && !empty($devEsc)) ? $devEsc : '';
            $conn->query("INSERT INTO customer_data (Serial, Customer, Addrl2, given_name, Phone, Appuser)
                VALUES ('$sEsc', '$initialDev', '$initialPlant', '$initialGiven', '$phoneEsc', '$dealerEsc')
                ON DUPLICATE KEY UPDATE Customer = VALUES(Customer), Addrl2 = VALUES(Addrl2)");
        }
    }

    // ── 2. Update inverter_data_now customer field ──
    if (!empty($devEsc)) {
        $conn->query("UPDATE inverter_data_now SET customer = '$devEsc' WHERE serial = '$sEsc'");
    }

    // ── 3. Update users.username if customer_name is provided (installer can set display name) ──
    if (!empty($custEsc)) {
        if (!empty($phoneEsc)) {
            $cleanPhone = preg_replace('/\D/', '', $phone);
            $raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
            $variants = array_values(array_unique([
                (string)$phone, $cleanPhone, $raw10,
                '+91' . $raw10, '91' . $raw10, '0' . $raw10,
            ]));
            $vEsc = array_map(function($v) use ($conn) {
                return "'" . $conn->real_escape_string($v) . "'";
            }, $variants);
            $inSql = implode(',', $vEsc);
            $conn->query("UPDATE users SET username = '$custEsc' WHERE phone IN ($inSql)");
        } elseif (!empty($sEsc)) {
            // Fallback: find phone via serial in customer_data, then update users
            $phRow = $conn->query("SELECT Phone FROM customer_data WHERE Serial = '$sEsc' LIMIT 1");
            if ($phRow && $phRow->num_rows > 0) {
                $phData = $phRow->fetch_assoc();
                $dbPhone = $conn->real_escape_string(trim((string)($phData['Phone'] ?? '')));
                if (!empty($dbPhone)) {
                    $cleanPhone = preg_replace('/\D/', '', $dbPhone);
                    $raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
                    $variants = array_values(array_unique([
                        $dbPhone, $cleanPhone, $raw10,
                        '+91' . $raw10, '91' . $raw10, '0' . $raw10,
                    ]));
                    $vEsc = array_map(function($v) use ($conn) {
                        return "'" . $conn->real_escape_string($v) . "'";
                    }, $variants);
                    $inSql = implode(',', $vEsc);
                    $conn->query("UPDATE users SET username = '$custEsc' WHERE phone IN ($inSql)");
                }
            }
        }
    }

    $conn->commit();

    // ── 4. Fetch the final state of all name fields to return ──
    $finalRow = null;
    $res = $conn->query("SELECT Customer, Addrl2, given_name, Phone, Appuser FROM customer_data WHERE Serial = '$sEsc' LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $finalRow = $res->fetch_assoc();
    }

    $conn->close();

    echo json_encode([
        'success'       => true,
        'message'       => 'Names updated successfully',
        'serial'        => $serial,
        'caller_type'   => $callerType,
        'device_name'   => $finalRow['Customer'] ?? $deviceName,
        'plant_name'    => $finalRow['Addrl2'] ?? $plantName,
        'customer_name' => $customerName,
        'given_name'    => $finalRow['given_name'] ?? '',
        'phone'         => $finalRow['Phone'] ?? $phone,
    ]);

} catch (Exception $e) {
    if (isset($conn) && $conn) $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error updating names: ' . $e->getMessage()
    ]);
}
?>
