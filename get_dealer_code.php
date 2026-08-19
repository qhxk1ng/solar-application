<?php
header('Content-Type: application/json');

try {
    // Get phone number from either GET or POST
    $phone = isset($_REQUEST['phone']) ? preg_replace('/[^0-9+]/', '', (string)$_REQUEST['phone']) : null;
    
    if (empty($phone)) {
        throw new Exception("Phone number is required");
    }

    $conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
    
    if ($conn->connect_error) {
        throw new Exception("DB connection failed: " . $conn->connect_error);
    }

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

    // 1. Check dealer_data table
    $res1 = $conn->query("SELECT dealer_code FROM dealer_data WHERE phone IN ($inSql) LIMIT 1");
    if ($res1 && $row1 = $res1->fetch_assoc()) {
        echo json_encode([
            "status" => "success",
            "dealer_code" => $row1['dealer_code'],
            "installer_code" => $row1['dealer_code']
        ]);
        $conn->close();
        exit;
    }

    // 2. Check users table dealer_id column (ONLY for dealer/installer accounts, NEVER for customers)
    $res2 = $conn->query("SELECT dealer_id FROM users WHERE (phone IN ($inSql) OR username IN ($inSql)) AND (role = 'dealer' OR role = 'installer') AND dealer_id != '' LIMIT 1");
    if ($res2 && $row2 = $res2->fetch_assoc()) {
        echo json_encode([
            "status" => "success",
            "dealer_code" => $row2['dealer_id'],
            "installer_code" => $row2['dealer_id']
        ]);
        $conn->close();
        exit;
    }
    $conn->close();

    throw new Exception("Dealer not found for phone: $phone");
    
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>