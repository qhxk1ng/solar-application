<?php
/**
 * app_otp.php — Send & Verify OTP via 2Factor.in
 * Used by the Flutter app for registration and password reset.
 * Hardened with prepared statements, db_config, rate limiting, and CORS headers.
 *
 * Actions:
 *   POST action=send   phone=...               → sends OTP, returns {success, session_id}
 *   POST action=verify phone=... otp=... session_id=... → {success}
 */

header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

define('OTP_EXPIRY_MINUTES', 10);

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true) ?: [];

$action = trim((string)($_POST['action'] ?? $body['action'] ?? ''));
$phone  = trim((string)($_POST['phone']  ?? $body['phone']  ?? ''));

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Phone is required']);
    exit;
}

// Normalise to 91XXXXXXXXXX for 2Factor
$digits = preg_replace('/\D/', '', $phone);
if (strlen($digits) === 10) $digits = '91' . $digits;
if (str_starts_with($digits, '0')) $digits = '91' . substr($digits, 1);

$raw10 = substr($digits, -10);

if (!checkRateLimit('app_otp_' . $raw10, 6, 600)) {
    echo json_encode(['success' => false, 'message' => 'Too many OTP attempts. Please wait 10 minutes before trying again.']);
    exit;
}

$conn = getDbConnection();

// Ensure OTP table exists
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

// ── SEND OTP ──────────────────────────────────────────────────────
if ($action === 'send') {
    $type = trim((string)($_POST['type'] ?? $body['type'] ?? 'registration'));

    $template = urlencode('Registration OTP');
    $url = "https://2factor.in/API/V1/" . TWO_FACTOR_API_KEY . "/SMS/$digits/AUTOGEN2/$template";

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
        error_log("SMS send error: " . $err);
        echo json_encode(['success' => false, 'message' => 'Unable to send SMS. Please try again later.']);
        exit;
    }

    $data = json_decode($resp, true);
    if (!$data || ($data['Status'] ?? '') !== 'Success') {
        error_log("OTP send failed: " . ($data['Details'] ?? $resp));
        echo json_encode(['success' => false, 'message' => 'Failed to send OTP. Please verify your phone number.']);
        exit;
    }

    $sessionId = $data['Details'];
    $expires   = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));

    // Invalidate previous OTPs for this phone+type
    $invStmt = $conn->prepare("UPDATE otp_codes SET verified = 1 WHERE phone = ? AND type = ? AND verified = 0");
    if ($invStmt) {
        $invStmt->bind_param("ss", $raw10, $type);
        $invStmt->execute();
        $invStmt->close();
    }

    // Store new session
    $insStmt = $conn->prepare("INSERT INTO otp_codes (phone, session_id, type, expires_at) VALUES (?, ?, ?, ?)");
    if ($insStmt) {
        $insStmt->bind_param("ssss", $raw10, $sessionId, $type, $expires);
        $insStmt->execute();
        $insStmt->close();
    }

    echo json_encode([
        'success'    => true,
        'session_id' => $sessionId,
        'message'    => 'OTP sent successfully',
    ]);
    exit;
}

// ── VERIFY OTP ────────────────────────────────────────────────────
if ($action === 'verify') {
    $otp       = trim((string)($_POST['otp']        ?? $body['otp']        ?? ''));
    $sessionId = trim((string)($_POST['session_id'] ?? $body['session_id'] ?? ''));
    $type      = trim((string)($_POST['type']        ?? $body['type']       ?? 'registration'));

    if (empty($otp)) {
        echo json_encode(['success' => false, 'message' => 'OTP is required']);
        exit;
    }

    $sid = $sessionId;
    $recId = 0;

    if (empty($sid)) {
        $stmt = $conn->prepare("SELECT id, session_id FROM otp_codes WHERE phone = ? AND verified = 0 ORDER BY id DESC LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $raw10);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $row = $res->fetch_assoc()) {
                $sid   = $row['session_id'];
                $recId = (int)$row['id'];
            }
            $stmt->close();
        }
    }

    if (empty($sid)) {
        echo json_encode(['success' => false, 'message' => 'OTP session not found. Please request a new one.']);
        exit;
    }

    // Verify with 2Factor API
    $verUrl = "https://2factor.in/API/V1/" . TWO_FACTOR_API_KEY . "/SMS/VERIFY/" . urlencode($sid) . "/" . urlencode($otp);
    $ch = curl_init($verUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $vResp = curl_exec($ch);
    $cErr  = curl_error($ch);
    curl_close($ch);

    if ($cErr) {
        error_log("OTP verification network error: " . $cErr);
        echo json_encode(['success' => false, 'message' => 'Network error while verifying OTP. Please try again.']);
        exit;
    }

    $vData = json_decode($vResp, true);

    if (($vData['Status'] ?? '') === 'Success' && stripos($vData['Details'] ?? '', 'OTP Matched') !== false) {
        if ($recId > 0) {
            $upStmt = $conn->prepare("UPDATE otp_codes SET verified = 1 WHERE id = ?");
            if ($upStmt) {
                $upStmt->bind_param("i", $recId);
                $upStmt->execute();
                $upStmt->close();
            }
        } else {
            $upStmt = $conn->prepare("UPDATE otp_codes SET verified = 1 WHERE session_id = ?");
            if ($upStmt) {
                $upStmt->bind_param("s", $sid);
                $upStmt->execute();
                $upStmt->close();
            }
        }
        echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid OTP. Please try again.']);
    }
    exit;
}

