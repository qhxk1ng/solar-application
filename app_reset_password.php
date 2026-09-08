<?php
/**
 * app_reset_password.php — Reset password in MySQL after OTP verified
 * Called by Flutter app after app_otp.php verify succeeds.
 *
 * POST: phone, new_password
 * Returns: { success, message }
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

$phone    = trim((string)($_POST['phone']        ?? $body['phone']        ?? ''));
$newPass  = trim((string)($_POST['new_password'] ?? $body['new_password'] ?? ''));

if (empty($phone) || empty($newPass)) {
    echo json_encode(['success' => false, 'message' => 'Phone and new_password are required']);
    exit;
}
if (strlen($newPass) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

$conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
$conn->set_charset('utf8mb4');

$clean = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
$variants = array_values(array_unique([$phone, $raw10, '+91'.$raw10, '91'.$raw10, '0'.$raw10]));
$vEsc = [];
foreach ($variants as $v) {
    $vEsc[] = "'" . $conn->real_escape_string($v) . "'";
}
$inSql = implode(',', $vEsc);

$hashed  = password_hash($newPass, PASSWORD_BCRYPT);
$hashEsc = $conn->real_escape_string($hashed);
$passEsc = $conn->real_escape_string($newPass); // plain for Apppass in customer_data

// Update in users table
$conn->query("UPDATE users SET password = '$hashEsc' WHERE phone IN ($inSql) OR username IN ($inSql)");

// Update in dealer_data (for installers)
$conn->query("UPDATE dealer_data SET password = '$hashEsc' WHERE phone IN ($inSql)");

// Update plain-text Apppass in customer_data (legacy)
$conn->query("UPDATE customer_data SET Apppass = '$passEsc' WHERE Phone IN ($inSql)");
$conn->query("UPDATE inverter_data_now SET password = NULL WHERE phone IN ($inSql)");

$affected = $conn->affected_rows;
$conn->close();

// ── Sync updated password to Index Care Backend ──
$supportBackendUrl = getenv('SUPPORT_APP_API_URL') ?: 'https://api.indexinformatics.in/api';
$syncPayload = json_encode([
    'phone'    => $raw10,
    'password' => $newPass,
]);

$ch = curl_init($supportBackendUrl . '/auth/sync-from-solar');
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
?>
