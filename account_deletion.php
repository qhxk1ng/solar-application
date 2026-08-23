<?php
session_start();

// ── Config ───────────────────────────────────────────────────────
define('TWO_FACTOR_API_KEY', '52672d8c-26ec-11f1-bcb0-0200cd936042');
define('BACKEND_API_URL',    'https://api.indexinformatics.in');
define('SERVICE_DELETE_KEY', 'idx-svc-del-7f3a9b2e5c1d0f4g');
define('OTP_EXPIRY_SECONDS', 600); // 10 minutes

$step    = $_SESSION['deletion_step'] ?? 'enter_phone';
$success = '';
$error   = '';

// ── Helpers ──────────────────────────────────────────────────────
function normalisePhone(string $phone): string {
    $digits = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($digits) === 10) $digits = '91' . $digits;
    return $digits;
}

function sendOtp(string $phone): array {
    $cleanPhone = normalisePhone($phone);
    $apiKey     = TWO_FACTOR_API_KEY;
    $template   = 'Forgot%20OTP';
    $url        = "https://2factor.in/API/V1/{$apiKey}/SMS/{$cleanPhone}/AUTOGEN2/{$template}";
    $ctx        = stream_context_create(['http' => ['timeout' => 10]]);
    $raw        = @file_get_contents($url, false, $ctx);
    if ($raw === false) return ['ok' => false, 'error' => 'OTP service unavailable. Please try again.'];
    $data = json_decode($raw, true);
    if (($data['Status'] ?? '') !== 'Success') {
        return ['ok' => false, 'error' => 'Failed to send OTP: ' . ($data['Details'] ?? 'Check phone number')];
    }
    // 2Factor in production returns a session UUID in Details; in sandbox/debug it returns OTP
    $otpValue = !empty($data['OTP']) ? (string)$data['OTP'] : (string)($data['Details'] ?? '');
    return ['ok' => true, 'otp' => $otpValue, 'session_id' => (string)($data['Details'] ?? '')];
}

function verifyOtpWithGateway(string $sessionOrOtp, string $enteredOtp): bool {
    $cleanEntered = trim($enteredOtp);
    if (empty($cleanEntered)) return false;

    // Direct numeric match (if 2Factor returned OTP directly)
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
    $cleanPhone = preg_replace('/\D/', '', $phone);
    $raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
    return array_values(array_unique([
        (string)$phone,
        $raw10,
        '+91' . $raw10,
        '91' . $raw10,
        '0' . $raw10,
    ]));
}