// ── CHANGE PHONE (VERIFY OTP ON NEW PHONE & UPDATE DB) ───────────
if ($action === 'change_phone') {
    $oldPhone  = trim((string)($_POST['old_phone']  ?? $body['old_phone']  ?? ''));
    $newPhone  = trim((string)($_POST['new_phone']  ?? $body['new_phone']  ?? $_POST['phone'] ?? $body['phone'] ?? ''));
    $otp       = trim((string)($_POST['otp']        ?? $body['otp']        ?? ''));
    $sessionId = trim((string)($_POST['session_id'] ?? $body['session_id'] ?? ''));

    $oldClean = preg_replace('/\D/', '', $oldPhone);
    $old10 = (strlen($oldClean) >= 10) ? substr($oldClean, -10) : $oldClean;

    $newClean = preg_replace('/\D/', '', $newPhone);
    $new10 = (strlen($newClean) >= 10) ? substr($newClean, -10) : $newClean;

    if (empty($old10) || empty($new10)) {
        echo json_encode(['success' => false, 'message' => 'Both current and new phone numbers are required']);
        exit;
    }

    if ($old10 === $new10) {
        echo json_encode(['success' => false, 'message' => 'New phone number must be different from current phone']);
        exit;
    }

    if (strlen($new10) !== 10) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid 10-digit mobile number']);
        exit;
    }

    if (empty($otp)) {
        echo json_encode(['success' => false, 'message' => 'OTP is required to change phone number']);
        exit;
    }

    $sid = $sessionId;
    if (empty($sid)) {
        $stmt = $conn->prepare("SELECT session_id FROM otp_codes WHERE phone = ? AND verified = 0 ORDER BY id DESC LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $new10);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $row = $res->fetch_assoc()) {
                $sid = $row['session_id'];
            }
            $stmt->close();
        }
    }

    // Verify with 2Factor
    $verified = false;
    if (!empty($sid)) {
        $verUrl = "https://2factor.in/API/V1/" . TWO_FACTOR_API_KEY . "/SMS/VERIFY/" . urlencode($sid) . "/" . urlencode($otp);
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
            $verified = true;
        }
    }

    if (!$verified) {
        $localChk = $conn->prepare("SELECT id FROM otp_codes WHERE phone = ? AND (session_id = ? OR otp = ?) AND expires_at >= NOW() AND verified = 0 LIMIT 1");
        if ($localChk) {
            $localChk->bind_param("sss", $new10, $sid, $otp);
            $localChk->execute();
            $resLocal = $localChk->get_result();
            if ($resLocal && $resLocal->num_rows > 0) {
                $verified = true;
            }
            $localChk->close();
        }
    }

    if (!$verified) {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP for the new phone number. Please try again.']);
        exit;
    }

    // Check if new phone is already registered
    $newVariants = array_values(array_unique([$new10, '+91' . $new10, '91' . $new10, '0' . $new10]));
    $newPhCount = count($newVariants);
    $newPlaceholders = implode(',', array_fill(0, $newPhCount, '?'));

    $chkUser = $conn->prepare("SELECT id FROM users WHERE phone IN ($newPlaceholders) LIMIT 1");
    if ($chkUser) {
        $chkUser->bind_param(str_repeat('s', $newPhCount), ...$newVariants);
        $chkUser->execute();
        $resUser = $chkUser->get_result();
        if ($resUser && $resUser->num_rows > 0) {
            $chkUser->close();
            echo json_encode(['success' => false, 'message' => 'This new phone number is already registered to another account']);
            exit;
        }
        $chkUser->close();
    }

    // Update across tables
    $oldVariants = array_values(array_unique([$old10, '+91' . $old10, '91' . $old10, '0' . $old10, $oldPhone]));
    $oldPhCount = count($oldVariants);
    $oldPlaceholders = implode(',', array_fill(0, $oldPhCount, '?'));

    $conn->begin_transaction();
    try {
        $uUp = $conn->prepare("UPDATE users SET phone = ? WHERE phone IN ($oldPlaceholders) OR username IN ($oldPlaceholders)");
        if ($uUp) {
            $uUp->bind_param("s" . str_repeat('s', $oldPhCount * 2), $new10, ...array_merge($oldVariants, $oldVariants));
            $uUp->execute();
            $uUp->close();
        }

        $cUp = $conn->prepare("UPDATE customer_data SET Phone = ? WHERE Phone IN ($oldPlaceholders)");
        if ($cUp) {
            $cUp->bind_param("s" . str_repeat('s', $oldPhCount), $new10, ...$oldVariants);
            $cUp->execute();
            $cUp->close();
        }

        $dUp = $conn->prepare("UPDATE dealer_data SET phone = ? WHERE phone IN ($oldPlaceholders)");
        if ($dUp) {
            $dUp->bind_param("s" . str_repeat('s', $oldPhCount), $new10, ...$oldVariants);
            $dUp->execute();
            $dUp->close();
        }

        $sUp = $conn->prepare("UPDATE dealer_data SET support_phone = ? WHERE support_phone IN ($oldPlaceholders)");
        if ($sUp) {
            $sUp->bind_param("s" . str_repeat('s', $oldPhCount), $new10, ...$oldVariants);
            $sUp->execute();
            $sUp->close();
        }

        $vUp = $conn->prepare("UPDATE otp_codes SET verified = 1 WHERE phone = ?");
        if ($vUp) {
            $vUp->bind_param("s", $new10);
            $vUp->execute();
            $vUp->close();
        }

        $conn->commit();
        echo json_encode([
            'success'   => true,
            'message'   => 'Phone number successfully updated to ' . $new10,
            'new_phone' => $new10,
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error in change_phone: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to update phone number. Please try again.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action. Use send, verify, or change_phone.']);
