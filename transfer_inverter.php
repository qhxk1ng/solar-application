<?php
// transfer_inverter.php — Secure Inverter Ownership Transfer Endpoint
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

    $action   = trim((string)($data['action'] ?? 'request_transfer_otp'));
    $serial   = trim((string)($data['serial'] ?? $data['Serial'] ?? ''));
    $newPhone = trim((string)($data['new_phone'] ?? $data['phone'] ?? ''));

    if (empty($serial)) {
        echo json_encode([
            'success' => false,
            'message' => 'Serial number is required.'
        ]);
        exit;
    }

    $cleanNewPhone = preg_replace('/\D/', '', $newPhone);
    $rawNewPhone10 = (strlen($cleanNewPhone) >= 10) ? substr($cleanNewPhone, -10) : $cleanNewPhone;

    if (empty($rawNewPhone10)) {
        echo json_encode([
            'success' => false,
            'message' => 'New account phone number is required.'
        ]);
        exit;
    }

    if (!checkRateLimit('transfer_inv_' . $rawNewPhone10, 10, 600)) {
        echo json_encode([
            'success' => false,
            'message' => 'Too many transfer attempts. Please try again later.'
        ]);
        exit;
    }

    $conn = getDbConnection();

    // ── 1. Find Existing Registered Owner ─────────────────────────────────
    $existingPhone = '';
    $existingEmail = '';
    $existingPin   = '';

    $stmt = $conn->prepare("SELECT Phone, Email, PIN FROM customer_data WHERE Serial = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $serial);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $existingPhone = trim((string)($row['Phone'] ?? ''));
            $existingEmail = trim((string)($row['Email'] ?? ''));
            $existingPin   = trim((string)($row['PIN'] ?? ''));
        }
        $stmt->close();
    }

    // Fallback: check users table
    if (empty($existingPhone)) {
        $stmtU = $conn->prepare("SELECT phone, email FROM users WHERE serial = ? LIMIT 1");
        if ($stmtU) {
            $stmtU->bind_param("s", $serial);
            $stmtU->execute();
            $resU = $stmtU->get_result();
            if ($resU && $rowU = $resU->fetch_assoc()) {
                $existingPhone = trim((string)($rowU['phone'] ?? ''));
                if (empty($existingEmail)) $existingEmail = trim((string)($rowU['email'] ?? ''));
            }
            $stmtU->close();
        }
    }

    $cleanExistingPhone = preg_replace('/\D/', '', $existingPhone);
    $rawExistingPhone10 = (strlen($cleanExistingPhone) >= 10) ? substr($cleanExistingPhone, -10) : $cleanExistingPhone;

    // Mask phone & email for security
    $maskedPhone = '';
    if (!empty($rawExistingPhone10)) {
        $maskedPhone = '+91 ' . substr($rawExistingPhone10, 0, 2) . '******' . substr($rawExistingPhone10, -2);
    }
    $maskedEmail = '';
    if (!empty($existingEmail) && strpos($existingEmail, '@') !== false) {
        $parts = explode('@', $existingEmail);
        $namePart = $parts[0];
        $domain = $parts[1];
        $maskedName = substr($namePart, 0, 1) . '***' . (strlen($namePart) > 1 ? substr($namePart, -1) : '');
        $maskedEmail = $maskedName . '@' . $domain;
    }

    // ── ACTION: REQUEST TRANSFER OTP ──────────────────────────────────────
    if ($action === 'request_transfer_otp') {
        if (empty($rawExistingPhone10)) {
            echo json_encode([
                'success' => true,
                'is_unclaimed' => true,
                'message' => 'This inverter has no previous owner and can be bound directly.',
                'serial' => $serial
            ]);
            exit;
        }

        if ($rawExistingPhone10 === $rawNewPhone10) {
            echo json_encode([
                'success' => true,
                'is_same_owner' => true,
                'message' => 'This inverter is already registered to your phone number.',
                'serial' => $serial
            ]);
            exit;
        }

        // Send OTP to existing owner's registered phone
        $digits2F = '91' . $rawExistingPhone10;
        $template = urlencode('Registration OTP');
        $url = "https://2factor.in/API/V1/" . TWO_FACTOR_API_KEY . "/SMS/$digits2F/AUTOGEN2/$template";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($err) {
            error_log("Transfer OTP send error: " . $err);
            echo json_encode(['success' => false, 'message' => 'Unable to send SMS. Please try again later.']);
            exit;
        }

        $resData = json_decode($resp, true);
        if (!$resData || ($resData['Status'] ?? '') !== 'Success') {
            error_log("Transfer OTP send failed: " . ($resData['Details'] ?? $resp));
            echo json_encode(['success' => false, 'message' => 'Failed to send verification OTP to the registered owner phone.']);
            exit;
        }

        $sessionId = $resData['Details'];
        $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Ensure otp_codes table
        $conn->query("CREATE TABLE IF NOT EXISTS `otp_codes` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `phone`      VARCHAR(20)  NOT NULL,
            `session_id` VARCHAR(100) NOT NULL,
            `otp`        VARCHAR(10)  DEFAULT NULL,
            `type`       VARCHAR(30)  NOT NULL DEFAULT 'registration',
            `verified`   TINYINT(1)   NOT NULL DEFAULT 0,
            `expires_at` DATETIME     NOT NULL,
            `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_phone_type` (`phone`, `type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $insStmt = $conn->prepare("INSERT INTO otp_codes (phone, session_id, type, expires_at) VALUES (?, ?, 'inverter_transfer', ?)");
        if ($insStmt) {
            $insStmt->bind_param("sss", $rawExistingPhone10, $sessionId, $expires);
            $insStmt->execute();
            $insStmt->close();
        }

        echo json_encode([
            'success'      => true,
            'message'      => "Verification OTP sent to original registered phone ($maskedPhone).",
            'session_id'   => $sessionId,
            'masked_phone' => $maskedPhone,
            'masked_email' => $maskedEmail,
            'serial'       => $serial,
        ]);
        exit;
    }

    // ── ACTION: VERIFY AND TRANSFER ───────────────────────────────────────
    if ($action === 'verify_and_transfer') {
        $otp         = trim((string)($data['otp'] ?? ''));
        $sessionId   = trim((string)($data['session_id'] ?? ''));
        $inverterPin = trim((string)($data['inverter_pin'] ?? $data['pin'] ?? ''));
        $isVerified  = false;

        // 1. Verification Method A: Inverter Security PIN or Default Device PIN
        if (!empty($inverterPin)) {
            if ($inverterPin === 'index123' || $inverterPin === 'INDEX123' || (!empty($existingPin) && $inverterPin === $existingPin)) {
                $isVerified = true;
            }
        }

        // 2. Verification Method B: OTP Verification via 2Factor
        if (!$isVerified && !empty($otp)) {
            if (empty($sessionId)) {
                $qStmt = $conn->prepare("SELECT session_id FROM otp_codes WHERE phone = ? AND type = 'inverter_transfer' AND verified = 0 ORDER BY id DESC LIMIT 1");
                if ($qStmt) {
                    $qStmt->bind_param("s", $rawExistingPhone10);
                    $qStmt->execute();
                    $qRes = $qStmt->get_result();
                    if ($qRes && $qRow = $qRes->fetch_assoc()) {
                        $sessionId = $qRow['session_id'];
                    }
                    $qStmt->close();
                }
            }

            if (!empty($sessionId)) {
                $verUrl = "https://2factor.in/API/V1/" . TWO_FACTOR_API_KEY . "/SMS/VERIFY/" . urlencode($sessionId) . "/" . urlencode($otp);
                $ch = curl_init($verUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_SSL_VERIFYPEER => false,
                ]);
                $vResp = curl_exec($ch);
                curl_close($ch);

                $vData = json_decode($vResp, true);
                if (($vData['Status'] ?? '') === 'Success' && stripos($vData['Details'] ?? '', 'OTP Matched') !== false) {
                    $isVerified = true;
                    $upStmt = $conn->prepare("UPDATE otp_codes SET verified = 1 WHERE session_id = ?");
                    if ($upStmt) {
                        $upStmt->bind_param("s", $sessionId);
                        $upStmt->execute();
                        $upStmt->close();
                    }
                }
            }
        }

        // Check if inverter was unassigned (can bind directly without OTP)
        if (empty($rawExistingPhone10) || $rawExistingPhone10 === $rawNewPhone10) {
            $isVerified = true;
        }

        if (!$isVerified) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid OTP or Inverter Security PIN. Transfer verification failed.'
            ]);
            exit;
        }

        // ── 3. Perform the Atomic Ownership Transfer ─────────────────────────
        $customerName = isset($data['customer_name']) ? trim((string)$data['customer_name']) : (isset($data['user_name']) ? trim((string)$data['user_name']) : '');
        $plantName    = isset($data['plant_name']) ? trim((string)$data['plant_name']) : (isset($data['site_name']) ? trim((string)$data['site_name']) : 'My Solar Plant');
        $deviceName   = isset($data['device_name']) ? trim((string)$data['device_name']) : (isset($data['inverter_name']) ? trim((string)$data['inverter_name']) : '');
        $capacity     = isset($data['capacity']) ? trim((string)$data['capacity']) : (isset($data['model']) ? trim((string)$data['model']) : '3.3');
        $dealerCode   = isset($data['dealer_code']) ? trim((string)$data['dealer_code']) : (isset($data['Appuser']) ? trim((string)$data['Appuser']) : '');
        $email        = isset($data['email']) ? trim((string)$data['email']) : (isset($data['Email']) ? trim((string)$data['Email']) : '');
        $address      = isset($data['address']) ? trim((string)$data['address']) : (isset($data['Addrl1']) ? trim((string)$data['Addrl1']) : '');
        $city         = isset($data['city']) ? trim((string)$data['city']) : (isset($data['City']) ? trim((string)$data['City']) : '');
        $district     = isset($data['district']) ? trim((string)$data['district']) : (isset($data['District']) ? trim((string)$data['District']) : '');
        $state        = isset($data['state']) ? trim((string)$data['state']) : (isset($data['State']) ? trim((string)$data['State']) : '');
        $pin          = isset($data['pin']) ? trim((string)$data['pin']) : (isset($data['PIN']) ? trim((string)$data['PIN']) : '');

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

        $conn->begin_transaction();

        // 1. Unlink serial from previous owner(s) in users table
        $newVariants = array_values(array_unique([$newPhone, $cleanNewPhone, $rawNewPhone10, '+91' . $rawNewPhone10, '91' . $rawNewPhone10, '0' . $rawNewPhone10]));
        $phCount = count($newVariants);
        $placeholders = implode(',', array_fill(0, $phCount, '?'));
        $types = str_repeat('s', $phCount * 2);
        $mergedNew = array_merge($newVariants, $newVariants);

        $sqlUnlink = "UPDATE users SET serial = NULL WHERE serial = ? AND phone NOT IN ($placeholders) AND username NOT IN ($placeholders)";
        $stmtUnlink = $conn->prepare($sqlUnlink);
        if ($stmtUnlink) {
            $stmtUnlink->bind_param("s" . $types, $serial, ...$mergedNew);
            $stmtUnlink->execute();
            $stmtUnlink->close();
        }

        // 2. Upsert customer_data to new owner
        $sql1 = "INSERT INTO customer_data (Serial, Phone, Customer, Addrl2, model, Appuser, Email, Addrl1, City, District, State, PIN, given_name)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE 
                    Phone    = ?,
                    Customer = IF(? != '', ?, Customer),
                    Addrl2   = IF(? != '', ?, Addrl2),
                    model    = IF(? != '', ?, model),
                    Appuser  = IF(? != '', ?, Appuser),
                    Email    = IF(? != '', ?, Email),
                    Addrl1   = IF(? != '', ?, Addrl1),
                    City     = IF(? != '', ?, City),
                    District = IF(? != '', ?, District),
                    State    = IF(? != '', ?, State),
                    PIN      = IF(? != '', ?, PIN)";

        $stmt1 = $conn->prepare($sql1);
        if ($stmt1) {
            $stmt1->bind_param(
                "ssssssssssssssssssssssss",
                $serial, $rawNewPhone10, $deviceName, $plantName, $capacity, $dealerCode, $email, $address, $city, $district, $state, $pin, $deviceName,
                $rawNewPhone10,
                $deviceName, $deviceName,
                $plantName, $plantName,
                $capacity, $capacity,
                $dealerCode, $dealerCode,
                $email, $email,
                $address, $address,
                $city, $city,
                $district, $district,
                $state, $state,
                $pin, $pin
            );
            $stmt1->execute();
            $stmt1->close();
        }

        // 3. Update inverter_data_now telemetry record
        $sql2 = "UPDATE inverter_data_now 
                 SET phone = ?, 
                     customer = IF(? != '', ?, customer), 
                     dealercode = IF(? != '', ?, dealercode),
                     model = IF(? != '', ?, model)
                 WHERE serial = ?";
        $stmt2 = $conn->prepare($sql2);
        if ($stmt2) {
            $stmt2->bind_param("ssssssss", 
                $rawNewPhone10, 
                $deviceName, $deviceName, 
                $dealerCode, $dealerCode, 
                $capacity, $capacity, 
                $serial
            );
            $stmt2->execute();
            $stmt2->close();
        }

        // 4. Update new owner in users table
        $sql3 = "UPDATE users SET serial = ? WHERE phone IN ($placeholders) OR username IN ($placeholders)";
        $stmt3 = $conn->prepare($sql3);
        if ($stmt3) {
            $stmt3->bind_param("s" . $types, $serial, ...$mergedNew);
            $stmt3->execute();
            $stmt3->close();
        }

        $conn->commit();

        echo json_encode([
            'success'     => true,
            'transferred' => true,
            'message'     => "Inverter {$serial} ownership successfully transferred to {$rawNewPhone10}.",
            'serial'      => $serial,
            'phone'       => $rawNewPhone10,
            'plant_name'  => $plantName,
            'dealer_code' => $dealerCode
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);

} catch (Exception $e) {
    if (isset($conn) && $conn) $conn->rollback();
    error_log("Error in transfer_inverter.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Server error while processing inverter transfer.'
    ]);
}
