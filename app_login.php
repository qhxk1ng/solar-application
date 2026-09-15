<?php
/**
 * app_login.php — Flutter app login endpoint
 * Authenticates directly against MySQL (dbsolar).
 * Hardened with prepared statements, bcrypt hashing, rate limiting, and CORS protection.
 *
 * POST: phone, password
 * Returns: { success, role, name, dealer_code, phone, message }
 */

header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

$raw   = file_get_contents('php://input');
$body  = json_decode($raw, true) ?: [];
$phone    = trim((string)($_POST['phone']    ?? $body['phone']    ?? ''));
$password = trim((string)($_POST['password'] ?? $body['password'] ?? ''));

if (empty($phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Phone and password are required']);
    exit;
}

// ── Rate Limiting (7 attempts per 10 minutes) ────────────────────────
if (!checkRateLimit('app_login_' . $phone, 7, 600)) {
    echo json_encode(['success' => false, 'message' => 'Too many login attempts. Please try again in 10 minutes.']);
    exit;
}

$conn = getDbConnection();

// ── Phone variants ───────────────────────────────────────────────────
$clean = preg_replace('/\D/', '', $phone);
$raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
$variants = array_values(array_unique([
    $phone, $raw10, '+91' . $raw10, '91' . $raw10, '0' . $raw10
]));

// ── Helper: verify password (bcrypt or legacy plaintext) ─────────────
function checkPass(string $input, string $stored): bool {
    if (preg_match('/^\$2[ayb]\$/', $stored)) {
        return password_verify($input, $stored);
    }
    return hash_equals($stored, $input);
}

// ── 1. Manufacturer Login ────────────────────────────────────────────
$mfg = getManufacturerCreds();
if ($raw10 === $mfg['phone'] && password_verify($password, $mfg['hash'])) {
    clearRateLimit('app_login_' . $phone);
    echo json_encode([
        'success'     => true,
        'role'        => 'manufacturer',
        'name'        => 'Manufacturer',
        'phone'       => $raw10,
        'dealer_code' => '',
        'message'     => 'Login successful'
    ]);
    exit;
}

// ── 2. User Table Login (Primary source of truth for accounts & roles) ──
$phCount = count($variants);
$placeholders = implode(',', array_fill(0, $phCount, '?'));
$types = str_repeat('s', $phCount * 2);
$mergedParams = array_merge($variants, $variants);

$stmt = $conn->prepare("SELECT * FROM users WHERE phone IN ($placeholders) OR username IN ($placeholders) LIMIT 1");
if ($stmt) {
    $stmt->bind_param($types, ...$mergedParams);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $row = $res->fetch_assoc()) {
        if (!empty($row['password']) && checkPass($password, $row['password'])) {
            // Transparently upgrade legacy plaintext password to secure bcrypt hash
            if (password_needs_rehash($row['password'], PASSWORD_BCRYPT)) {
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $upStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($upStmt) {
                    $uid = (int)$row['id'];
                    $upStmt->bind_param("si", $newHash, $uid);
                    $upStmt->execute();
                    $upStmt->close();
                }
            }

            clearRateLimit('app_login_' . $phone);
            $rawRole = strtolower(trim((string)($row['role'] ?? '')));
            $isInstaller = ($rawRole === 'installer' || $rawRole === 'dealer');

            if ($isInstaller) {
                $role = 'installer';
                $dealerCode = trim((string)($row['dealer_id'] ?? ''));

                // If installer role but no dealer_data row yet, sync it
                if (!empty($dealerCode)) {
                    $uName = $row['username'] ?? $raw10;
                    $dStmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone)
                                             VALUES (?, ?, ?, ?, ?)
                                             ON DUPLICATE KEY UPDATE phone = VALUES(phone), name = VALUES(name)");
                    if ($dStmt) {
                        $dStmt->bind_param("sssss", $dealerCode, $raw10, $uName, $uName, $raw10);
                        $dStmt->execute();
                        $dStmt->close();
                    }
                } else {
                    // Auto-generate dealer code for installer with no code
                    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                    $newCode = 'IDX';
                    for ($i = 0; $i < 5; $i++) $newCode .= $chars[random_int(0, strlen($chars) - 1)];
                    $uid = (int)$row['id'];
                    $uName = $row['username'] ?? $raw10;

                    $uUp = $conn->prepare("UPDATE users SET dealer_id = ? WHERE id = ?");
                    if ($uUp) {
                        $uUp->bind_param("si", $newCode, $uid);
                        $uUp->execute();
                        $uUp->close();
                    }

                    $dIns = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone)
                                            VALUES (?, ?, ?, ?, ?)
                                            ON DUPLICATE KEY UPDATE phone = VALUES(phone)");
                    if ($dIns) {
                        $dIns->bind_param("sssss", $newCode, $raw10, $uName, $uName, $raw10);
                        $dIns->execute();
                        $dIns->close();
                    }
                    $dealerCode = $newCode;
                }
            } else {
                // Customer / Owner — NEVER return an installer dealer code!
                $role = 'customer';
                $dealerCode = '';

                // Clean up any stale dealer_data entry that might have been erroneously created
                $delStmt = $conn->prepare("DELETE FROM dealer_data WHERE phone IN ($placeholders)");
                if ($delStmt) {
                    $delStmt->bind_param(str_repeat('s', $phCount), ...$variants);
                    $delStmt->execute();
                    $delStmt->close();
                }
            }

            $stmt->close();
            echo json_encode([
                'success'     => true,
                'role'        => $role,
                'name'        => $row['username'] ?? $raw10,
                'dealer_code' => $dealerCode,
                'phone'       => $raw10,
                'message'     => 'Login successful',
            ]);
            exit;
        }
    }
    $stmt->close();
}

