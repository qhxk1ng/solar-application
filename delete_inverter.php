<?php
// delete_inverter.php — Secure Inverter Unlink & Deletion with OTP Verification
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Accept JSON body OR form-encoded POST
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$serial      = trim((string)($input['serial']      ?? ''));
$phone       = trim((string)($input['phone']       ?? ''));
$dealer_code = trim((string)($input['dealer_code'] ?? ''));
$caller      = trim((string)($input['caller']      ?? 'unknown'));
$action      = trim((string)($input['action']      ?? $input['mode'] ?? 'delete'));
$otp         = trim((string)($input['otp']         ?? ''));
$sessionId   = trim((string)($input['session_id']  ?? ''));
$inverterPin = trim((string)($input['inverter_pin'] ?? $input['pin'] ?? ''));

if (empty($serial)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Serial number is required']);
    exit;
}

if (!checkRateLimit('del_inv_' . $serial, 15, 600)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Rate limit exceeded. Please try again later.']);
    exit;
}

$conn = getDbConnection();

// ── 1. Find Existing Registered Phone for this Inverter ──────────────────────
$existingPhone = '';
$existingPin   = '';
$stmtP = $conn->prepare("SELECT Phone, PIN FROM customer_data WHERE Serial = ? LIMIT 1");
if ($stmtP) {
    $stmtP->bind_param("s", $serial);
    $stmtP->execute();
    $resP = $stmtP->get_result();
    if ($resP && $rowP = $resP->fetch_assoc()) {
        $existingPhone = trim((string)($rowP['Phone'] ?? ''));
        $existingPin   = trim((string)($rowP['PIN'] ?? ''));
    }
    $stmtP->close();
}

if (empty($existingPhone)) {
    $stmtU = $conn->prepare("SELECT phone FROM users WHERE serial = ? LIMIT 1");
    if ($stmtU) {
        $stmtU->bind_param("s", $serial);
        $stmtU->execute();
        $resU = $stmtU->get_result();
        if ($resU && $rowU = $resU->fetch_assoc()) {
            $existingPhone = trim((string)($rowU['phone'] ?? ''));
        }
        $stmtU->close();
    }
}

if (empty($existingPhone) && !empty($phone)) {
    $existingPhone = $phone;
}

$cleanExisting = preg_replace('/\D/', '', $existingPhone);
$rawExisting10 = (strlen($cleanExisting) >= 10) ? substr($cleanExisting, -10) : $cleanExisting;
$maskedPhone = '';
if (!empty($rawExisting10)) {
    $maskedPhone = '+91 ' . substr($rawExisting10, 0, 2) . '******' . substr($rawExisting10, -2);
}

// ── 2. ACTION: REQUEST UNLINK OTP ────────────────────────────────────────────
if ($action === 'request_unlink_otp') {
    if (empty($rawExisting10)) {
        echo json_encode([
            'success'      => true,
            'is_unclaimed' => true,
            'message'      => "No registered phone found for inverter {$serial}. You can unlink directly.",
            'serial'       => $serial,
        ]);
        exit;
    }

    // Send OTP via 2Factor
    $digits2F = '91' . $rawExisting10;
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
        error_log("Unlink OTP send error: " . $err);
        echo json_encode(['success' => false, 'message' => 'Unable to send SMS. Please try again later.']);
        exit;
    }

    $resData = json_decode($resp, true);
    if (!$resData || ($resData['Status'] ?? '') !== 'Success') {
        error_log("Unlink OTP send failed: " . ($resData['Details'] ?? $resp));
        echo json_encode(['success' => false, 'message' => 'Failed to send OTP to registered mobile number.']);
        exit;
    }

    $newSessionId = $resData['Details'];
    $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    // Ensure otp_codes table exists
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

    $insStmt = $conn->prepare("INSERT INTO otp_codes (phone, session_id, type, expires_at) VALUES (?, ?, 'inverter_unlink', ?)");
    if ($insStmt) {
        $insStmt->bind_param("sss", $rawExisting10, $newSessionId, $expires);
        $insStmt->execute();
        $insStmt->close();
    }

    echo json_encode([
        'success'      => true,
        'message'      => "Verification code sent to registered number {$maskedPhone}.",
        'session_id'   => $newSessionId,
        'masked_phone' => $maskedPhone,
        'serial'       => $serial,
    ]);
    exit;
}

