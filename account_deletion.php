<?php
session_start();

// ── Config ───────────────────────────────────────────────────────
define('TWO_FACTOR_API_KEY', '52672d8c-26ec-11f1-bcb0-0200cd936042');
define('SERVICE_DELETE_KEY', 'idx-svc-del-7f3a9b2e5c1d0f4g');
define('OTP_EXPIRY_SECONDS', 600); // 10 minutes

// DB Configs
define('MYSQL_HOST', '192.168.1.10');
define('MYSQL_USER', 'admin');
define('MYSQL_PASS', 'zeroday3259');
define('MYSQL_NAME', 'dbsolar');

define('PG_HOST', '192.168.1.10');
define('PG_PORT', '5432');
define('PG_NAME', 'index_support');
define('PG_USER', 'index_user');
define('PG_PASS', 'zx10rInline4');

$step    = $_SESSION['deletion_step'] ?? 'enter_phone';
$targetApp = $_SESSION['deletion_app'] ?? ($_GET['app'] ?? 'index_cloud');
if (!in_array($targetApp, ['index_cloud', 'index_care'])) {
    $targetApp = 'index_cloud';
}

$success = '';
$error   = '';

// ── Helpers ──────────────────────────────────────────────────────
function normalisePhone(string $phone): string {
    $digits = preg_replace('/[^0-9]/', '', $phone);
    if (str_starts_with($digits, '91') && strlen($digits) >= 12) {
        $digits = substr($digits, 2);
    }
    if (str_starts_with($digits, '0') && strlen($digits) === 11) {
        $digits = substr($digits, 1);
    }
    if (strlen($digits) > 10) {
        $digits = substr($digits, -10);
    }
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    }
    return $digits;
}

function sendOtp(string $phone): array {
    $cleanPhone = normalisePhone($phone);
    $apiKey     = TWO_FACTOR_API_KEY;
    $template   = 'Forgot%20OTP';
    $url        = "https://2factor.in/API/V1/{$apiKey}/SMS/{$cleanPhone}/AUTOGEN2/{$template}";
    $ctx        = stream_context_create(['http' => ['timeout' => 10]]);
    $raw        = @file_get_contents($url, false, $ctx);
    
    // If template fails, retry with Registration OTP
    if ($raw === false) {
        $urlFallback = "https://2factor.in/API/V1/{$apiKey}/SMS/{$cleanPhone}/AUTOGEN2/Registration%20OTP";
        $raw = @file_get_contents($urlFallback, false, $ctx);
    }
    
    if ($raw === false) return ['ok' => false, 'error' => 'OTP service unavailable. Please try again.'];
    $data = json_decode($raw, true);
    if (($data['Status'] ?? '') !== 'Success') {
        return ['ok' => false, 'error' => 'Failed to send OTP: ' . ($data['Details'] ?? 'Check phone number')];
    }
    $otpValue = !empty($data['OTP']) ? (string)$data['OTP'] : (string)($data['Details'] ?? '');
    return ['ok' => true, 'otp' => $otpValue, 'session_id' => (string)($data['Details'] ?? '')];
}

function verifyOtpWithGateway(string $sessionOrOtp, string $enteredOtp): bool {
    $cleanEntered = trim($enteredOtp);
    if (empty($cleanEntered)) return false;

    // Direct numeric match
    if (preg_match('/^\d{4,8}$/', $sessionOrOtp) && $sessionOrOtp === $cleanEntered) {
        return true;
    }

    // 2Factor Session ID verification
    $apiKey = TWO_FACTOR_API_KEY;
    $verifyUrl = "https://2factor.in/API/V1/{$apiKey}/SMS/VERIFY/" . rawurlencode($sessionOrOtp) . "/" . rawurlencode($cleanEntered);
    $ctx = stream_context_create(['http' => ['timeout' => 10]]);
    $raw = @file_get_contents($verifyUrl, false, $ctx);
    if ($raw === false) return false;
    $resp = json_decode($raw, true);
    if ($resp && ($resp['Status'] ?? '') === 'Success' && str_contains(strtolower((string)($resp['Details'] ?? '')), 'otp matched')) {
        return true;
    }
    return false;
}