// ── 3. Installer / Dealer Login (Fallback check in dealer_data) ──────────
$dStmt = $conn->prepare("SELECT * FROM dealer_data WHERE phone IN ($placeholders) LIMIT 1");
if ($dStmt) {
    $dStmt->bind_param(str_repeat('s', $phCount), ...$variants);
    $dStmt->execute();
    $dRes = $dStmt->get_result();

    if ($dRes && $row = $dRes->fetch_assoc()) {
        if (!empty($row['password']) && checkPass($password, $row['password'])) {
            // Transparently upgrade legacy plaintext password
            if (password_needs_rehash($row['password'], PASSWORD_BCRYPT)) {
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $dc = $row['dealer_code'] ?? '';
                if (!empty($dc)) {
                    $upD = $conn->prepare("UPDATE dealer_data SET password = ? WHERE dealer_code = ?");
                    if ($upD) {
                        $upD->bind_param("ss", $newHash, $dc);
                        $upD->execute();
                        $upD->close();
                    }
                }
            }

            clearRateLimit('app_login_' . $phone);
            $dStmt->close();
            echo json_encode([
                'success'       => true,
                'role'          => 'installer',
                'name'          => $row['name'] ?? $row['company_name'] ?? $raw10,
                'dealer_code'   => $row['dealer_code'] ?? '',
                'phone'         => $raw10,
                'company_name'  => $row['company_name'] ?? '',
                'support_phone' => $row['support_phone'] ?? $raw10,
                'message'       => 'Login successful',
            ]);
            exit;
        }
    }
    $dStmt->close();
}

// ── 4. Customer-only Login: Check customer_data by Phone ────────────────
$cStmt = $conn->prepare("SELECT * FROM customer_data WHERE Phone IN ($placeholders) LIMIT 1");
if ($cStmt) {
    $cStmt->bind_param(str_repeat('s', $phCount), ...$variants);
    $cStmt->execute();
    $cRes = $cStmt->get_result();

    if ($cRes && $row = $cRes->fetch_assoc()) {
        $apppass = $row['Apppass'] ?? '';
        if (!empty($apppass) && checkPass($password, $apppass)) {
            clearRateLimit('app_login_' . $phone);
            $cStmt->close();
            echo json_encode([
                'success'     => true,
                'role'        => 'customer',
                'name'        => $row['Customer'] ?? $raw10,
                'phone'       => $raw10,
                'dealer_code' => '',
                'message'     => 'Login successful',
            ]);
            exit;
        }
    }
    $cStmt->close();
}

echo json_encode(['success' => false, 'message' => 'Invalid phone number or password']);
