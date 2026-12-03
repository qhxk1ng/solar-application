<?php
// Canonical 301 redirect if accessed directly with .php on GET
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && strpos($_SERVER['REQUEST_URI'] ?? '', '.php') !== false) {
    header("Location: /login", true, 301);
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_config.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

/**
 * Normalize an email/username/phone identifier and build Indian phone lookup variants.
 */
function normalizePhoneVariants(string $identifier): array {
    $trimmed = trim($identifier);
    $digits = preg_replace('/\D/', '', $trimmed);
    $raw10 = (strlen($digits) >= 10) ? substr($digits, -10) : '';

    $variants = [];
    if ($trimmed !== '') {
        $variants[] = $trimmed;
    }
    if (strlen($raw10) === 10) {
        $variants[] = $raw10;
        $variants[] = '+91' . $raw10;
        $variants[] = '91' . $raw10;
        $variants[] = '0' . $raw10;
    }

    return [
        'raw10'    => $raw10,
        'variants' => array_values(array_unique($variants)),
    ];
}

/**
 * Constant-time verification for bcrypt hashes and legacy plaintext passwords.
 */
function verifyStoredPassword(string $input, string $stored): bool {
    if ($stored === '') {
        return false;
    }
    if (preg_match('/^\$2[ayb]\$/', $stored)) {
        return password_verify($input, $stored);
    }
    return hash_equals($stored, $input);
}

/**
 * Resolve a web login destination and session payload from a verified 10-digit phone.
 */
function resolveWebAccountByPhone(mysqli $conn, string $raw10, array $variants): ?array {
    $phCount = count($variants);
    if ($phCount === 0) {
        return null;
    }
    $placeholders = implode(',', array_fill(0, $phCount, '?'));
    $types = str_repeat('s', $phCount);

    // 1. Primary users table
    $stmt = $conn->prepare("SELECT * FROM users WHERE phone IN ($placeholders) OR username IN ($placeholders) LIMIT 1");
    if ($stmt) {
        $stmt->bind_param($types . $types, ...array_merge($variants, $variants));
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $stmt->close();
            $userRole = strtolower((string)($row['role'] ?? ''));
            if (($userRole === 'installer' || $userRole === 'dealer') && !empty($row['dealer_id'])) {
                return [
                    'username' => $row['username'],
                    'role'     => 'dealer',
                    'redirect' => 'dealer.php?appuser=' . urlencode($row['dealer_id']),
                ];
            }
            $targetPhone = !empty($row['phone']) ? $row['phone'] : $raw10;
            return [
                'username' => $row['username'],
                'role'     => 'customer',
                'redirect' => 'phone.php?phone=' . urlencode($targetPhone),
            ];
        }
        $stmt->close();
    }

    // 2. Legacy dealer_data table
    $dStmt = $conn->prepare("SELECT dealer_code, phone FROM dealer_data WHERE phone IN ($placeholders) LIMIT 1");
    if ($dStmt) {
        $dStmt->bind_param($types, ...$variants);
        $dStmt->execute();
        $dRes = $dStmt->get_result();
        if ($dRes && $row = $dRes->fetch_assoc()) {
            $dStmt->close();
            return [
                'username' => $row['phone'],
                'role'     => 'dealer',
                'redirect' => 'dealer.php?appuser=' . urlencode($row['dealer_code']),
            ];
        }
        $dStmt->close();
    }

    // 3. Legacy customer_data table
    $cStmt = $conn->prepare("SELECT Customer, Phone FROM customer_data WHERE Phone IN ($placeholders) LIMIT 1");
    if ($cStmt) {
        $cStmt->bind_param($types, ...$variants);
        $cStmt->execute();
        $cRes = $cStmt->get_result();
        if ($cRes && $row = $cRes->fetch_assoc()) {
            $cStmt->close();
            return [
                'username' => $row['Customer'] ?: $raw10,
                'role'     => 'customer',
                'redirect' => 'phone.php?phone=' . urlencode($row['Phone'] ?: $raw10),
            ];
        }
        $cStmt->close();
    }

    return null;
}

/**
 * Verify a 2Factor OTP session ID against the submitted 6-digit code.
 */
function verifyTwoFactorOtp(string $sessionId, string $otp): bool {
    $url = 'https://2factor.in/API/V1/' . TWO_FACTOR_API_KEY
         . '/SMS/VERIFY/' . rawurlencode($sessionId) . '/' . rawurlencode($otp);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err || $raw === false) {
        return false;
    }

    $data = json_decode($raw, true);
    return is_array($data)
        && ($data['Status'] ?? '') === 'Success'
        && stripos((string)($data['Details'] ?? ''), 'OTP Matched') !== false;
}

/**
 * Send JSON response for AJAX OTP / password reset flows and exit.
 */
function sendJsonResponse(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload);
    exit();
}