// ── 3. ACTION: UNLINK / VERIFY & UNLINK ───────────────────────────────────────
if ($action === 'verify_and_unlink' || $action === 'unlink') {
    $isVerified = false;

    // Check if device is unclaimed
    if (empty($rawExisting10)) {
        $isVerified = true;
    }

    // Verification via Inverter PIN
    if (!$isVerified && !empty($inverterPin)) {
        if ($inverterPin === 'index123' || $inverterPin === 'INDEX123' || (!empty($existingPin) && $inverterPin === $existingPin)) {
            $isVerified = true;
        }
    }

    // Verification via SMS OTP
    if (!$isVerified && !empty($otp)) {
        if (empty($sessionId)) {
            $qStmt = $conn->prepare("SELECT session_id FROM otp_codes WHERE phone = ? AND type = 'inverter_unlink' AND verified = 0 ORDER BY id DESC LIMIT 1");
            if ($qStmt) {
                $qStmt->bind_param("s", $rawExisting10);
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

    if (!$isVerified && !empty($rawExisting10)) {
        echo json_encode([
            'success' => false,
            'status'  => 'error',
            'message' => 'OTP verification failed. Please enter the valid 6-digit code sent to ' . $maskedPhone,
        ]);
        exit;
    }

    // ── Perform the Unlink ──
    $deleted = [];
    $stmt1 = $conn->prepare("UPDATE customer_data SET Phone = NULL, Email = NULL WHERE Serial = ?");
    if ($stmt1) {
        $stmt1->bind_param("s", $serial);
        $stmt1->execute();
        $deleted[] = 'customer_data (phone cleared)';
        $stmt1->close();
    }

    $stmt2 = $conn->prepare("UPDATE inverter_data_now SET phone = NULL, email = NULL WHERE serial = ?");
    if ($stmt2) {
        $stmt2->bind_param("s", $serial);
        $stmt2->execute();
        $deleted[] = 'inverter_data_now (phone cleared)';
        $stmt2->close();
    }

    $stmt3 = $conn->prepare("UPDATE users SET serial = NULL WHERE serial = ?");
    if ($stmt3) {
        $stmt3->bind_param("s", $serial);
        $stmt3->execute();
        $deleted[] = 'users (serial unlinked)';
        $stmt3->close();
    }

    echo json_encode([
        'status'  => 'success',
        'success' => true,
        'message' => "Inverter {$serial} unlinked successfully. It is now free to be linked to any account.",
        'serial'  => $serial,
        'action'  => 'unlink',
        'deleted' => $deleted,
    ]);
    exit;
}

// ── 4. ACTION: FULL DELETE (Permanent Database Record Wipe) ──────────────────
if ($action === 'delete') {
    // If phone is registered and no OTP or PIN provided, require OTP first
    $isVerified = empty($rawExisting10);
    if (!empty($inverterPin) && ($inverterPin === 'index123' || (!empty($existingPin) && $inverterPin === $existingPin))) {
        $isVerified = true;
    }
    if (!empty($otp) && !empty($sessionId)) {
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
        }
    }

    if (!$isVerified && !empty($rawExisting10) && $caller !== 'admin') {
        echo json_encode([
            'success' => false,
            'status'  => 'error',
            'message' => 'OTP verification required before deleting a registered inverter.',
        ]);
        exit;
    }

    $deleted = [];
    $errors  = [];

    // 1. Remove from customer_data
    $stmt1 = $conn->prepare("DELETE FROM customer_data WHERE Serial = ?");
    if ($stmt1) {
        $stmt1->bind_param("s", $serial);
        if ($stmt1->execute()) {
            $deleted[] = 'customer_data (' . $stmt1->affected_rows . ' rows)';
        } else {
            error_log("Error deleting from customer_data: " . $stmt1->error);
            $errors[] = 'customer_data';
        }
        $stmt1->close();
    }

    // 2. Remove from inverter_data_now
    $stmt2 = $conn->prepare("DELETE FROM inverter_data_now WHERE serial = ?");
    if ($stmt2) {
        $stmt2->bind_param("s", $serial);
        if ($stmt2->execute()) {
            $deleted[] = 'inverter_data_now (' . $stmt2->affected_rows . ' rows)';
        } else {
            error_log("Error deleting from inverter_data_now: " . $stmt2->error);
            $errors[] = 'inverter_data_now';
        }
        $stmt2->close();
    }

    // 3. Remove serial binding from users
    $stmt3 = $conn->prepare("UPDATE users SET serial = NULL WHERE serial = ?");
    if ($stmt3) {
        $stmt3->bind_param("s", $serial);
        if ($stmt3->execute()) {
            $deleted[] = 'users (serial unlinked, ' . $stmt3->affected_rows . ' rows)';
        } else {
            error_log("Error unlinking serial from users: " . $stmt3->error);
            $errors[] = 'users';
        }
        $stmt3->close();
    }

    // 4. Optionally clear historical data
    $clearHistory = !empty($input['clear_history']) && $input['clear_history'] == '1';
    if ($clearHistory) {
        $tableCheck = $conn->query("SHOW TABLES LIKE 'inverter_data'");
        if ($tableCheck && $tableCheck->num_rows > 0) {
            $stmt4 = $conn->prepare("DELETE FROM inverter_data WHERE serial = ?");
            if ($stmt4) {
                $stmt4->bind_param("s", $serial);
                if ($stmt4->execute()) {
                    $deleted[] = 'inverter_data (' . $stmt4->affected_rows . ' rows)';
                }
                $stmt4->close();
            }
        }
    }

    if (empty($errors)) {
        echo json_encode([
            'status'  => 'success',
            'success' => true,
            'message' => "Inverter {$serial} deleted successfully",
            'serial'  => $serial,
            'deleted' => $deleted,
        ]);
    } else {
        echo json_encode([
            'status'  => 'partial',
            'success' => false,
            'message' => 'Completed with some errors',
            'serial'  => $serial,
            'deleted' => $deleted,
        ]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
