<?php
/**
 * app_otp.php — Send & Verify OTP via 2Factor.in
 * Used by the Flutter app for registration and password reset.
 *
 * Actions:
 *   POST action=send   phone=...               → sends OTP, returns {success, session_id}
 *   POST action=verify phone=... otp=... session_id=... → {success}
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

error_reporting(0);
ini_set('display_errors', 0);

define('TWO_FACTOR_API_KEY', '52672d8c-26ec-11f1-bcb0-0200cd936042');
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

@mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->connect_error]);
    exit;
}
$conn->set_charset('utf8mb4');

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

    // Call 2Factor AUTOGEN2 — it generates & sends the OTP for us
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
        echo json_encode(['success' => false, 'message' => 'SMS send error: ' . $err]);
        exit;
    }

    $data = json_decode($resp, true);
    if (!$data || ($data['Status'] ?? '') !== 'Success') {
        echo json_encode(['success' => false, 'message' => 'OTP send failed: ' . ($data['Details'] ?? $resp)]);
        exit;
    }

    $sessionId = $conn->real_escape_string($data['Details']);
    $phoneEsc  = $conn->real_escape_string($raw10);
    $typeEsc   = $conn->real_escape_string($type);
    $expires   = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));

    // Invalidate previous OTPs for this phone+type
    $conn->query("UPDATE otp_codes SET verified=1 WHERE phone='$phoneEsc' AND type='$typeEsc' AND verified=0");

    // Store new session
    $conn->query("INSERT INTO otp_codes (phone, session_id, type, expires_at)
                  VALUES ('$phoneEsc', '$sessionId', '$typeEsc', '$expires')");

    $conn->close();
    echo json_encode([
        'success'    => true,
        'session_id' => $data['Details'],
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

    $phoneEsc = $conn->real_escape_string($raw10);
    $typeEsc  = $conn->real_escape_string($type);

    $sid = $sessionId;
    $recId = 0;

    // If session ID wasn't provided, look up the latest OTP session from MySQL
    if (empty($sid)) {
        $res = $conn->query("SELECT * FROM otp_codes
                             WHERE phone='$phoneEsc' AND verified=0
                             ORDER BY id DESC LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            $sid   = $row['session_id'];
            $recId = (int)$row['id'];
        }
    }

    if (empty($sid)) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'OTP session not found. Please request a new one.']);
        exit;
    }

    // Verify directly with 2Factor API gateway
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
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Verification network error: ' . $cErr]);
        exit;
    }

    $vData = json_decode($vResp, true);

    if (($vData['Status'] ?? '') === 'Success' && stripos($vData['Details'] ?? '', 'OTP Matched') !== false) {
        if ($recId > 0) {
            $conn->query("UPDATE otp_codes SET verified=1 WHERE id=$recId");
        } else {
            $sidEsc = $conn->real_escape_string($sid);
            $conn->query("UPDATE otp_codes SET verified=1 WHERE session_id='$sidEsc'");
        }
        $conn->close();
        echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
    } else {
        $detail = $vData['Details'] ?? 'Invalid OTP';
        $conn->close();
        echo json_encode(['success' => false, 'message' => $detail . '. Please try again.']);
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
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Both current and new phone numbers are required']);
        exit;
    }

    if ($old10 === $new10) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'New phone number must be different from current phone']);
        exit;
    }

    if (strlen($new10) !== 10) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Please enter a valid 10-digit mobile number']);
        exit;
    }

    if (empty($otp)) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'OTP is required to change phone number']);
        exit;
    }

    $sid = $sessionId;
    $newPhoneEsc = $conn->real_escape_string($new10);

    if (empty($sid)) {
        $res = $conn->query("SELECT * FROM otp_codes
                             WHERE phone='$newPhoneEsc' AND verified=0
                             ORDER BY id DESC LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            $sid = $row['session_id'];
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
        // Local fallback check in otp_codes table
        $otpEsc = $conn->real_escape_string($otp);
        $localChk = $conn->query("SELECT id FROM otp_codes WHERE phone='$newPhoneEsc' AND (session_id='$sid' OR otp='$otpEsc') AND expires_at >= NOW() AND verified=0 LIMIT 1");
        if ($localChk && $localChk->num_rows > 0) {
            $verified = true;
        }
    }

    if (!$verified) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP for the new phone number. Please try again.']);
        exit;
    }

    // Check if new phone is already registered to another account
    $newVariants = array_unique([$new10, '+91'.$new10, '91'.$new10, '0'.$new10]);
    $newEscArr = array_map(fn($v) => "'" . $conn->real_escape_string($v) . "'", $newVariants);
    $newInSql = implode(',', $newEscArr);

    $chkUser = $conn->query("SELECT id FROM users WHERE phone IN ($newInSql) LIMIT 1");
    if ($chkUser && $chkUser->num_rows > 0) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'This new phone number is already registered to another account']);
        exit;
    }

    // Update old phone to new phone across tables
    $oldVariants = array_unique([$old10, '+91'.$old10, '91'.$old10, '0'.$old10, $oldPhone]);
    $oldEscArr = array_map(fn($v) => "'" . $conn->real_escape_string($v) . "'", $oldVariants);
    $oldInSql = implode(',', $oldEscArr);

    $conn->query("UPDATE users SET phone='$newPhoneEsc' WHERE phone IN ($oldInSql) OR username IN ($oldInSql)");
    $conn->query("UPDATE customer_data SET Phone='$newPhoneEsc' WHERE Phone IN ($oldInSql)");
    $conn->query("UPDATE dealer_data SET phone='$newPhoneEsc' WHERE phone IN ($oldInSql)");
    $conn->query("UPDATE dealer_data SET support_phone='$newPhoneEsc' WHERE support_phone IN ($oldInSql)");
    $conn->query("UPDATE otp_codes SET verified=1 WHERE phone='$newPhoneEsc'");

    $conn->close();
    echo json_encode([
        'success'   => true,
        'message'   => 'Phone number successfully updated to ' . $new10,
        'new_phone' => $new10,
    ]);
    exit;
}

$conn->close();
echo json_encode(['success' => false, 'message' => 'Invalid action. Use send, verify, or change_phone.']);
?>