// ── Handle AJAX Requests (Sign in with OTP & Forgot Password) ───────────────
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['ajax_action'])) {
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $submittedCsrf)) {
        sendJsonResponse(['success' => false, 'message' => 'Session expired. Please refresh the page and try again.'], 403);
    }

    $ajaxAction = (string)$_POST['ajax_action'];
    $phoneInput = trim((string)($_POST['phone'] ?? ''));
    $norm = normalizePhoneVariants($phoneInput);
    $raw10 = $norm['raw10'];
    $variants = $norm['variants'];

    if (!preg_match('/^\d{10}$/', $raw10)) {
        sendJsonResponse(['success' => false, 'message' => 'Please enter a valid 10-digit mobile number.'], 400);
    }

    $conn = getDbConnection();

    if ($ajaxAction === 'send_otp') {
        $purpose = strtoupper(trim((string)($_POST['purpose'] ?? 'LOGIN')));
        if (!in_array($purpose, ['LOGIN', 'PASSWORD_RESET'], true)) {
            $purpose = 'LOGIN';
        }

        if (!checkRateLimit('web_otp_' . $raw10, 5, 600)) {
            sendJsonResponse(['success' => false, 'message' => 'Too many OTP requests. Please wait 10 minutes before trying again.'], 429);
        }

        $account = resolveWebAccountByPhone($conn, $raw10, $variants);
        if (!$account) {
            sendJsonResponse(['success' => false, 'message' => 'No account found for this phone number.'], 404);
        }

        $template = rawurlencode('Forgot OTP');
        $url = 'https://2factor.in/API/V1/' . TWO_FACTOR_API_KEY . "/SMS/91{$raw10}/AUTOGEN2/{$template}";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err || $raw === false) {
            error_log("[login send_otp] cURL error: $err");
            sendJsonResponse(['success' => false, 'message' => 'Could not reach SMS service. Please try again.'], 502);
        }

        $resp = json_decode($raw, true);
        if (!is_array($resp) || ($resp['Status'] ?? '') !== 'Success' || empty($resp['Details'])) {
            error_log("[login send_otp] 2Factor error: $raw");
            sendJsonResponse(['success' => false, 'message' => 'Unable to send OTP right now. Please try again.'], 502);
        }

        $sessionId = (string)$resp['Details'];
        $_SESSION['web_otp'] = [
            'session_id' => $sessionId,
            'phone'      => $raw10,
            'purpose'    => $purpose,
            'expires_at' => time() + 600,
        ];

        sendJsonResponse([
            'success' => true,
            'message' => 'Verification code sent to +91 ••••••' . substr($raw10, -4),
        ]);
    }

    if ($ajaxAction === 'verify_otp_login') {
        $otp = trim((string)($_POST['otp'] ?? ''));
        if (!preg_match('/^\d{6}$/', $otp)) {
            sendJsonResponse(['success' => false, 'message' => 'Enter the 6-digit verification code.'], 400);
        }

        $otpState = $_SESSION['web_otp'] ?? null;
        if (
            !is_array($otpState)
            || ($otpState['purpose'] ?? '') !== 'LOGIN'
            || ($otpState['phone'] ?? '') !== $raw10
            || ($otpState['expires_at'] ?? 0) < time()
        ) {
            sendJsonResponse(['success' => false, 'message' => 'Verification session expired. Please request a new code.'], 400);
        }

        if (!verifyTwoFactorOtp((string)$otpState['session_id'], $otp)) {
            sendJsonResponse(['success' => false, 'message' => 'Invalid verification code. Please check and try again.'], 400);
        }

        $account = resolveWebAccountByPhone($conn, $raw10, $variants);
        if (!$account) {
            sendJsonResponse(['success' => false, 'message' => 'Account could not be located.'], 404);
        }

        unset($_SESSION['web_otp']);
        clearRateLimit('web_otp_' . $raw10);
        session_regenerate_id(true);
        $_SESSION['username'] = $account['username'];
        $_SESSION['role']     = $account['role'];

        sendJsonResponse([
            'success'  => true,
            'redirect' => $account['redirect'],
        ]);
    }

    if ($ajaxAction === 'reset_password') {
        $otp     = trim((string)($_POST['otp'] ?? ''));
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if (!preg_match('/^\d{6}$/', $otp)) {
            sendJsonResponse(['success' => false, 'message' => 'Enter the 6-digit verification code.'], 400);
        }
        if (strlen($newPass) < 6) {
            sendJsonResponse(['success' => false, 'message' => 'New password must be at least 6 characters.'], 400);
        }
        if ($newPass !== $confirm) {
            sendJsonResponse(['success' => false, 'message' => 'Passwords do not match.'], 400);
        }

        $otpState = $_SESSION['web_otp'] ?? null;
        if (
            !is_array($otpState)
            || ($otpState['purpose'] ?? '') !== 'PASSWORD_RESET'
            || ($otpState['phone'] ?? '') !== $raw10
            || ($otpState['expires_at'] ?? 0) < time()
        ) {
            sendJsonResponse(['success' => false, 'message' => 'Verification session expired. Please request a new code.'], 400);
        }

        if (!verifyTwoFactorOtp((string)$otpState['session_id'], $otp)) {
            sendJsonResponse(['success' => false, 'message' => 'Invalid verification code. Please check and try again.'], 400);
        }

        $phCount = count($variants);
        $placeholders = implode(',', array_fill(0, $phCount, '?'));
        $strTypes = str_repeat('s', $phCount);
        $hashed = password_hash($newPass, PASSWORD_BCRYPT);

        $conn->begin_transaction();
        try {
            $uStmt = $conn->prepare("UPDATE users SET password = ? WHERE phone IN ($placeholders) OR username IN ($placeholders)");
            if ($uStmt) {
                $uStmt->bind_param('s' . $strTypes . $strTypes, $hashed, ...array_merge($variants, $variants));
                $uStmt->execute();
                $uStmt->close();
            }

            $dStmt = $conn->prepare("UPDATE dealer_data SET password = ? WHERE phone IN ($placeholders)");
            if ($dStmt) {
                $dStmt->bind_param('s' . $strTypes, $hashed, ...$variants);
                $dStmt->execute();
                $dStmt->close();
            }

            $cStmt = $conn->prepare("UPDATE customer_data SET Apppass = ? WHERE Phone IN ($placeholders)");
            if ($cStmt) {
                $cStmt->bind_param('s' . $strTypes, $hashed, ...$variants);
                $cStmt->execute();
                $cStmt->close();
            }

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('[login reset_password] DB error: ' . $e->getMessage());
            sendJsonResponse(['success' => false, 'message' => 'Failed to update password. Please try again.'], 500);
        }

        // Non-blocking sync to Index Care backend (mirrors app_reset_password.php)
        $supportBackendUrl = getenv('SUPPORT_APP_API_URL') ?: 'https://api.indexinformatics.in/api';
        $ch = @curl_init($supportBackendUrl . '/auth/sync-from-solar');
        if ($ch) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode(['phone' => $raw10, 'password' => $newPass]),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_TIMEOUT        => 2,
                CURLOPT_CONNECTTIMEOUT => 2,
            ]);
            @curl_exec($ch);
            @curl_close($ch);
        }

        unset($_SESSION['web_otp']);
        clearRateLimit('web_otp_' . $raw10);

        sendJsonResponse([
            'success' => true,
            'message' => 'Password updated successfully. Sign in with your new password.',
        ]);
    }

    sendJsonResponse(['success' => false, 'message' => 'Unsupported action.'], 400);
}