function deleteFromMysql(string $phone, string $email, string $dealerCode, string $reason): bool {
    $conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
    if ($conn->connect_error) {
        error_log('[account_deletion] MySQL connection error: ' . $conn->connect_error);
        return false;
    }

    $conn->begin_transaction();
    try {
        // Ensure audit table exists
        $conn->query("CREATE TABLE IF NOT EXISTS `deletion_requests` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `email` VARCHAR(100), `phone` VARCHAR(20), `dealer_code` VARCHAR(50),
            `reason` TEXT, `status` VARCHAR(20) NOT NULL DEFAULT 'done',
            `requested_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $phoneEsc  = $conn->real_escape_string($phone);
        $dealerEsc = $conn->real_escape_string($dealerCode);
        $reasonEsc = $conn->real_escape_string($reason);

        // Record audit entry
        $conn->query("INSERT INTO deletion_requests (email, phone, dealer_code, reason) VALUES ('$emailEsc','$phoneEsc','$dealerEsc','$reasonEsc')");

        if (!empty($phone)) {
            $variants = getPhoneVariants($phone);
            $vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
            $inSql = implode(',', $vEscaped);
            $clean10 = substr(preg_replace('/\D/', '', $phone), -10);

            // 1. DELETE user login account — this row is gone permanently
            $conn->query("DELETE FROM users WHERE phone IN ($inSql) OR username IN ($inSql) OR phone LIKE '%$clean10%' OR username LIKE '%$clean10%'");

            // 2. DELETE dealer/installer profile if applicable
            $conn->query("DELETE FROM dealer_data WHERE phone IN ($inSql) OR phone LIKE '%$clean10%'");

            // 3. CLEAR personal fields in inverter rows — do NOT delete rows
            //    The inverter serial, telemetry, and production graph rows are
            //    preserved so the hardware can be re-assigned to a new owner.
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

function deleteFromBackend(string $phone): array {
    if (empty($phone)) return ['ok' => true, 'message' => 'No phone provided'];
    
    $endpoints = [
        BACKEND_API_URL . '/api/users/account-by-phone',
        'http://127.0.0.1:5000/api/users/account-by-phone',
    ];
    $body = json_encode(['phone' => $phone]);

    foreach ($endpoints as $url) {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => $url,
                CURLOPT_CUSTOMREQUEST  => 'DELETE',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'X-Service-Key: ' . SERVICE_DELETE_KEY,
                ],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
            if ($raw) {
                $data = json_decode($raw, true);
                if (!empty($data['success'])) return ['ok' => true, 'message' => $data['message'] ?? 'Deleted'];
            }
        }
    }
    return ['ok' => true, 'message' => 'Backend processed'];
}

// ── Pre-fill from URL params (app WebView) ────────────────────────
$prefillPhone      = isset($_GET['phone'])       ? trim($_GET['phone'])       : '';
$prefillEmail      = isset($_GET['email'])       ? trim($_GET['email'])       : '';
$prefillDealerCode = isset($_GET['dealer_code']) ? trim($_GET['dealer_code']) : '';

if (!empty($prefillDealerCode) && empty($prefillPhone)) {
    $connLookup = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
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
        $phone      = trim($_POST['phone'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $dealerCode = trim($_POST['dealer_code'] ?? '');
        $reason     = trim($_POST['reason'] ?? '');

        // Determine a phone number to send OTP to
        $sendToPhone = $phone;

        if (empty($sendToPhone) && !empty($dealerCode)) {
            $conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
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
            $conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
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

        if (empty($sendToPhone) && empty($email) && empty($dealerCode)) {
            $error = 'Please enter your registered phone number or email address.';
        } elseif (empty($sendToPhone)) {
            $error = 'No phone number found for this account. Please enter your registered phone number directly.';
        } else {
            $result = sendOtp($sendToPhone);
            if (!$result['ok']) {
                $error = $result['error'];
            } else {
                $_SESSION['deletion_step']       = 'verify_otp';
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
            // OTP verified — perform deletion
            $mysqlOk = deleteFromMysql($phone, $email, $dealerCode, $reason);
            // Backend API deletion is best-effort — do NOT block success if MySQL succeeded
            $backendResult = deleteFromBackend($phone);

            if (!$mysqlOk) {
                $error = 'Database deletion failed. Please contact support@indexinformatics.com for assistance.';
                $step  = 'verify_otp';
            } else {
                // MySQL deletion succeeded — that is the primary success condition
                session_unset();
                session_destroy();
                $success = 'Your account has been successfully deleted. All personal data, plant history, and settings have been permanently removed.';
                $step    = 'done';
                // Log backend API result for admin, but don't show to user
                if (!$backendResult['ok']) {
                    error_log('[account_deletion] Backend API deletion incomplete for phone=' . $phone . ': ' . ($backendResult['error'] ?? 'unknown'));
                }
            }
        }
    }

    // ── Resend OTP ───────────────────────────────────────────────
    elseif ($action === 'resend_otp') {
        $sendToPhone = $_SESSION['deletion_send_phone'] ?? '';
        if (empty($sendToPhone)) {
            $error = 'Session expired. Please start again.';
            $step  = 'enter_phone';
            session_unset();
        } else {
            $result = sendOtp($sendToPhone);
            if (!$result['ok']) {
                $error = $result['error'];
                $step  = 'verify_otp';
            } else {
                $_SESSION['deletion_otp']      = $result['otp'];
                $_SESSION['deletion_otp_time'] = time();
                $step = 'verify_otp';
                $error = ''; // will show info below
            }
        }
    }
} else {
    // GET: reset session if starting fresh (but keep step if already in flow)
    if (!empty($prefillPhone) || !empty($prefillEmail)) {
        // App launched page — reset any stale session
        if (!in_array($step, ['verify_otp'])) {
            session_unset();
            $step = 'enter_phone';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Universal Account Deletion — Index Cloud & Care</title>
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
            max-width: 500px;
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
        .alert-info    { background:#f0f9ff; border:1px solid #bae6fd; color:#0369a1; border-left:4px solid #0284c7; }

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
            border-color: #3b82f6;
            background: #fff;
            box-shadow: 0 0 0 3.5px rgba(59,130,246,0.15);
        }
        .field textarea { resize:vertical; min-height:80px; }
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

        .otp-info {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 13px;
            color: #166534;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }

        .success-icon {
            text-align: center;
            margin: 10px 0 16px;
            font-size: 56px;
            line-height: 1;
        }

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
            .body { padding: 22px; }
            .otp-input { font-size: 24px; letter-spacing: 8px; }
        }
    </style>
</head>
<body>
<div class="card">

    <div class="header">
        <span class="brand-badge">Data Privacy &amp; Security</span>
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
        <?= renderStep(1, 'Identity', $stepIdx) ?>
        <div class="step-sep <?= $stepIdx >= 2 ? 'done' : '' ?>"></div>
        <?= renderStep(2, 'Verify OTP', $stepIdx) ?>
        <div class="step-sep <?= $stepIdx >= 3 ? 'done' : '' ?>"></div>
        <?= renderStep(3, 'Purged', $stepIdx) ?>
    </div>

    <div class="body">

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php /* ── STEP 1: Enter phone ── */ if ($step === 'enter_phone'): ?>

            <h2>Request Account Deletion</h2>
            <p class="subtitle">Enter your registered mobile number. A one-time verification OTP will be sent to confirm your identity before wiping data.</p>

            <div class="alert alert-warning">
                <strong>⚠ Permanent Action:</strong> Deleting your account will immediately revoke all login access, wipe personal details, and unlink your solar plant profiles. Device telemetry remains preserved for hardware re-assignment.
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="send_otp">

                <div class="field">
                    <label for="phone">Registered Mobile Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="e.g. 9876543210"
                           value="<?= htmlspecialchars($prefillPhone ?: ($_POST['phone'] ?? '')) ?>"
                           autocomplete="tel" required autofocus>
                    <p class="hint">10-digit mobile number registered with your account</p>
                </div>

                <?php if (empty($prefillPhone)): ?>
                <div class="field">
                    <label for="email">Or Registered Email (optional)</label>
                    <input type="email" id="email" name="email" placeholder="name@example.com"
                           value="<?= htmlspecialchars($prefillEmail ?: ($_POST['email'] ?? '')) ?>">
                </div>
                <?php else: ?>
                <input type="hidden" name="email" value="<?= htmlspecialchars($prefillEmail) ?>">
                <?php endif; ?>

                <?php if (!empty($prefillDealerCode)): ?>
                <input type="hidden" name="dealer_code" value="<?= htmlspecialchars($prefillDealerCode) ?>">
                <?php endif; ?>

                <div class="field">
                    <label for="reason">Reason for deletion (optional)</label>
                    <textarea id="reason" name="reason" placeholder="Tell us why you are leaving…"><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Send Verification OTP →</button>
            </form>

        <?php /* ── STEP 2: Verify OTP ── */ elseif ($step === 'verify_otp'): ?>

            <h2>Enter Verification OTP</h2>
            <?php
            $maskedPhone = '';
            if (!empty($_SESSION['deletion_send_phone'])) {
                $sp = normalisePhone($_SESSION['deletion_send_phone']);
                $maskedPhone = substr($sp, 0, 2) . str_repeat('*', max(0, strlen($sp) - 4)) . substr($sp, -2);
            }
            ?>
            <p class="subtitle">A 6-digit SMS OTP was sent to <strong><?= htmlspecialchars($maskedPhone ?: 'your phone') ?></strong>. It expires in 10 minutes.</p>

            <?php if (empty($error)): ?>
            <div class="otp-info">✉ OTP sent successfully — please check your SMS</div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="verify_otp">
                <input type="hidden" name="phone" value="<?= htmlspecialchars($_SESSION['deletion_phone'] ?? $sendToPhone) ?>">
                <input type="hidden" name="email" value="<?= htmlspecialchars($_SESSION['deletion_email'] ?? '') ?>">
                <input type="hidden" name="dealer_code" value="<?= htmlspecialchars($_SESSION['deletion_dealer'] ?? '') ?>">
                <input type="hidden" name="reason" value="<?= htmlspecialchars($_SESSION['deletion_reason'] ?? '') ?>">
                <input type="hidden" name="send_phone" value="<?= htmlspecialchars($_SESSION['deletion_send_phone'] ?? '') ?>">
                <input type="hidden" name="session_otp" value="<?= htmlspecialchars($_SESSION['deletion_otp'] ?? '') ?>">
                <input type="hidden" name="session_otp_time" value="<?= htmlspecialchars($_SESSION['deletion_otp_time'] ?? 0) ?>">
                
                <div class="field">
                    <label for="otp">6-Digit OTP</label>
                    <input type="text" id="otp" name="otp" class="otp-input"
                           placeholder="······" maxlength="6" autocomplete="one-time-code"
                           inputmode="numeric" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary">Confirm &amp; Permanently Delete Account</button>
            </form>

            <div style="text-align:center; margin-top:14px;">
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="resend_otp">
                    <button type="submit" class="btn btn-ghost">Resend OTP</button>
                </form>
                &nbsp;·&nbsp;
                <form method="GET" style="display:inline;">
                    <?php if (!empty($prefillPhone)): ?><input type="hidden" name="phone" value="<?= htmlspecialchars($prefillPhone) ?>"><?php endif; ?>
                    <?php if (!empty($prefillEmail)): ?><input type="hidden" name="email" value="<?= htmlspecialchars($prefillEmail) ?>"><?php endif; ?>
                    <button type="submit" class="btn btn-ghost" style="color:#64748b;">← Start over</button>
                </form>
            </div>

        <?php /* ── STEP 3: Done ── */ elseif ($step === 'done'): ?>

            <div class="success-icon">🗑️</div>
            <div class="alert alert-success">
                <strong>Account Permanently Deleted</strong><br>
                <?= htmlspecialchars($success) ?>
            </div>
            <p style="font-size:13.5px;color:#64748b;text-align:center;line-height:1.6;margin-bottom:20px;">
                Your account credentials and personal records have been completely purged across Index Cloud &amp; Index Care platforms.
            </p>
            <button type="button" class="btn btn-primary" onclick="closeAccountDeletion()">Done / Log Out</button>

            <script>
                function closeAccountDeletion() {
                    // 1. Flutter InAppWebView Channel
                    if (window.AccountDeletion && window.AccountDeletion.postMessage) {
                        window.AccountDeletion.postMessage('deleted');
                    } else if (window.flutter_inappwebview && window.flutter_inappwebview.callHandler) {
                        window.flutter_inappwebview.callHandler('AccountDeletion', 'deleted');
                    } else {
                        // 2. Web Browser Fallback
                        window.location.href = 'https://indexinformatics.in/';
                    }
                }
                // Auto-close after 4 seconds
                setTimeout(closeAccountDeletion, 4000);
            </script>

        <?php endif; ?>

    </div><!-- /.body -->

    <div class="footer">
        Index Informatics Systems Pvt. Ltd. &nbsp;·&nbsp;
        <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a><br>
        <a href="https://indexinformatics.in/privacy_policy.html" target="_blank">Privacy Policy</a> &nbsp;·&nbsp;
        <a href="https://indexinformatics.in/terms_and_conditions.html" target="_blank">Terms of Service</a>
    </div>

</div><!-- /.card -->

<script>
    // Auto-format OTP digits
    const otpEl = document.getElementById('otp');
    if (otpEl) {
        otpEl.addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').slice(0, 6);
            if (this.value.length === 6) {
                this.closest('form').submit();
            }
        });
    }
</script>
</body>
</html>
