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
    $phone = isset($_REQUEST['phone']) ? preg_replace('/[^0-9+]/', '', (string)$_REQUEST['phone']) : null;
    
    if (empty($phone)) {
        throw new Exception("Phone number is required");
    }

    $conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
    if ($conn->connect_error) {
        throw new Exception("DB connection failed: " . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');

    $clean = preg_replace('/\D/', '', (string)$phone);
    $raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
    $variants = array_values(array_unique([
        (string)$phone,
        $raw10,
        '+91' . $raw10,
        '91' . $raw10,
        '0' . $raw10,
    ]));

    $vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
    $inSql = implode(',', $vEscaped);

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

    // 1. Check dealer_data table
    $res1 = $conn->query("SELECT dealer_code, name, company_name, support_phone FROM dealer_data WHERE phone IN ($inSql) LIMIT 1");
    if ($res1 && $row1 = $res1->fetch_assoc()) {
        $code = trim((string)($row1['dealer_code'] ?? ''));
        // If code is empty or purely numeric (like phone number), replace with a proper IDX code
        if (empty($code) || preg_match('/^\d+$/', $code) || $code === $raw10 || $code === $phone) {
            $newCode = $generateCode();
            $oldCodeEsc = $conn->real_escape_string($code);
            $conn->query("UPDATE dealer_data SET dealer_code = '$newCode', phone = '$raw10' WHERE phone IN ($inSql)" . (!empty($code) ? " OR dealer_code = '$oldCodeEsc'" : ""));
            $conn->query("UPDATE users SET dealer_id = '$newCode' WHERE (phone IN ($inSql) OR username IN ($inSql)) AND (role = 'dealer' OR role = 'installer')");
            $code = $newCode;
        }
        echo json_encode([
            "status" => "success",
            "dealer_code" => $code,
            "installer_code" => $code
        ]);
        $conn->close();
        exit;
    }

    // 2. Check users table for dealer / installer account
    $res2 = $conn->query("SELECT id, username, dealer_id, role, name FROM users WHERE (phone IN ($inSql) OR username IN ($inSql)) AND (role = 'dealer' OR role = 'installer') LIMIT 1");
    if ($res2 && $row2 = $res2->fetch_assoc()) {
        $code = trim((string)($row2['dealer_id'] ?? ''));
        $uName = $row2['name'] ?? ($row2['username'] ?? 'Installer');
        if (empty($code) || preg_match('/^\d+$/', $code) || $code === $raw10 || $code === $phone) {
            $newCode = $generateCode();
            $conn->query("UPDATE users SET dealer_id = '$newCode' WHERE id = " . (int)$row2['id']);
            $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone) VALUES ('$newCode', '$raw10', '$uName', '$uName', '$raw10') ON DUPLICATE KEY UPDATE phone = '$raw10', dealer_code = '$newCode'");
            $code = $newCode;
        } else {
            // Ensure dealer_data has the row
            $conn->query("INSERT IGNORE INTO dealer_data (dealer_code, phone, name, company_name, support_phone) VALUES ('$code', '$raw10', '$uName', '$uName', '$raw10')");
        }
        echo json_encode([
            "status" => "success",
            "dealer_code" => $code,
            "installer_code" => $code
        ]);
        $conn->close();
        exit;
    }
    $conn->close();

    throw new Exception("Installer not found for phone: $phone");
    
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>