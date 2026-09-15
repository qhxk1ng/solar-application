<?php
/**
 * update_phone.php — Update user login & customer phone number after OTP verification
 * Hardened with db_config, prepared statements, rate limiting, and CORS headers.
 *
 * POST parameters:
 *   old_phone  : Current 10-digit phone
 *   new_phone  : New 10-digit phone to bind
 *   otp        : 6-digit OTP code received on new_phone
 *   session_id : 2Factor session ID returned from sendOtp
 *
 * Returns JSON: { success: bool, message: string, new_phone?: string }
 */

header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true) ?: [];

$oldPhone  = trim((string)($_POST['old_phone']  ?? $body['old_phone']  ?? ''));
$newPhone  = trim((string)($_POST['new_phone']  ?? $body['new_phone']  ?? ''));
$otp       = trim((string)($_POST['otp']        ?? $body['otp']        ?? ''));
$sessionId = trim((string)($_POST['session_id'] ?? $body['session_id'] ?? ''));

function clean10($p) {
    $d = preg_replace('/\D/', '', $p);
    return (strlen($d) >= 10) ? substr($d, -10) : $d;
}

$old10 = clean10($oldPhone);
$new10 = clean10($newPhone);

if (empty($old10) || empty($new10)) {
    echo json_encode(['success' => false, 'message' => 'Both current and new phone numbers are required']);
    exit;
}

if ($old10 === $new10) {
    echo json_encode(['success' => false, 'message' => 'New phone number must be different from current phone number']);
    exit;
}

if (strlen($new10) < 10) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid 10-digit new phone number']);
    exit;
}

if (!checkRateLimit('update_phone_' . $old10, 5, 600)) {
    echo json_encode(['success' => false, 'message' => 'Too many phone update attempts. Please try again in 10 minutes.']);
    exit;
}

$conn = getDbConnection();

// 1. Verify OTP for the new phone
if (!empty($otp) && !empty($sessionId)) {
    $url = "https://2factor.in/API/V1/" . TWO_FACTOR_API_KEY . "/SMS/VERIFY/" . urlencode($sessionId) . "/" . urlencode($otp);
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($resp, true);
    if (!$data || ($data['Status'] ?? '') !== 'Success') {
        // Fallback: check local otp_codes table
        $localChk = $conn->prepare("SELECT id FROM otp_codes WHERE phone = ? AND (session_id = ? OR otp = ?) AND expires_at >= NOW() AND verified = 0 LIMIT 1");
        if ($localChk) {
            $localChk->bind_param("sss", $new10, $sessionId, $otp);
            $localChk->execute();
            $resLocal = $localChk->get_result();
            if (!$resLocal || $resLocal->num_rows === 0) {
                $localChk->close();
                echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP. Please try again.']);
                exit;
            }
            $localChk->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP. Please try again.']);
            exit;
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'OTP verification required to change phone number']);
    exit;
}

// 2. Check if new phone is already registered to another user
$newVariants = array_values(array_unique([$new10, '+91' . $new10, '91' . $new10, '0' . $new10]));
$newPhCount = count($newVariants);
$newPlaceholders = implode(',', array_fill(0, $newPhCount, '?'));

$chkStmt = $conn->prepare("SELECT id FROM users WHERE phone IN ($newPlaceholders) LIMIT 1");
if ($chkStmt) {
    $chkStmt->bind_param(str_repeat('s', $newPhCount), ...$newVariants);
    $chkStmt->execute();
    $resChk = $chkStmt->get_result();
    if ($resChk && $resChk->num_rows > 0) {
        $chkStmt->close();
        echo json_encode(['success' => false, 'message' => 'This new phone number is already associated with another account']);
        exit;
    }
    $chkStmt->close();
}

// 3. Update old phone to new phone across tables
$oldVariants = array_values(array_unique([$old10, '+91' . $old10, '91' . $old10, '0' . $old10, $oldPhone]));
$oldPhCount = count($oldVariants);
$oldPlaceholders = implode(',', array_fill(0, $oldPhCount, '?'));

$conn->begin_transaction();

try {
    // Update `users` table
    $uStmt = $conn->prepare("UPDATE users SET phone = ? WHERE phone IN ($oldPlaceholders)");
    if ($uStmt) {
        $uStmt->bind_param("s" . str_repeat('s', $oldPhCount), $new10, ...$oldVariants);
        $uStmt->execute();
        $uStmt->close();
    }

    // Update `customer_data` table
    $cStmt = $conn->prepare("UPDATE customer_data SET Phone = ? WHERE Phone IN ($oldPlaceholders)");
    if ($cStmt) {
        $cStmt->bind_param("s" . str_repeat('s', $oldPhCount), $new10, ...$oldVariants);
        $cStmt->execute();
        $cStmt->close();
    }

    // Update `dealer_data` table if exists
    $dStmt1 = $conn->prepare("UPDATE dealer_data SET phone = ? WHERE phone IN ($oldPlaceholders)");
    if ($dStmt1) {
        $dStmt1->bind_param("s" . str_repeat('s', $oldPhCount), $new10, ...$oldVariants);
        $dStmt1->execute();
        $dStmt1->close();
    }

    $dStmt2 = $conn->prepare("UPDATE dealer_data SET support_phone = ? WHERE support_phone IN ($oldPlaceholders)");
    if ($dStmt2) {
        $dStmt2->bind_param("s" . str_repeat('s', $oldPhCount), $new10, ...$oldVariants);
        $dStmt2->execute();
        $dStmt2->close();
    }

    // Mark OTP as verified
    $vStmt = $conn->prepare("UPDATE otp_codes SET verified = 1 WHERE phone = ?");
    if ($vStmt) {
        $vStmt->bind_param("s", $new10);
        $vStmt->execute();
        $vStmt->close();
    }

    $conn->commit();

    echo json_encode([
        'success'   => true,
        'message'   => 'Phone number successfully updated',
        'new_phone' => $new10
    ]);

} catch (Exception $e) {
    $conn->rollback();
    error_log("Error updating phone: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Unable to update phone number. Please try again.'
    ]);
}