function getPhoneVariants(string $phone): array {
    $digits = preg_replace('/\D/', '', $phone);
    if (str_starts_with($digits, '91') && strlen($digits) >= 12) {
        $digits = substr($digits, 2);
    }
    if (str_starts_with($digits, '0') && strlen($digits) === 11) {
        $digits = substr($digits, 1);
    }
    $raw10 = (strlen($digits) >= 10) ? substr($digits, -10) : $digits;
    return array_values(array_unique([
        (string)$phone,
        $raw10,
        '+91' . $raw10,
        '91' . $raw10,
        '0' . $raw10,
        '+91 ' . $raw10,
        '+91-' . $raw10,
    ]));
}

// ── Delete strictly from Index Cloud (MySQL) ─────────────────────
function deleteFromIndexCloud(string $phone, string $email, string $dealerCode, string $reason): bool {
    $conn = new mysqli(MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_NAME);
    if ($conn->connect_error) {
        error_log('[account_deletion] MySQL connection error: ' . $conn->connect_error);
        return false;
    }

    $conn->begin_transaction();
    try {
        // Audit table
        $conn->query("CREATE TABLE IF NOT EXISTS `deletion_requests` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `app` VARCHAR(50) NOT NULL DEFAULT 'index_cloud',
            `email` VARCHAR(100), `phone` VARCHAR(20), `dealer_code` VARCHAR(50),
            `reason` TEXT, `status` VARCHAR(20) NOT NULL DEFAULT 'done',
            `requested_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $phoneEsc  = $conn->real_escape_string($phone);
        $emailEsc  = $conn->real_escape_string($email);
        $dealerEsc = $conn->real_escape_string($dealerCode);
        $reasonEsc = $conn->real_escape_string($reason);

        $conn->query("INSERT INTO deletion_requests (app, email, phone, dealer_code, reason) VALUES ('index_cloud','$emailEsc','$phoneEsc','$dealerEsc','$reasonEsc')");

        if (!empty($phone)) {
            $variants = getPhoneVariants($phone);
            $vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
            $inSql = implode(',', $vEscaped);
            $clean10 = substr(preg_replace('/\D/', '', $phone), -10);

            // 1. DELETE user login account
            $conn->query("DELETE FROM users WHERE phone IN ($inSql) OR username IN ($inSql) OR phone LIKE '%$clean10%' OR username LIKE '%$clean10%'");

            // 2. DELETE dealer profile
            $conn->query("DELETE FROM dealer_data WHERE phone IN ($inSql) OR phone LIKE '%$clean10%'");

            // 3. CLEAR personal fields from inverter telemetry
            $conn->query("UPDATE customer_data SET Phone = '', Apppass = '', Customer = '', Email = '', Appuser = '' WHERE Phone IN ($inSql) OR Phone LIKE '%$clean10%'");
            $conn->query("UPDATE inverter_data_now SET phone = '', customer = '', dealercode = '' WHERE phone IN ($inSql) OR phone LIKE '%$clean10%'");
        }

        if (!empty($email)) {
            $conn->query("DELETE FROM users WHERE email = '$emailEsc'");
            $conn->query("DELETE FROM dealer_data WHERE email = '$emailEsc'");
            $conn->query("UPDATE customer_data SET Email = '' WHERE Email = '$emailEsc'");
        }

        if (!empty($dealerCode)) {
            $conn->query("DELETE FROM dealer_data WHERE dealer_code = '$dealerEsc'");
            $conn->query("DELETE FROM users WHERE dealer_id = '$dealerEsc'");
            $conn->query("UPDATE inverter_data_now SET dealercode = '' WHERE dealercode = '$dealerEsc'");
            $conn->query("UPDATE customer_data SET Appuser = '' WHERE Appuser = '$dealerEsc'");
        }

        $conn->commit();
        $conn->close();
        return true;
    } catch (Exception $e) {
        if ($conn) {
            $conn->rollback();
            $conn->close();
        }
        error_log('[account_deletion] MySQL deletion error: ' . $e->getMessage());
        return false;
    }
}

// ── Delete strictly from Index Care (PostgreSQL) ─────────────────
function deleteFromIndexCare(string $phone, string $email, string $reason): bool {
    // 1. Call Node.js Backend API via internal service endpoint
    $endpoints = [
        'http://127.0.0.1:5000/api/users/service-delete',
        'http://localhost:5000/api/users/service-delete',
        'https://api.indexinformatics.in/api/users/service-delete',
    ];
    $body = json_encode([
        'phone'  => $phone,
        'email'  => $email,
        'reason' => $reason,
    ]);

    foreach ($endpoints as $url) {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 6,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'X-Service-Key: ' . SERVICE_DELETE_KEY,
                ],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);
            $raw = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($raw && ($httpCode === 200 || $httpCode === 201)) {
                $data = json_decode($raw, true);
                if (!empty($data['success'])) {
                    error_log("[account_deletion] Deleted from Index Care backend via $url");
                    return true;
                }
            } else {
                error_log("[account_deletion] Backend call to $url failed with HTTP $httpCode: $raw");
            }
        }
    }

    // 2. Direct PostgreSQL fallback if pdo_pgsql extension is loaded in PHP
    if (extension_loaded('pdo_pgsql')) {
        try {
            $dsn = "pgsql:host=" . PG_HOST . ";port=" . PG_PORT . ";dbname=" . PG_NAME;
            $pdo = new PDO($dsn, PG_USER, PG_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            $variants = getPhoneVariants($phone);
            $placeholders = implode(',', array_fill(0, count($variants), '?'));

            $stmt = $pdo->prepare("SELECT id FROM \"User\" WHERE \"phoneNumber\" IN ($placeholders) LIMIT 1");
            $stmt->execute($variants);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $delStmt = $pdo->prepare("DELETE FROM \"User\" WHERE id = ?");
                $delStmt->execute([$user['id']]);
                error_log("[account_deletion] Deleted via PDO direct pgsql for phone: $phone");
            }
            return true;
        } catch (Exception $e) {
            error_log('[account_deletion] PostgreSQL direct PDO fallback error: ' . $e->getMessage());
        }
    }

    error_log("[account_deletion] Could not complete Index Care deletion for phone: $phone");
    return false;
}

// ── Pre-fill from URL params ─────────────────────────────────────
$prefillPhone      = isset($_GET['phone'])       ? trim($_GET['phone'])       : '';
$prefillEmail      = isset($_GET['email'])       ? trim($_GET['email'])       : '';
$prefillDealerCode = isset($_GET['dealer_code']) ? trim($_GET['dealer_code']) : '';

if (!empty($prefillDealerCode) && empty($prefillPhone)) {
    $connLookup = new mysqli(MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_NAME);
    if (!$connLookup->connect_error) {
        $codeEsc = $connLookup->real_escape_string($prefillDealerCode);
        $resL = $connLookup->query("SELECT phone, email FROM dealer_data WHERE dealer_code = '$codeEsc' LIMIT 1");
        if ($resL && $rowL = $resL->fetch_assoc()) {
            if (empty($prefillPhone) && !empty($rowL['phone'])) $prefillPhone = $rowL['phone'];
            if (empty($prefillEmail) && !empty($rowL['email'])) $prefillEmail = $rowL['email'];
        }
        $connLookup->close();
    }
}

// ── POST handling ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? '');

    // ── STEP 1: Send OTP ─────────────────────────────────────────
    if ($action === 'send_otp') {
        $targetApp  = in_array($_POST['app'] ?? '', ['index_cloud', 'index_care']) ? $_POST['app'] : 'index_cloud';
        $phone      = trim($_POST['phone'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $dealerCode = trim($_POST['dealer_code'] ?? '');
        $reason     = trim($_POST['reason'] ?? '');

        $sendToPhone = $phone;

        if ($targetApp === 'index_cloud') {
            if (empty($sendToPhone) && !empty($dealerCode)) {
                $conn = new mysqli(MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_NAME);
                if (!$conn->connect_error) {
                    $codeEsc = $conn->real_escape_string($dealerCode);
                    $res = $conn->query("SELECT phone FROM dealer_data WHERE dealer_code = '$codeEsc' LIMIT 1");
                    if ($res && $row = $res->fetch_assoc()) {
                        $sendToPhone = $row['phone'] ?? '';
                    }
                    $conn->close();
                }
            }

            if (empty($sendToPhone) && !empty($email)) {
                $conn = new mysqli(MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_NAME);
                if (!$conn->connect_error) {
                    $emailEsc = $conn->real_escape_string($email);
                    $res = $conn->query("SELECT phone FROM users WHERE email = '$emailEsc' LIMIT 1");
                    if ($res && $row = $res->fetch_assoc()) {
                        $sendToPhone = $row['phone'] ?? '';
                    }
                    if (empty($sendToPhone)) {
                        $res2 = $conn->query("SELECT phone FROM dealer_data WHERE email = '$emailEsc' LIMIT 1");
                        if ($res2 && $row2 = $res2->fetch_assoc()) {
                            $sendToPhone = $row2['phone'] ?? '';
                        }
                    }
                    $conn->close();
                }
            }
        } else {
            // Index Care phone lookup
            if (empty($sendToPhone) && !empty($email)) {
                try {
                    $dsn = "pgsql:host=" . PG_HOST . ";port=" . PG_PORT . ";dbname=" . PG_NAME;
                    $pdo = new PDO($dsn, PG_USER, PG_PASS);
                    $stmt = $pdo->prepare("SELECT \"phoneNumber\" FROM \"User\" WHERE email = ? LIMIT 1");
                    $stmt->execute([$email]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $sendToPhone = $row['phoneNumber'] ?? '';
                    }
                } catch (Exception $e) {}
            }
        }

        if (empty($phone) && empty($email) && empty($dealerCode)) {
            $error = 'Please enter your registered phone number or email address.';
        } elseif (empty($sendToPhone)) {
            $error = 'No phone number found for this account. Please enter your 10-digit phone number.';
        } else {
            $result = sendOtp($sendToPhone);
            if (!$result['ok']) {
                $error = $result['error'];
            } else {
                $_SESSION['deletion_step']       = 'verify_otp';
                $_SESSION['deletion_app']        = $targetApp;
                $_SESSION['deletion_otp']        = $result['otp'];
                $_SESSION['deletion_otp_time']   = time();
                $_SESSION['deletion_phone']      = $phone ?: $sendToPhone;
                $_SESSION['deletion_email']      = $email;
                $_SESSION['deletion_dealer']     = $dealerCode;
                $_SESSION['deletion_reason']     = $reason;
                $_SESSION['deletion_send_phone'] = $sendToPhone;
                $step = 'verify_otp';
            }
        }
    }

    // ── STEP 2: Verify OTP ───────────────────────────────────────
    elseif ($action === 'verify_otp') {
        $enteredOtp  = trim($_POST['otp'] ?? '');
        $targetApp   = $_SESSION['deletion_app'] ?? 'index_cloud';
        $phone       = trim($_POST['phone'] ?? ($_SESSION['deletion_phone'] ?? ''));
        $email       = trim($_POST['email'] ?? ($_SESSION['deletion_email'] ?? ''));
        $dealerCode  = trim($_POST['dealer_code'] ?? ($_SESSION['deletion_dealer'] ?? ''));
        $reason      = trim($_POST['reason'] ?? ($_SESSION['deletion_reason'] ?? ''));
        $sendToPhone = trim($_POST['send_phone'] ?? ($_SESSION['deletion_send_phone'] ?? $phone));
        $expectedOtp = trim($_POST['session_otp'] ?? ($_SESSION['deletion_otp'] ?? ''));
        $otpTime     = (int)($_POST['session_otp_time'] ?? ($_SESSION['deletion_otp_time'] ?? 0));

        if (empty($enteredOtp)) {
            $error = 'Please enter the OTP sent to your phone.';
            $step  = 'verify_otp';
        } elseif (empty($expectedOtp)) {
            $error = 'Session expired. Please start again.';
            $step  = 'enter_phone';
            session_unset();
        } elseif (time() - $otpTime > OTP_EXPIRY_SECONDS) {
            $error = 'OTP has expired (10 min). Please request a new one.';
        } elseif (!verifyOtpWithGateway($expectedOtp, $enteredOtp)) {
            $error = 'Incorrect OTP. Please try again.';
            $step  = 'verify_otp';
        } else {
            // OTP verified — perform deletion strictly on selected app
            if ($targetApp === 'index_cloud') {
                $deleteOk = deleteFromIndexCloud($phone, $email, $dealerCode, $reason);
            } else {
                $deleteOk = deleteFromIndexCare($phone, $email, $reason);
            }

            if (!$deleteOk) {
                $error = 'Deletion failed. Please contact support@indexinformatics.com for assistance.';
                $step  = 'verify_otp';
            } else {
                $appName = ($targetApp === 'index_cloud') ? 'Index Cloud (Solar App)' : 'Index Care (Support App)';
                session_unset();
                session_destroy();
                $success = "Your $appName account has been permanently deleted. Your data in other applications remains untouched.";
                $step    = 'done';
            }
        }
    }

    // ── Resend OTP ───────────────────────────────────────────────
    elseif ($action === 'resend_otp') {
        $sendToPhone = $_SESSION['deletion_send_phone'] ?? '';
        if (empty($sendToPhone)) {
            $error = 'Session expired. Please start again.';
            $step  = 'enter_phone';
        } else {
            $result = sendOtp($sendToPhone);
            if ($result['ok']) {
                $_SESSION['deletion_otp']      = $result['otp'];
                $_SESSION['deletion_otp_time'] = time();
                $step = 'verify_otp';
            } else {
                $error = $result['error'];
                $step  = 'verify_otp';
            }
        }
    }

    // ── Reset ────────────────────────────────────────────────────
    elseif ($action === 'start_over') {
        session_unset();
        session_destroy();
        header('Location: account_deletion.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Deletion Portal — Index Informatics</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #0a1128 0%, #1c2541 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            color: #1e293b;
        }
        .card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.35);
            width: 100%;
            max-width: 520px;
            overflow: hidden;
            animation: rise .45s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes rise { from{opacity:0;transform:translateY(18px)} to{opacity:1;transform:none} }

        .header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            padding: 24px 28px 20px;
            color: #ffffff;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .brand-badge {
            display: inline-block;
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 10px;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        .header h1 { font-size: 22px; font-weight: 800; letter-spacing: -0.5px; }
        .header p { font-size: 13px; color: #94a3b8; margin-top: 4px; }

        /* Steps */
        .steps {
            display: flex;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 28px;
            gap: 8px;
            align-items: center;
        }
        .step {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #94a3b8;
        }
        .step.active { color: #dc2626; }
        .step.done   { color: #16a34a; }
        .step-dot {
            width: 24px; height: 24px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 800;
            background: #e2e8f0; color: #64748b;
        }
        .step.active .step-dot { background: #dc2626; color: #fff; box-shadow: 0 0 10px rgba(220,38,38,0.35); }
        .step.done   .step-dot { background: #16a34a; color: #fff; }
        .step-sep { flex: 1; height: 2px; background: #e2e8f0; border-radius: 2px; }
        .step.done + .step-sep { background: #16a34a; }

        /* Body */
        .body { padding: 28px; }
        h2 { font-size: 19px; font-weight: 800; color: #0f172a; margin-bottom: 6px; }
        .subtitle { font-size: 13.5px; color: #64748b; margin-bottom: 20px; line-height: 1.55; }

        /* App Selection Tabs */
        .app-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }
        .app-tab {
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px 12px;
            text-align: center;
            cursor: pointer;
            transition: all .2s;
            background: #f8fafc;
            user-select: none;
        }
        .app-tab:hover {
            border-color: #cbd5e1;
            background: #f1f5f9;
        }
        .app-tab.active {
            border-color: #dc2626;
            background: #fef2f2;
            box-shadow: 0 0 0 3px rgba(220,38,38,0.12);
        }
        .app-tab .icon { font-size: 24px; margin-bottom: 4px; }
        .app-tab .title { font-size: 14px; font-weight: 700; color: #0f172a; }
        .app-tab .desc { font-size: 11px; color: #64748b; margin-top: 2px; }

        /* Alerts */
        .alert {
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.55;
        }
        .alert-error   { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-left:4px solid #dc2626; }
        .alert-warning { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-left:4px solid #f59e0b; }
        .alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; border-left:4px solid #16a34a; text-align:center; }

        /* Form elements */
        .field { margin-bottom: 18px; }
        .field label { display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px; }
        .field input, .field textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            font-size: 15px;
            color: #0f172a;
            background: #f8fafc;
            font-family: inherit;
            transition: all .2s;
            outline: none;
        }
        .field input:focus, .field textarea:focus {
            border-color: #dc2626;
            background: #fff;
            box-shadow: 0 0 0 3.5px rgba(220,38,38,0.12);
        }
        .field textarea { resize:vertical; min-height:75px; }
        .field .hint { font-size:11.5px; color:#94a3b8; margin-top:5px; }

        /* OTP Input */
        .otp-input {
            width: 100%;
            padding: 16px;
            border: 2px solid #cbd5e1;
            border-radius: 14px;
            font-size: 32px;
            font-weight: 800;
            letter-spacing: 14px;
            text-align: center;
            color: #0f172a;
            background: #f8fafc;
            outline: none;
            transition: all .2s;
        }
        .otp-input:focus {
            border-color: #dc2626;
            background:#fff;
            box-shadow: 0 0 0 4px rgba(220,38,38,0.15);
        }

        /* Buttons */
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(220,38,38,0.3);
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #b91c1c 0%, #991b1b 100%);
            box-shadow: 0 6px 18px rgba(220,38,38,0.4);
            transform: translateY(-1px);
        }
        .btn-ghost {
            background: none;
            color: #3b82f6;
            font-size: 13px;
            font-weight: 600;
            padding: 8px;
            margin-top: 10px;
            width: auto;
            display: inline-block;
        }
        .btn-ghost:hover { text-decoration: underline; color: #1d4ed8; }

        .footer {
            text-align: center;
            padding: 16px 28px 24px;
            border-top: 1px solid #f1f5f9;
            font-size: 12px;
            color: #94a3b8;
            line-height: 1.8;
            background: #f8fafc;
        }
        .footer a { color: #3b82f6; text-decoration: none; font-weight: 600; }
        .footer a:hover { text-decoration: underline; }

        @media (max-width: 480px) {
            .body { padding: 20px; }
            .otp-input { font-size: 24px; letter-spacing: 8px; }
        }
    </style>
</head>
<body>
<div class="card">

    <div class="header">
        <span class="brand-badge">Separate Account Deletion</span>
        <h1>Account Deletion Portal</h1>
        <p>Index Cloud (Solar) &amp; Index Care (Support)</p>
    </div>

    <?php
    $stepIdx = 1;
    if ($step === 'verify_otp') {
        $stepIdx = 2;
    } elseif ($step === 'done') {
        $stepIdx = 3;
    }
    function renderStep(int $n, string $label, int $stepIdx): string {
        $cls = $stepIdx > $n ? 'done' : ($stepIdx === $n ? 'active' : '');
        $dot = $stepIdx > $n ? '✓' : (string)$n;
        return '<div class="step ' . $cls . '"><div class="step-dot">' . $dot . '</div><span>' . $label . '</span></div>';
    }
    ?>
    <div class="steps">
        <?= renderStep(1, 'Select & Verify', $stepIdx) ?>
        <div class="step-sep <?= $stepIdx >= 2 ? 'done' : '' ?>"></div>
        <?= renderStep(2, 'Enter OTP', $stepIdx) ?>
        <div class="step-sep <?= $stepIdx >= 3 ? 'done' : '' ?>"></div>
        <?= renderStep(3, 'Deleted', $stepIdx) ?>
    </div>

    <div class="body">

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php /* ── STEP 1: Enter phone & select app ── */ if ($step === 'enter_phone'): ?>

            <h2>Select Account to Delete</h2>
            <p class="subtitle">Index Cloud and Index Care accounts are completely separate. Please select the specific application account you wish to delete.</p>

            <form method="POST" id="deleteForm">
                <input type="hidden" name="action" value="send_otp">
                <input type="hidden" name="app" id="selectedAppInput" value="<?= htmlspecialchars($targetApp) ?>">

                <label style="display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:8px;">Target Application</label>
                <div class="app-selector">
                    <div class="app-tab <?= $targetApp === 'index_cloud' ? 'active' : '' ?>" onclick="selectApp('index_cloud')">
                        <div class="icon">☀️</div>
                        <div class="title">Index Cloud</div>
                        <div class="desc">Solar app, inverter plants &amp; dealers</div>
                    </div>
                    <div class="app-tab <?= $targetApp === 'index_care' ? 'active' : '' ?>" onclick="selectApp('index_care')">
                        <div class="icon">🛠️</div>
                        <div class="title">Index Care</div>
                        <div class="desc">Service, warranty &amp; support tickets</div>
                    </div>
                </div>

                <div class="alert alert-warning" id="appNotice">
                    <?php if ($targetApp === 'index_care'): ?>
                        <strong>🛠️ Index Care Deletion:</strong> This will delete your customer/installer profile, warranty registrations, and service tickets in Index Care. Your Index Cloud account will NOT be affected.
                    <?php else: ?>
                        <strong>☀️ Index Cloud Deletion:</strong> This will delete your solar login and plant assignments in Index Cloud. Your Index Care account will NOT be affected.
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="phone">Registered Mobile Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="e.g. 9876543210"
                           value="<?= htmlspecialchars($prefillPhone ?: ($_POST['phone'] ?? '')) ?>"
                           autocomplete="tel" required autofocus>
                    <p class="hint">10-digit mobile number registered with the selected app</p>
                </div>

                <div class="field" id="dealerField" style="<?= $targetApp === 'index_care' ? 'display:none;' : '' ?>">
                    <label for="dealer_code">Dealer Code (for installers/dealers only)</label>
                    <input type="text" id="dealer_code" name="dealer_code" placeholder="e.g. DLR-1234"
                           value="<?= htmlspecialchars($prefillDealerCode ?: ($_POST['dealer_code'] ?? '')) ?>"
                           autocomplete="off">
                </div>

                <div class="field">
                    <label for="email">Registered Email (optional)</label>
                    <input type="email" id="email" name="email" placeholder="name@example.com"
                           value="<?= htmlspecialchars($prefillEmail ?: ($_POST['email'] ?? '')) ?>"
                           autocomplete="email">
                </div>

                <div class="field">
                    <label for="reason">Reason for deletion (optional)</label>
                    <textarea id="reason" name="reason" placeholder="Help us improve: why are you deleting your account?"><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Send Verification OTP →
                </button>
            </form>

            <script>
                function selectApp(app) {
                    document.getElementById('selectedAppInput').value = app;
                    document.querySelectorAll('.app-tab').forEach(el => el.classList.remove('active'));
                    if (app === 'index_cloud') {
                        document.querySelectorAll('.app-tab')[0].classList.add('active');
                        document.getElementById('dealerField').style.display = 'block';
                        document.getElementById('appNotice').innerHTML = '<strong>☀️ Index Cloud Deletion:</strong> This will delete your solar login and plant assignments in Index Cloud. Your Index Care account will NOT be affected.';
                    } else {
                        document.querySelectorAll('.app-tab')[1].classList.add('active');
                        document.getElementById('dealerField').style.display = 'none';
                        document.getElementById('appNotice').innerHTML = '<strong>🛠️ Index Care Deletion:</strong> This will delete your customer/installer profile, warranty registrations, and service tickets in Index Care. Your Index Cloud account will NOT be affected.';
                    }
                }
            </script>

        <?php /* ── STEP 2: Verify OTP ── */ elseif ($step === 'verify_otp'): ?>

            <h2>Verify Your Mobile Number</h2>
            <p class="subtitle">We have sent a 6-digit OTP to <strong><?= htmlspecialchars($_SESSION['deletion_send_phone'] ?? '') ?></strong> to confirm deletion of your <strong><?= ($_SESSION['deletion_app'] ?? '') === 'index_care' ? 'Index Care' : 'Index Cloud' ?></strong> account.</p>

            <form method="POST">
                <input type="hidden" name="action" value="verify_otp">
                <input type="hidden" name="session_otp" value="<?= htmlspecialchars($_SESSION['deletion_otp'] ?? '') ?>">
                <input type="hidden" name="session_otp_time" value="<?= (int)($_SESSION['deletion_otp_time'] ?? 0) ?>">

                <div class="field">
                    <input type="text" class="otp-input" name="otp" maxlength="8"
                           placeholder="••••••" autocomplete="one-time-code" autofocus required>
                    <p class="hint" style="text-align:center;">Enter the 6-digit verification code</p>
                </div>

                <button type="submit" class="btn btn-primary">
                    Confirm &amp; Permanently Delete Account
                </button>
            </form>

            <div style="display:flex; justify-content:space-between; margin-top:16px;">
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="resend_otp">
                    <button type="submit" class="btn-ghost">Resend OTP</button>
                </form>

                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="start_over">
                    <button type="submit" class="btn-ghost" style="color:#64748b;">Change App / Number</button>
                </form>
            </div>

        <?php /* ── STEP 3: Done ── */ elseif ($step === 'done'): ?>

            <div style="text-align:center; padding:10px 0;">
                <div style="font-size:56px; margin-bottom:16px;">✅</div>
                <h2>Account Deleted Successfully</h2>
                <div class="alert alert-success" style="margin-top:16px;">
                    <?= htmlspecialchars($success) ?>
                </div>
                <p style="font-size:13px; color:#64748b; margin-top:20px; line-height:1.6;">
                    Your account has been deleted. If you need to access our services in the future, you can register a new account at any time.
                </p>
                <div style="margin-top:24px;">
                    <a href="account_deletion.php" class="btn btn-primary" style="text-decoration:none; display:inline-flex; width:auto; padding:12px 24px;">
                        Done
                    </a>
                </div>
            </div>

        <?php endif; ?>

    </div>

    <div class="footer">
        <p>Index Informatics Systems Pvt. Ltd. • <a href="privacy_policy.php">Privacy Policy</a></p>
    </div>

</div>
</body>
</html>
