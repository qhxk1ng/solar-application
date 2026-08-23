<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

error_reporting(0);
ini_set('display_errors', 0);

try {
    $phone = isset($_REQUEST['phone']) ? trim((string)$_REQUEST['phone']) : null;
    
    if (empty($phone)) {
        throw new Exception("Phone number is required");
    }

    $conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
    if ($conn->connect_error) {
        throw new Exception("DB connection failed: " . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
    $conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS company_name VARCHAR(150) DEFAULT NULL");
    $conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS support_phone VARCHAR(50) DEFAULT NULL");

    $clean = preg_replace('/\D/', '', (string)$phone);
    $raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
    $variants = array_values(array_unique([
        (string)$phone,
        $clean,
        $raw10,
        '+91' . $raw10,
        '91' . $raw10,
        '0' . $raw10,
    ]));

    $vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
    $inSql = implode(',', $vEscaped);
    $phoneEsc = $conn->real_escape_string($phone);

    // Helper to generate unique IDX code
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $generateCode = function() use ($chars, $conn) {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = 'IDX';
            for ($i = 0; $i < 5; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $chk = $conn->query("SELECT dealer_code FROM dealer_data WHERE dealer_code = '$code' LIMIT 1");
            if (!$chk || $chk->num_rows === 0) {
                return $code;
            }
        }
        return 'IDX' . strtoupper(substr(md5(uniqid('', true)), 0, 5));
    };

    // 1. Check users table FIRST for stable dealer_id
    $resUser = $conn->query("SELECT id, username, dealer_id, role, name, phone FROM users WHERE (phone IN ($inSql) OR username IN ($inSql) OR LOWER(TRIM(dealer_id)) = LOWER('$phoneEsc')) AND (role = 'dealer' OR role = 'installer') LIMIT 1");
    if ($resUser && $userRow = $resUser->fetch_assoc()) {
        $existingCode = trim((string)($userRow['dealer_id'] ?? ''));
        $uName = !empty($userRow['name']) ? $userRow['name'] : (!empty($userRow['username']) ? $userRow['username'] : 'Installer');
        $uPhone = !empty($userRow['phone']) ? $userRow['phone'] : $raw10;

        // If stable code already exists, keep it!
        if (!empty($existingCode) && !preg_match('/^\d+$/', $existingCode) && $existingCode !== $raw10 && $existingCode !== $phone) {
            // Ensure dealer_data has the matching row
            $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone) VALUES ('$existingCode', '$raw10', '$uName', '$uName', '$uPhone') ON DUPLICATE KEY UPDATE phone = '$raw10', name = VALUES(name)");
            echo json_encode([
                "status" => "success",
                "dealer_code" => $existingCode,
                "installer_code" => $existingCode
            ]);
            $conn->close();
            exit;
        }

        // If missing or numeric, generate ONE permanent code and store it
        $newCode = $generateCode();
        $conn->query("UPDATE users SET dealer_id = '$newCode' WHERE id = " . (int)$userRow['id']);
        $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone) VALUES ('$newCode', '$raw10', '$uName', '$uName', '$uPhone') ON DUPLICATE KEY UPDATE phone = '$raw10', dealer_code = '$newCode'");
        echo json_encode([
            "status" => "success",
            "dealer_code" => $newCode,
            "installer_code" => $newCode
        ]);
        $conn->close();
        exit;
    }

    // 2. Check dealer_data table
    $resDealer = $conn->query("SELECT dealer_code, name, company_name, support_phone, phone FROM dealer_data WHERE phone IN ($inSql) OR LOWER(TRIM(dealer_code)) = LOWER('$phoneEsc') LIMIT 1");
    if ($resDealer && $dealerRow = $resDealer->fetch_assoc()) {
        $code = trim((string)($dealerRow['dealer_code'] ?? ''));
        $dName = !empty($dealerRow['name']) ? $dealerRow['name'] : 'Installer';
        $dPhone = !empty($dealerRow['phone']) ? $dealerRow['phone'] : $raw10;

        if (!empty($code) && !preg_match('/^\d+$/', $code) && $code !== $raw10 && $code !== $phone) {
            echo json_encode([
                "status" => "success",
                "dealer_code" => $code,
                "installer_code" => $code
            ]);
            $conn->close();
            exit;
        }

        $newCode = $generateCode();
        $oldCodeEsc = $conn->real_escape_string($code);
        $conn->query("UPDATE dealer_data SET dealer_code = '$newCode', phone = '$raw10' WHERE phone IN ($inSql)" . (!empty($code) ? " OR dealer_code = '$oldCodeEsc'" : ""));
        $conn->query("UPDATE users SET dealer_id = '$newCode' WHERE (phone IN ($inSql) OR username IN ($inSql)) AND (role = 'dealer' OR role = 'installer')");
        echo json_encode([
            "status" => "success",
            "dealer_code" => $newCode,
            "installer_code" => $newCode
        ]);
        $conn->close();
        exit;
    }

    // 3. Not found anywhere — auto-create a new installer record in MySQL
    //    This happens when MySQL was cleared but the account still exists
    //    in the PostgreSQL/Node.js backend (the app's primary auth store).
    $newCode = $generateCode();
    $defaultName = 'Installer ' . $raw10;
    $nameEsc = $conn->real_escape_string($defaultName);

    // Create in users table
    $conn->query("INSERT INTO users (username, phone, role, dealer_id, is_verified)
                  VALUES ('$nameEsc', '$raw10', 'installer', '$newCode', 1)
                  ON DUPLICATE KEY UPDATE dealer_id = '$newCode', role = 'installer'");

    // Create in dealer_data table
    $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone)
                  VALUES ('$newCode', '$raw10', '$nameEsc', '$nameEsc', '$raw10')
                  ON DUPLICATE KEY UPDATE dealer_code = '$newCode', phone = '$raw10'");

    $conn->close();
    echo json_encode([
        "status"         => "success",
        "dealer_code"    => $newCode,
        "installer_code" => $newCode,
        "created"        => true,
        "message"        => "Installer auto-registered in MySQL"
    ]);

} catch (Exception $e) {
    echo json_encode([
        "status"  => "error",
        "message" => $e->getMessage()
    ]);
}
?>