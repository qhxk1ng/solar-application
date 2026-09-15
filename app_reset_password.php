<?php
/**
 * app_reset_password.php — Reset password in MySQL after OTP verified
 * Called by Flutter app after app_otp.php verify succeeds.
 * Hardened with bcrypt hashing, prepared statements, db_config, and rate limiting.
 *
 * POST: phone, new_password
 * Returns: { success, message }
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

$phone   = trim((string)($_POST['phone']        ?? $body['phone']        ?? ''));
$newPass = trim((string)($_POST['new_password'] ?? $body['new_password'] ?? ''));

if (empty($phone) || empty($newPass)) {
    echo json_encode(['success' => false, 'message' => 'Phone and new_password are required']);
    exit;
}
if (strlen($newPass) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

$clean = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;

if (!checkRateLimit('reset_password_' . $raw10, 5, 600)) {
    echo json_encode(['success' => false, 'message' => 'Too many password reset attempts. Please wait 10 minutes.']);
    exit;
}

$conn = getDbConnection();

// Check if OTP was verified in the last 15 minutes
$otpCheck = $conn->prepare("SELECT id FROM otp_codes WHERE phone = ? AND verified = 1 AND expires_at >= NOW() ORDER BY id DESC LIMIT 1");
if ($otpCheck) {
    $otpCheck->bind_param("s", $raw10);
    $otpCheck->execute();
    $otpRes = $otpCheck->get_result();
    if (!$otpRes || $otpRes->num_rows === 0) {
        $otpCheck->close();
        echo json_encode(['success' => false, 'message' => 'OTP verification required before resetting password']);
        exit;
    }
    $otpRow = $otpRes->fetch_assoc();
    $otpId = (int)$otpRow['id'];
    $otpCheck->close();
}

$variants = array_values(array_unique([$phone, $clean, $raw10, '+91' . $raw10, '91' . $raw10, '0' . $raw10]));
$phCount = count($variants);
$placeholders = implode(',', array_fill(0, $phCount, '?'));
$types = str_repeat('s', $phCount * 2);

$hashed = password_hash($newPass, PASSWORD_BCRYPT);

$conn->begin_transaction();
try {
    // 1. Update users table
    $uStmt = $conn->prepare("UPDATE users SET password = ? WHERE phone IN ($placeholders) OR username IN ($placeholders)");
    if ($uStmt) {
        $uStmt->bind_param("s" . $types, $hashed, ...array_merge($variants, $variants));
        $uStmt->execute();
        $uStmt->close();
    }

    // 2. Update dealer_data (for installers)
    $dStmt = $conn->prepare("UPDATE dealer_data SET password = ? WHERE phone IN ($placeholders)");
    if ($dStmt) {
        $dStmt->bind_param("s" . str_repeat('s', $phCount), $hashed, ...$variants);
        $dStmt->execute();
        $dStmt->close();
    }

    // 3. Update customer_data (store bcrypt hash)
    $cStmt = $conn->prepare("UPDATE customer_data SET Apppass = ? WHERE Phone IN ($placeholders)");
    if ($cStmt) {
        $cStmt->bind_param("s" . str_repeat('s', $phCount), $hashed, ...$variants);
        $cStmt->execute();
        $cStmt->close();
    }

    // 4. Invalidate used OTP session
    if (isset($otpId) && $otpId > 0) {
        $delOtp = $conn->prepare("DELETE FROM otp_codes WHERE id = ?");
        if ($delOtp) {
            $delOtp->bind_param("i", $otpId);
            $delOtp->execute();
            $delOtp->close();
        }
    }

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    error_log("Password reset error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update password. Please try again.']);
    exit;
}

// 5. Sync updated password to Index Care Backend
$supportBackendUrl = getenv('SUPPORT_APP_API_URL') ?: 'https://api.indexinformatics.in/api';
$syncPayload = json_encode([
    'phone'    => $raw10,
    'password' => $newPass,
]);

$ch = @curl_init($supportBackendUrl . '/auth/sync-from-solar');
if ($ch) {
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $syncPayload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    @curl_exec($ch);
    @curl_close($ch);
}

echo json_encode([
    'success' => true,
    'message' => 'Password updated successfully',
]);