// ── Handle Standard Password Login POST ──────────────────────────────────────
$error = '';
$submittedUsername = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');
    $phone = trim((string)($_POST['username'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));
    $submittedUsername = $phone;

    if (!hash_equals($csrfToken, $submittedCsrf)) {
        $error = 'Your session expired. Please submit the form again.';
    } elseif ($phone === '' || $password === '') {
        $error = 'Please enter both your email or phone number and password.';
    } elseif (!checkRateLimit('web_login_' . $phone, 5, 900)) {
        $error = 'Too many failed login attempts. Please wait 15 minutes before trying again.';
    } else {
        $mfg = getManufacturerCreds();
        if ($phone === $mfg['phone'] && password_verify($password, $mfg['hash'])) {
            clearRateLimit('web_login_' . $phone);
            session_regenerate_id(true);
            $_SESSION['username'] = $phone;
            $_SESSION['role'] = 'manufacturer';
            header('Location: manufacturer.php');
            exit();
        }

        $conn = getDbConnection();
        $norm = normalizePhoneVariants($phone);
        $variants = $norm['variants'];
        $phCount = count($variants);
        $placeholders = implode(',', array_fill(0, $phCount, '?'));
        $strTypes = str_repeat('s', $phCount);

        // 1. App user login from users table (primary source of truth)
        $userRow = null;
        $uStmt = $conn->prepare("SELECT * FROM users WHERE phone IN ($placeholders) LIMIT 1");
        if ($uStmt) {
            $uStmt->bind_param($strTypes, ...$variants);
            $uStmt->execute();
            $uRes = $uStmt->get_result();
            if ($uRes && $uRes->num_rows === 1) {
                $userRow = $uRes->fetch_assoc();
            }
            $uStmt->close();
        }

        if (!$userRow) {
            $uStmt2 = $conn->prepare("SELECT * FROM users WHERE username IN ($placeholders) OR email = ? LIMIT 1");
            if ($uStmt2) {
                $uStmt2->bind_param($strTypes . 's', ...array_merge($variants, [$phone]));
                $uStmt2->execute();
                $uRes2 = $uStmt2->get_result();
                if ($uRes2 && $uRes2->num_rows === 1) {
                    $userRow = $uRes2->fetch_assoc();
                }
                $uStmt2->close();
            }
        }

        if ($userRow && verifyStoredPassword($password, (string)($userRow['password'] ?? ''))) {
            clearRateLimit('web_login_' . $phone);
            if (password_needs_rehash((string)$userRow['password'], PASSWORD_BCRYPT)) {
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $upd = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
                if ($upd) {
                    $uid = (int)$userRow['id'];
                    $upd->bind_param('si', $newHash, $uid);
                    $upd->execute();
                    $upd->close();
                }
            }

            session_regenerate_id(true);
            $_SESSION['username'] = $userRow['username'];
            $userRole = strtolower((string)($userRow['role'] ?? ''));
            if (($userRole === 'installer' || $userRole === 'dealer') && !empty($userRow['dealer_id'])) {
                $_SESSION['role'] = 'dealer';
                header('Location: dealer.php?appuser=' . urlencode($userRow['dealer_id']));
            } else {
                $_SESSION['role'] = 'customer';
                $targetPhone = !empty($userRow['phone']) ? $userRow['phone'] : $userRow['username'];
                header('Location: phone.php?phone=' . urlencode($targetPhone));
            }
            exit();
        }

        // 2. Legacy Dealer login (dealer_data table)
        $dStmt = $conn->prepare("SELECT * FROM dealer_data WHERE phone IN ($placeholders) LIMIT 1");
        if ($dStmt) {
            $dStmt->bind_param($strTypes, ...$variants);
            $dStmt->execute();
            $dRes = $dStmt->get_result();
            if ($dRes && $dRes->num_rows === 1) {
                $dRow = $dRes->fetch_assoc();
                $storedPass = (string)($dRow['password'] ?? '');
                if (verifyStoredPassword($password, $storedPass)) {
                    clearRateLimit('web_login_' . $phone);
                    if (password_needs_rehash($storedPass, PASSWORD_BCRYPT)) {
                        $newDHash = password_hash($password, PASSWORD_BCRYPT);
                        $dUpd = $conn->prepare('UPDATE dealer_data SET password = ? WHERE dealer_code = ?');
                        if ($dUpd) {
                            $dUpd->bind_param('ss', $newDHash, $dRow['dealer_code']);
                            $dUpd->execute();
                            $dUpd->close();
                        }
                    }
                    $dStmt->close();
                    session_regenerate_id(true);
                    $_SESSION['username'] = $dRow['phone'];
                    $_SESSION['role'] = 'dealer';
                    header('Location: dealer.php?appuser=' . urlencode($dRow['dealer_code']));
                    exit();
                }
            }
            $dStmt->close();
        }

        // 3. Legacy customer login fallback via external JSON API
        $extUrl = 'https://indexinformatics.in/get_customer_data.php?phone=' . urlencode($phone);
        $ctx = stream_context_create(['http' => ['timeout' => 5]]);
        $json = @file_get_contents($extUrl, false, $ctx);
        if ($json !== false) {
            $data = json_decode($json, true);
            if (is_array($data) && ($data['status'] ?? '') === 'success' && !empty($data['data'][0])) {
                $firstEntry = $data['data'][0];
                if (($firstEntry['Phone'] ?? '') === $phone && hash_equals((string)($firstEntry['Apppass'] ?? ''), $password)) {
                    clearRateLimit('web_login_' . $phone);
                    session_regenerate_id(true);
                    $_SESSION['username'] = $firstEntry['Customer'];
                    $_SESSION['role'] = 'customer';
                    header('Location: phone.php?phone=' . urlencode($phone));
                    exit();
                }
            }
        }

        $error = 'Invalid login credentials. Please check your details and try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Index Informatics Solar Control Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-indigo: #5046E5;
            --brand-indigo-hover: #4338CA;
            --brand-indigo-soft: #EEF2FF;
            --hero-bg: #0B1930;
            --surface: #FFFFFF;
            --text-primary: #0F172A;
            --text-secondary: #475569;
            --text-muted: #64748B;
            --border-input: #8A94A6;
            --border-subtle: #E2E8F0;
            --error-text: #B91C1C;
            --error-bg: #FEF2F2;
            --error-border: #FECACA;
            --success-text: #166534;
            --success-bg: #F0FDF4;
            --success-border: #BBF7D0;
            --focus-ring: #4F46E5;
            --radius-input: 10px;
            --radius-btn: 10px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            min-height: 100%;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--hero-bg);
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
        }

        /* ── Split Screen Shell ──────────────────────────────────────── */
        .auth-shell {
            display: grid;
            grid-template-columns: 1fr;
            min-height: 100dvh;
            width: 100%;
        }

        /* ── Left Hero Showcase ──────────────────────────────────────── */
        .hero-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 28px 24px 44px;
            color: #FFFFFF;
            background-color: var(--hero-bg);
            background-image:
                linear-gradient(180deg, rgba(11, 25, 48, 0.92) 0%, rgba(16, 35, 68, 0.78) 48%, rgba(12, 26, 52, 0.34) 82%, rgba(10, 20, 40, 0.45) 100%),
                linear-gradient(90deg, rgba(9, 20, 40, 0.68) 0%, rgba(9, 20, 40, 0.16) 75%, rgba(9, 20, 40, 0.35) 100%),
                url('/assets/login-hero.jpg');
            background-size: cover;
            background-position: center bottom;
            background-repeat: no-repeat;
            overflow: hidden;
        }

        .hero-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 1.0625rem;
            letter-spacing: -0.01em;
            color: #FFFFFF;
            text-decoration: none;
            width: fit-content;
            position: relative;
            z-index: 1;
        }

        .hero-brand sup {
            font-size: 0.65em;
            font-weight: 600;
            opacity: 0.85;
            margin-left: 1px;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 490px;
            margin-block: 28px 12px;
        }

        .hero-eyebrow {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: rgba(203, 213, 225, 0.9);
            margin-bottom: 14px;
        }

        .hero-headline {
            font-size: clamp(1.875rem, 4.2vw, 3.25rem);
            font-weight: 800;
            line-height: 1.08;
            letter-spacing: -0.025em;
            color: #FFFFFF;
        }

        .hero-accent-bar {
            width: 44px;
            height: 4px;
            border-radius: 999px;
            background: linear-gradient(90deg, #6366F1 0%, #7C6CF9 100%);
            margin-block: 20px;
        }

        .hero-description {
            font-size: 0.9375rem;
            line-height: 1.6;
            color: rgba(226, 232, 240, 0.88);
            max-width: 420px;
        }

        .hero-pillars {
            display: none;
            margin-top: 32px;
            grid-template-columns: repeat(3, minmax(0, 128px));
            gap: 20px;
            list-style: none;
        }

        .pillar-item {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }

        .pillar-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.11);
            border: 1px solid rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #E2E8F0;
        }

        .pillar-label {
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.35;
            color: rgba(241, 245, 249, 0.92);
        }

        /* ── Right White Auth Panel ──────────────────────────────────── */
        .auth-panel {
            background-color: var(--surface);
            color-scheme: light;
            border-radius: 24px 24px 0 0;
            margin-top: -20px;
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 36px 24px 32px;
            box-shadow: 0 -12px 40px rgba(7, 15, 32, 0.28);
        }

        .auth-card {
            width: 100%;
            max-width: 396px;
        }

        .card-logo {
            margin-bottom: 20px;
            display: inline-flex;
        }

        .auth-title {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: var(--text-primary);
            margin-bottom: 6px;
        }

        .auth-subtitle {
            font-size: 0.9375rem;
            line-height: 1.5;
            color: var(--text-muted);
            margin-bottom: 26px;
        }

        /* ── Alerts ──────────────────────────────────────────────────── */
        .alert-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 0.875rem;
            line-height: 1.45;
            margin-bottom: 20px;
            border: 1px solid transparent;
        }

        .alert-banner[hidden] {
            display: none;
        }

        .alert-error {
            background-color: var(--error-bg);
            color: var(--error-text);
            border-color: var(--error-border);
        }

        .alert-success {
            background-color: var(--success-bg);
            color: var(--success-text);
            border-color: var(--success-border);
        }

        .alert-banner svg {
            flex-shrink: 0;
            margin-top: 2px;
        }

        /* ── Form Fields ─────────────────────────────────────────────── */
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
            display: inline-block;
        }

        .field-hint {
            font-size: 0.8125rem;
            color: var(--text-muted);
            line-height: 1.4;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            inset-inline-start: 14px;
            color: #64748B;
            pointer-events: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .text-input {
            width: 100%;
            min-height: 48px;
            padding: 11px 14px 11px 42px;
            font: inherit;
            font-size: max(1rem, 1em);
            color: var(--text-primary);
            background-color: #FFFFFF;
            border: 1.5px solid var(--border-input);
            border-radius: var(--radius-input);
            transition: border-color 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease;
        }

        .text-input.has-trailing {
            padding-inline-end: 48px;
        }

        .text-input.no-leading {
            padding-inline-start: 14px;
        }

        .text-input::placeholder {
            color: #64748B;
            opacity: 0.85;
        }

        .text-input:hover:not(:disabled) {
            border-color: #64748B;
        }

        .text-input:focus-visible {
            outline: 3px solid rgba(79, 70, 229, 0.25);
            outline-offset: 0;
            border-color: var(--brand-indigo);
        }

        .text-input:is(:user-invalid, .user-invalid-fallback) {
            border-color: #DC2626;
            background-color: #FEF2F2;
        }

        .field-error {
            display: none;
            align-items: center;
            gap: 6px;
            font-size: 0.8125rem;
            color: var(--error-text);
            line-height: 1.4;
        }

        .field.is-invalid .field-error,
        .input-wrap:has(.text-input:is(:user-invalid, .user-invalid-fallback)) + .field-error,
        .text-input:is(:user-invalid, .user-invalid-fallback) + .field-error {
            display: flex;
        }

        .password-toggle {
            position: absolute;
            inset-inline-end: 4px;
            min-width: 40px;
            min-height: 40px;
            border: none;
            background: transparent;
            color: #64748B;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .password-toggle:hover {
            color: var(--text-primary);
            background-color: #F1F5F9;
        }

        .password-toggle:focus-visible {
            outline: 2.5px solid var(--focus-ring);
            outline-offset: 1px;
        }

        .password-toggle[aria-pressed="true"] .icon-eye,
        .password-toggle[aria-pressed="false"] .icon-eye-off {
            display: none;
        }

        .form-meta-row {
            display: flex;
            justify-content: flex-end;
            margin-top: -8px;
        }

        .link-btn {
            background: none;
            border: none;
            padding: 4px 2px;
            font: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--brand-indigo);
            cursor: pointer;
            text-decoration: none;
            border-radius: 4px;
        }

        .link-btn:hover {
            color: var(--brand-indigo-hover);
            text-decoration: underline;
        }

        .link-btn:focus-visible,
        a:focus-visible {
            outline: 2.5px solid var(--focus-ring);
            outline-offset: 2px;
            border-radius: 4px;
        }

        /* ── Buttons ─────────────────────────────────────────────────── */
        .btn-primary,
        .btn-secondary {
            width: 100%;
            min-height: 48px;
            padding: 12px 18px;
            border-radius: var(--radius-btn);
            font: inherit;
            font-size: 0.9375rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: background-color 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease, transform 0.12s ease;
        }

        .btn-primary {
            border: 1px solid transparent;
            background-color: var(--brand-indigo);
            color: #FFFFFF;
            box-shadow: 0 4px 14px rgba(80, 70, 229, 0.25);
        }

        .btn-primary:hover:not(:disabled) {
            background-color: var(--brand-indigo-hover);
            box-shadow: 0 6px 18px rgba(67, 56, 202, 0.3);
        }

        .btn-primary:active:not(:disabled) {
            transform: translateY(1px);
        }

        .btn-primary:disabled,
        .btn-secondary:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .btn-secondary {
            background-color: #FFFFFF;
            color: var(--text-primary);
            border: 1.5px solid #CBD5E1;
        }

        .btn-secondary:hover:not(:disabled) {
            background-color: #F8FAFC;
            border-color: #94A3B8;
        }

        .btn-primary:focus-visible,
        .btn-secondary:focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        /* ── Divider & Footer ────────────────────────────────────────── */
        .divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-block: 20px;
            color: var(--text-muted);
            font-size: 0.8125rem;
            font-weight: 500;
        }

        .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background-color: var(--border-subtle);
        }

        .auth-footer {
            margin-top: 24px;
            text-align: center;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .legal-copy {
            font-size: 0.8125rem;
            line-height: 1.55;
            color: var(--text-muted);
        }

        .legal-copy a,
        .signup-copy a {
            color: var(--brand-indigo);
            font-weight: 600;
            text-decoration: none;
        }

        .legal-copy a:hover,
        .signup-copy a:hover {
            text-decoration: underline;
        }

        .signup-copy {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }

        .utility-links {
            display: flex;
            justify-content: center;
            gap: 16px;
            font-size: 0.75rem;
        }

        .utility-links a {
            color: var(--text-muted);
            text-decoration: none;
        }

        .utility-links a:hover {
            color: var(--text-primary);
            text-decoration: underline;
        }

        /* ── Native Modal Dialogs (OTP Sign-in & Password Reset) ─────── */
        dialog.auth-dialog {
            margin: auto;
            width: min(92vw, 420px);
            border: 1px solid var(--border-subtle);
            border-radius: 18px;
            padding: 28px 24px 24px;
            background-color: #FFFFFF;
            color: var(--text-primary);
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
        }

        dialog.auth-dialog::backdrop {
            background: rgba(11, 25, 48, 0.65);
            backdrop-filter: blur(4px);
        }

        .dialog-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .dialog-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .dialog-subtitle {
            font-size: 0.875rem;
            color: var(--text-muted);
            margin-top: 4px;
            line-height: 1.45;
        }

        .dialog-close {
            min-width: 36px;
            min-height: 36px;
            border: none;
            background: #F1F5F9;
            color: var(--text-secondary);
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .dialog-close:hover {
            background: #E2E8F0;
            color: var(--text-primary);
        }

        .dialog-close:focus-visible {
            outline: 2.5px solid var(--focus-ring);
            outline-offset: 2px;
        }

        .dialog-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .otp-code-input {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 1.25rem;
            letter-spacing: 0.35em;
            text-align: center;
            padding-inline: 14px;
        }

        .dialog-actions-inline {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        /* ── Visually Hidden Utility ─────────────────────────────────── */
        .visually-hidden:where(:not(:focus-within, :active)) {
            position: absolute !important;
            clip-path: inset(50%) !important;
            overflow: hidden !important;
            width: 1px !important;
            height: 1px !important;
            margin: -1px !important;
            padding: 0 !important;
            border: 0 !important;
            white-space: nowrap !important;
        }

        /* ── Responsive Desktop Split ────────────────────────────────── */
        @media (min-width: 960px) {
            .auth-shell {
                grid-template-columns: 1.18fr 1fr;
            }

            .hero-panel {
                padding: clamp(32px, 4vw, 52px) clamp(48px, 6vw, 84px) clamp(40px, 5vw, 64px);
            }

            .hero-content {
                margin-block: auto;
                padding-bottom: 56px;
            }

            .hero-pillars {
                display: grid;
            }

            .auth-panel {
                margin-top: 0;
                margin-left: -26px;
                border-radius: 28px 0 0 28px;
                padding: 48px clamp(32px, 5vw, 64px);
                box-shadow: -20px 0 60px rgba(7, 15, 32, 0.28);
            }
        }

        @media (pointer: coarse) {
            .text-input,
            .btn-primary,
            .btn-secondary {
                min-height: 52px;
            }
        }

        @media (forced-colors: active) {
            .text-input,
            .btn-primary,
            .btn-secondary,
            dialog.auth-dialog {
                border: 2px solid CanvasText;
            }
            .btn-primary {
                background-color: Highlight;
                color: HighlightText;
            }
        }
    </style>
</head>
<body>
    <div class="auth-shell">
        <!-- Left Brand & Solar Showcase -->
        <aside class="hero-panel" aria-label="Index Informatics Solar Control Panel">
            <a href="/login" class="hero-brand">
                <svg width="24" height="18" viewBox="0 0 24 18" fill="none" aria-hidden="true">
                    <path d="M5.5 0H10.5L5 18H0L5.5 0Z" fill="#635BFF"/>
                    <path d="M15.5 0H20.5L15 18H10L15.5 0Z" fill="#7C73FF"/>
                </svg>
                <span>Index Informatics<sup>®</sup></span>
            </a>

            <div class="hero-content">
                <p class="hero-eyebrow">Solar Control Panel</p>
                <p class="hero-headline">Monitor. Manage.<br>Maximize.</p>
                <div class="hero-accent-bar" aria-hidden="true"></div>
                <p class="hero-description">
                    A centralized platform to monitor solar production, manage devices, and optimize performance in real time.
                </p>

                <ul class="hero-pillars">
                    <li class="pillar-item">
                        <span class="pillar-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="14" rx="2"/>
                                <path d="M7 13l3-3 3 2.5 4-4.5"/>
                            </svg>
                        </span>
                        <span class="pillar-label">Real-time<br>Monitoring</span>
                    </li>
                    <li class="pillar-item">
                        <span class="pillar-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3"/>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                            </svg>
                        </span>
                        <span class="pillar-label">Device<br>Management</span>
                    </li>
                    <li class="pillar-item">
                        <span class="pillar-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M13 2L4.5 13.5H12L11 22l8.5-11.5H12L13 2z"/>
                            </svg>
                        </span>
                        <span class="pillar-label">Performance<br>Insights</span>
                    </li>
                </ul>
            </div>
        </aside>

        <!-- Right Sign-In Form Panel -->
        <main class="auth-panel">
            <div class="auth-card">
                <div class="card-logo" aria-hidden="true">
                    <svg width="38" height="28" viewBox="0 0 38 28" fill="none">
                        <path d="M8.5 0H16.5L8 28H0L8.5 0Z" fill="#5046E5"/>
                        <path d="M24 0H32L23.5 28H15.5L24 0Z" fill="#6D64F7"/>
                    </svg>
                </div>

                <h1 class="auth-title">Welcome back</h1>
                <p class="auth-subtitle">Sign in to your Index Informatics Solar account</p>

                <?php if ($error !== ''): ?>
                    <div class="alert-banner alert-error" role="alert">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/login" class="login-form" id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="field">
                        <label for="username" class="field-label">Email or phone number</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path d="M3 7l9 6 9-6"/>
                                </svg>
                            </span>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                class="text-input"
                                value="<?php echo htmlspecialchars($submittedUsername, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="Enter your email or phone number"
                                autocomplete="username"
                                spellcheck="false"
                                autocapitalize="none"
                                autocorrect="off"
                                enterkeyhint="next"
                                data-error="username-error"
                                required
                            >
                        </div>
                        <div id="username-error" class="field-error">
                            <span role="img" aria-label="Error">!</span>
                            <span>Enter your email address or phone number.</span>
                        </div>
                    </div>

                    <div class="field">
                        <label for="password" class="field-label">Password</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="4" y="11" width="16" height="10" rx="2"/>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                                </svg>
                            </span>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="text-input has-trailing"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                enterkeyhint="done"
                                data-error="password-error"
                                required
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                id="togglePassword"
                                aria-pressed="false"
                                aria-label="Show password"
                                aria-controls="password"
                            >
                                <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.4 0-10-7-10-7a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.4 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                                    <line x1="2" y1="2" x2="22" y2="22"/>
                                </svg>
                            </button>
                        </div>
                        <div id="password-error" class="field-error">
                            <span role="img" aria-label="Error">!</span>
                            <span>Enter your account password.</span>
                        </div>
                    </div>

                    <div class="form-meta-row">
                        <button type="button" class="link-btn" id="openForgotDialog">Forgot password?</button>
                    </div>

                    <button type="submit" class="btn-primary" id="signInBtn">
                        <span>Sign in</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"/>
                            <polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </button>
                </form>

                <div class="divider">Or continue with</div>

                <button type="button" class="btn-secondary" id="openOtpDialog">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span>Sign in with OTP</span>
                </button>

                <footer class="auth-footer">
                    <p class="legal-copy">
                        By signing in, you agree to our <a href="/terms">Terms of Service</a> and <a href="/privacy-policy">Privacy Policy</a>.
                    </p>
                    <p class="signup-copy">
                        New to Index Solar? <a href="/register.php">Create an account</a>
                    </p>
                    <div class="utility-links">
                        <a href="/delete-account">Delete account</a>
                    </div>
                </footer>
            </div>
        </main>
    </div>

    <!-- Sign in with OTP Modal -->
    <dialog class="auth-dialog" id="otpDialog" aria-labelledby="otpDialogTitle">
        <div class="dialog-header">
            <div>
                <h2 class="dialog-title" id="otpDialogTitle">Sign in with OTP</h2>
                <p class="dialog-subtitle" id="otpDialogSubtitle">Receive a one-time SMS passcode on your registered mobile number.</p>
            </div>
            <button type="button" class="dialog-close" data-close-dialog="otpDialog" aria-label="Close dialog">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div id="otpDialogAlert" class="alert-banner alert-error" role="alert" hidden></div>

        <form id="otpSendForm" class="dialog-form">
            <div class="field">
                <label for="otpPhone" class="field-label">Registered mobile number</label>
                <span id="otpPhoneHint" class="field-hint">Enter your 10-digit Indian mobile number.</span>
                <input
                    type="tel"
                    id="otpPhone"
                    name="phone"
                    class="text-input no-leading"
                    placeholder="e.g. 9876543210"
                    autocomplete="tel-national"
                    inputmode="numeric"
                    pattern="\d{10}"
                    maxlength="10"
                    aria-describedby="otpPhoneHint"
                    required
                >
            </div>
            <button type="submit" class="btn-primary" id="otpSendBtn">Send verification code</button>
        </form>

        <form id="otpVerifyForm" class="dialog-form" hidden>
            <div class="field">
                <label for="otpCodeInput" class="field-label">Verification code</label>
                <span id="otpCodeHint" class="field-hint">Enter the 6-digit code sent via SMS.</span>
                <input
                    type="text"
                    id="otpCodeInput"
                    name="otp"
                    class="text-input otp-code-input"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="\d{6}"
                    maxlength="6"
                    placeholder="••••••"
                    aria-describedby="otpCodeHint"
                    required
                >
            </div>
            <button type="submit" class="btn-primary" id="otpVerifyBtn">Verify &amp; sign in</button>
            <div class="dialog-actions-inline">
                <button type="button" class="link-btn" id="otpChangePhoneBtn">Change number</button>
                <button type="button" class="link-btn" id="otpResendBtn">Resend code</button>
            </div>
        </form>
    </dialog>

    <!-- Forgot Password Modal -->
    <dialog class="auth-dialog" id="forgotDialog" aria-labelledby="forgotDialogTitle">
        <div class="dialog-header">
            <div>
                <h2 class="dialog-title" id="forgotDialogTitle">Reset password</h2>
                <p class="dialog-subtitle">Verify your registered phone number with an SMS OTP to set a new password.</p>
            </div>
            <button type="button" class="dialog-close" data-close-dialog="forgotDialog" aria-label="Close dialog">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div id="forgotDialogAlert" class="alert-banner alert-error" role="alert" hidden></div>

        <form id="forgotSendForm" class="dialog-form">
            <div class="field">
                <label for="forgotPhone" class="field-label">Registered mobile number</label>
                <span id="forgotPhoneHint" class="field-hint">Enter the 10-digit number linked to your account.</span>
                <input
                    type="tel"
                    id="forgotPhone"
                    name="phone"
                    class="text-input no-leading"
                    placeholder="e.g. 9876543210"
                    autocomplete="tel-national"
                    inputmode="numeric"
                    pattern="\d{10}"
                    maxlength="10"
                    aria-describedby="forgotPhoneHint"
                    required
                >
            </div>
            <button type="submit" class="btn-primary" id="forgotSendBtn">Send reset code</button>
        </form>

        <form id="forgotResetForm" class="dialog-form" hidden>
            <div class="field">
                <label for="forgotOtpInput" class="field-label">Verification code</label>
                <span id="forgotOtpHint" class="field-hint">Enter the 6-digit code sent via SMS.</span>
                <input
                    type="text"
                    id="forgotOtpInput"
                    name="otp"
                    class="text-input otp-code-input"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="\d{6}"
                    maxlength="6"
                    placeholder="••••••"
                    aria-describedby="forgotOtpHint"
                    required
                >
            </div>
            <div class="field">
                <label for="newPassword" class="field-label">New password</label>
                <span id="newPasswordHint" class="field-hint">Minimum 6 characters.</span>
                <input
                    type="password"
                    id="newPassword"
                    name="new_password"
                    class="text-input no-leading"
                    autocomplete="new-password"
                    minlength="6"
                    placeholder="Enter new password"
                    aria-describedby="newPasswordHint"
                    required
                >
            </div>
            <div class="field">
                <label for="confirmPassword" class="field-label">Confirm new password</label>
                <input
                    type="password"
                    id="confirmPassword"
                    name="confirm_password"
                    class="text-input no-leading"
                    autocomplete="new-password"
                    minlength="6"
                    placeholder="Re-enter new password"
                    required
                >
            </div>
            <button type="submit" class="btn-primary" id="forgotResetBtn">Update password</button>
            <div class="dialog-actions-inline">
                <button type="button" class="link-btn" id="forgotChangePhoneBtn">Change number</button>
                <button type="button" class="link-btn" id="forgotResendBtn">Resend code</button>
            </div>
        </form>
    </dialog>

    <script>
        (function () {
            const CSRF_TOKEN = <?php echo json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
            const LOGIN_ENDPOINT = '/login';

            // ── 1. Password Visibility Toggle ────────────────────────────
            const togglePasswordBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            if (togglePasswordBtn && passwordInput) {
                togglePasswordBtn.addEventListener('click', () => {
                    const showing = togglePasswordBtn.getAttribute('aria-pressed') === 'true';
                    togglePasswordBtn.setAttribute('aria-pressed', String(!showing));
                    togglePasswordBtn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
                    passwordInput.type = showing ? 'password' : 'text';
                });
            }

            // ── 2. Accessible :user-invalid Sync + Fallback ──────────────
            const linkError = (el, shown) => {
                const errorId = el.dataset.error;
                if (!errorId) return;
                const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== errorId);
                if (shown) ids.push(errorId);
                if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
                else el.removeAttribute('aria-describedby');
            };

            const announcer = document.createElement('div');
            announcer.setAttribute('aria-live', 'polite');
            announcer.classList.add('visually-hidden');
            document.body.append(announcer);

            let announceTimer;
            let announcedField;
            const spokenText = (node) => {
                const copy = node.cloneNode(true);
                copy.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
                copy.querySelectorAll('[role="img"][aria-label]').forEach((n) => n.replaceWith(n.getAttribute('aria-label') + ': '));
                return copy.textContent.replace(/\s+/g, ' ').trim();
            };

            const announceError = (el) => {
                const error = document.getElementById(el.dataset.error);
                if (!error) return;
                const label = el.labels?.[0] ? spokenText(el.labels[0]) + ': ' : '';
                clearTimeout(announceTimer);
                announcer.textContent = '';
                announcedField = el;
                announceTimer = setTimeout(() => {
                    announcer.textContent = label + spokenText(error);
                }, 500);
            };

            const supportsUserInvalid = CSS.supports('selector(:user-invalid)');
            const dirtyState = new WeakMap();
            const flagged = new WeakSet();
            const announced = new WeakSet();

            const isFieldUserInvalid = (el) => {
                if (supportsUserInvalid) return el.matches(':user-invalid');
                return el.classList.contains('user-invalid-fallback');
            };

            const syncAria = (el, shouldAnnounce = false) => {
                if (!el.matches?.('input, select, textarea')) return;
                const invalid = isFieldUserInvalid(el);
                el.closest('.field')?.classList.toggle('is-invalid', invalid);
                if (invalid) {
                    if (shouldAnnounce && !announced.has(el)) {
                        announceError(el);
                        announced.add(el);
                    }
                    el.setAttribute('aria-invalid', 'true');
                    linkError(el, true);
                    flagged.add(el);
                } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
                    el.setAttribute('aria-invalid', 'false');
                    linkError(el, false);
                    flagged.delete(el);
                    announced.delete(el);
                    if (announcedField === el) {
                        clearTimeout(announceTimer);
                        announcer.textContent = '';
                    }
                }
            };

            const loginForm = document.getElementById('loginForm');
            if (loginForm) {
                loginForm.querySelectorAll('input').forEach((el) => syncAria(el));

                if (!supportsUserInvalid) {
                    loginForm.addEventListener('input', (e) => {
                        const state = dirtyState.get(e.target) || { hasInteracted: false, hasBlurred: false };
                        state.hasInteracted = true;
                        dirtyState.set(e.target, state);
                        if (state.hasBlurred) {
                            e.target.classList.toggle('user-invalid-fallback', !e.target.validity.valid);
                        }
                    });
                    loginForm.addEventListener('blur', (e) => {
                        const state = dirtyState.get(e.target) || { hasInteracted: false, hasBlurred: false };
                        state.hasBlurred = true;
                        dirtyState.set(e.target, state);
                        if (state.hasInteracted && e.target.checkValidity) {
                            e.target.classList.toggle('user-invalid-fallback', !e.target.validity.valid);
                        }
                    }, true);
                    loginForm.addEventListener('invalid', (e) => {
                        dirtyState.set(e.target, { hasInteracted: true, hasBlurred: true });
                        e.target.classList.add('user-invalid-fallback');
                    }, true);
                }

                loginForm.addEventListener('blur', (e) => syncAria(e.target, true), true);
                loginForm.addEventListener('input', (e) => {
                    if (e.target.hasAttribute('aria-invalid')) syncAria(e.target);
                });
                loginForm.addEventListener('invalid', (e) => {
                    announced.add(e.target);
                    syncAria(e.target);
                }, true);

                loginForm.addEventListener('submit', () => {
                    const signInBtn = document.getElementById('signInBtn');
                    if (signInBtn) {
                        signInBtn.disabled = true;
                        signInBtn.querySelector('span').textContent = 'Signing in...';
                    }
                });

                window.addEventListener('pageshow', (event) => {
                    if (event.persisted) {
                        const signInBtn = document.getElementById('signInBtn');
                        if (signInBtn) {
                            signInBtn.disabled = false;
                            signInBtn.querySelector('span').textContent = 'Sign in';
                        }
                    }
                });
            }

            // ── 3. Native Dialog + WebOTP Helpers ────────────────────────
            let otpAbortController = null;

            function stopSmsOtpListener() {
                if (otpAbortController) {
                    otpAbortController.abort();
                    otpAbortController = null;
                }
            }

            async function startSmsOtpListener(inputEl, formEl) {
                if (!inputEl || !('OTPCredential' in window)) return;
                stopSmsOtpListener();
                const ac = new AbortController();
                otpAbortController = ac;
                try {
                    const otp = await navigator.credentials.get({
                        otp: { transport: ['sms'] },
                        signal: ac.signal,
                    });
                    if (!otp) return;
                    inputEl.value = otp.code;
                    if (formEl) formEl.requestSubmit();
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                }
            }

            function setDialogAlert(el, message, isSuccess = false) {
                if (!el) return;
                if (!message) {
                    el.hidden = true;
                    el.textContent = '';
                    return;
                }
                el.classList.toggle('alert-success', isSuccess);
                el.classList.toggle('alert-error', !isSuccess);
                el.textContent = message;
                el.hidden = false;
            }

            async function postAjax(action, fields) {
                const body = new URLSearchParams({
                    ajax_action: action,
                    csrf_token: CSRF_TOKEN,
                    ...fields,
                });
                const resp = await fetch(LOGIN_ENDPOINT, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString(),
                });
                return resp.json();
            }

            document.querySelectorAll('[data-close-dialog]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    stopSmsOtpListener();
                    document.getElementById(btn.dataset.closeDialog)?.close();
                });
            });

            document.querySelectorAll('dialog.auth-dialog').forEach((dlg) => {
                dlg.addEventListener('close', stopSmsOtpListener);
                dlg.addEventListener('click', (e) => {
                    if (e.target === dlg) dlg.close();
                });
            });

            // ── 4. Sign in with OTP Modal Flow ───────────────────────────
            const otpDialog = document.getElementById('otpDialog');
            const openOtpDialogBtn = document.getElementById('openOtpDialog');
            const otpAlert = document.getElementById('otpDialogAlert');
            const otpSendForm = document.getElementById('otpSendForm');
            const otpVerifyForm = document.getElementById('otpVerifyForm');
            const otpPhoneInput = document.getElementById('otpPhone');
            const otpCodeInput = document.getElementById('otpCodeInput');
            let activeOtpPhone = '';

            if (openOtpDialogBtn && otpDialog) {
                openOtpDialogBtn.addEventListener('click', () => {
                    setDialogAlert(otpAlert, '');
                    otpSendForm.hidden = false;
                    otpVerifyForm.hidden = true;
                    const typed = document.getElementById('username')?.value.replace(/\D/g, '') || '';
                    if (/^\d{10}$/.test(typed)) otpPhoneInput.value = typed;
                    otpDialog.showModal();
                    otpPhoneInput.focus();
                });
            }

            async function sendOtpRequest(phone, purpose, btn, alertEl, onSent) {
                const digits = phone.replace(/\D/g, '').slice(-10);
                if (!/^\d{10}$/.test(digits)) {
                    setDialogAlert(alertEl, 'Please enter a valid 10-digit mobile number.');
                    return;
                }
                const origLabel = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Sending code...';
                setDialogAlert(alertEl, '');
                try {
                    const data = await postAjax('send_otp', { phone: digits, purpose });
                    if (data.success) {
                        setDialogAlert(alertEl, data.message, true);
                        onSent(digits);
                    } else {
                        setDialogAlert(alertEl, data.message || 'Could not send OTP.');
                    }
                } catch {
                    setDialogAlert(alertEl, 'Network error while sending OTP. Please try again.');
                } finally {
                    btn.disabled = false;
                    btn.textContent = origLabel;
                }
            }

            otpSendForm?.addEventListener('submit', (e) => {
                e.preventDefault();
                sendOtpRequest(
                    otpPhoneInput.value,
                    'LOGIN',
                    document.getElementById('otpSendBtn'),
                    otpAlert,
                    (digits) => {
                        activeOtpPhone = digits;
                        otpSendForm.hidden = true;
                        otpVerifyForm.hidden = false;
                        otpCodeInput.value = '';
                        otpCodeInput.focus();
                        startSmsOtpListener(otpCodeInput, otpVerifyForm);
                    }
                );
            });

            document.getElementById('otpChangePhoneBtn')?.addEventListener('click', () => {
                stopSmsOtpListener();
                setDialogAlert(otpAlert, '');
                otpVerifyForm.hidden = true;
                otpSendForm.hidden = false;
                otpPhoneInput.focus();
            });

            document.getElementById('otpResendBtn')?.addEventListener('click', () => {
                sendOtpRequest(
                    activeOtpPhone || otpPhoneInput.value,
                    'LOGIN',
                    document.getElementById('otpResendBtn'),
                    otpAlert,
                    () => startSmsOtpListener(otpCodeInput, otpVerifyForm)
                );
            });

            otpVerifyForm?.addEventListener('submit', async (e) => {
                e.preventDefault();
                stopSmsOtpListener();
                const btn = document.getElementById('otpVerifyBtn');
                const origLabel = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Verifying...';
                setDialogAlert(otpAlert, '');
                try {
                    const data = await postAjax('verify_otp_login', {
                        phone: activeOtpPhone,
                        otp: otpCodeInput.value.trim(),
                    });
                    if (data.success && data.redirect) {
                        window.location.href = data.redirect;
                        return;
                    }
                    setDialogAlert(otpAlert, data.message || 'Verification failed.');
                } catch {
                    setDialogAlert(otpAlert, 'Network error while verifying code.');
                } finally {
                    btn.disabled = false;
                    btn.textContent = origLabel;
                }
            });

            // ── 5. Forgot Password Modal Flow ────────────────────────────
            const forgotDialog = document.getElementById('forgotDialog');
            const openForgotBtn = document.getElementById('openForgotDialog');
            const forgotAlert = document.getElementById('forgotDialogAlert');
            const forgotSendForm = document.getElementById('forgotSendForm');
            const forgotResetForm = document.getElementById('forgotResetForm');
            const forgotPhoneInput = document.getElementById('forgotPhone');
            const forgotOtpInput = document.getElementById('forgotOtpInput');
            let activeForgotPhone = '';

            if (openForgotBtn && forgotDialog) {
                openForgotBtn.addEventListener('click', () => {
                    setDialogAlert(forgotAlert, '');
                    forgotSendForm.hidden = false;
                    forgotResetForm.hidden = true;
                    const typed = document.getElementById('username')?.value.replace(/\D/g, '') || '';
                    if (/^\d{10}$/.test(typed)) forgotPhoneInput.value = typed;
                    forgotDialog.showModal();
                    forgotPhoneInput.focus();
                });
            }

            forgotSendForm?.addEventListener('submit', (e) => {
                e.preventDefault();
                sendOtpRequest(
                    forgotPhoneInput.value,
                    'PASSWORD_RESET',
                    document.getElementById('forgotSendBtn'),
                    forgotAlert,
                    (digits) => {
                        activeForgotPhone = digits;
                        forgotSendForm.hidden = true;
                        forgotResetForm.hidden = false;
                        forgotOtpInput.value = '';
                        forgotOtpInput.focus();
                        startSmsOtpListener(forgotOtpInput, null);
                    }
                );
            });

            document.getElementById('forgotChangePhoneBtn')?.addEventListener('click', () => {
                stopSmsOtpListener();
                setDialogAlert(forgotAlert, '');
                forgotResetForm.hidden = true;
                forgotSendForm.hidden = false;
                forgotPhoneInput.focus();
            });

            document.getElementById('forgotResendBtn')?.addEventListener('click', () => {
                sendOtpRequest(
                    activeForgotPhone || forgotPhoneInput.value,
                    'PASSWORD_RESET',
                    document.getElementById('forgotResendBtn'),
                    forgotAlert,
                    () => startSmsOtpListener(forgotOtpInput, null)
                );
            });

            forgotResetForm?.addEventListener('submit', async (e) => {
                e.preventDefault();
                stopSmsOtpListener();
                const newPass = document.getElementById('newPassword').value;
                const confirmPass = document.getElementById('confirmPassword').value;
                if (newPass !== confirmPass) {
                    setDialogAlert(forgotAlert, 'Passwords do not match.');
                    return;
                }
                const btn = document.getElementById('forgotResetBtn');
                const origLabel = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Updating...';
                setDialogAlert(forgotAlert, '');
                try {
                    const data = await postAjax('reset_password', {
                        phone: activeForgotPhone,
                        otp: forgotOtpInput.value.trim(),
                        new_password: newPass,
                        confirm_password: confirmPass,
                    });
                    if (data.success) {
                        setDialogAlert(forgotAlert, data.message, true);
                        forgotResetForm.reset();
                        const userField = document.getElementById('username');
                        if (userField && activeForgotPhone) userField.value = activeForgotPhone;
                        setTimeout(() => forgotDialog.close(), 1600);
                    } else {
                        setDialogAlert(forgotAlert, data.message || 'Could not reset password.');
                    }
                } catch {
                    setDialogAlert(forgotAlert, 'Network error while updating password.');
                } finally {
                    btn.disabled = false;
                    btn.textContent = origLabel;
                }
            });
        })();
    </script>
</body>
</html>
