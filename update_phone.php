<?php
/**
 * update_phone.php — Update user login & customer phone number after OTP verification
 *
 * POST parameters:
 *   old_phone  : Current 10-digit phone
 *   new_phone  : New 10-digit phone to bind
 *   otp        : 6-digit OTP code received on new_phone
 *   session_id : 2Factor session ID returned from sendOtp
 *
 * Returns JSON: { success: bool, message: string }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

error_reporting(0);
ini_set('display_errors', 0);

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

@mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit;
}
$conn->set_charset('utf8mb4');

// 1. Verify OTP for the new phone
if (!empty($otp) && !empty($sessionId)) {
    define('TWO_FACTOR_API_KEY', '52672d8c-26ec-11f1-bcb0-0200cd936042');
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
        $sEsc = $conn->real_escape_string($sessionId);
        $pEsc = $conn->real_escape_string($new10);
        $oEsc = $conn->real_escape_string($otp);
        $localChk = $conn->query("SELECT id FROM otp_codes WHERE phone='$pEsc' AND (session_id='$sEsc' OR otp='$oEsc') AND expires_at >= NOW() AND verified=0 LIMIT 1");
        if (!$localChk || $localChk->num_rows === 0) {
            $conn->close();
            echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP. Please try again.']);
            exit;
        }
    }
} else {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'OTP verification required to change phone number']);
    exit;
}

// 2. Check if new phone is already registered to another user
$newVariants = array_unique([$new10, '+91'.$new10, '91'.$new10, '0'.$new10]);
$newEscArr = array_map(fn($v) => "'" . $conn->real_escape_string($v) . "'", $newVariants);
$newInSql = implode(',', $newEscArr);

$existing = $conn->query("SELECT id FROM users WHERE phone IN ($newInSql) LIMIT 1");
if ($existing && $existing->num_rows > 0) {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'This new phone number is already associated with another account']);
    exit;
}

// 3. Update old phone to new phone across tables
$oldVariants = array_unique([$old10, '+91'.$old10, '91'.$old10, '0'.$old10, $oldPhone]);
$oldEscArr = array_map(fn($v) => "'" . $conn->real_escape_string($v) . "'", $oldVariants);
$oldInSql = implode(',', $oldEscArr);

$new10Esc = $conn->real_escape_string($new10);

// Update `users` table
$conn->query("UPDATE users SET phone='$new10Esc' WHERE phone IN ($oldInSql)");

// Update `customer_data` table
$conn->query("UPDATE customer_data SET Phone='$new10Esc' WHERE Phone IN ($oldInSql)");

// Update `dealer_data` table if exists
$conn->query("UPDATE dealer_data SET phone='$new10Esc' WHERE phone IN ($oldInSql)");
$conn->query("UPDATE dealer_data SET support_phone='$new10Esc' WHERE support_phone IN ($oldInSql)");

// Mark OTP as verified
$conn->query("UPDATE otp_codes SET verified=1 WHERE phone='$new10Esc'");

$conn->close();

echo json_encode([
    'success'   => true,
    'message'   => 'Phone number successfully updated',
    'new_phone' => $new10
]);
