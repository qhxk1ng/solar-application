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

    $placeholders = implode(',', array_fill(0, count($variants), '?'));
    $types = str_repeat('s', count($variants));

    // 1. Check dealer_data table
    $stmt = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE phone IN ($placeholders) LIMIT 1");
    $stmt->bind_param($types, ...$variants);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        echo json_encode([
            "status" => "success",
            "dealer_code" => $row['dealer_code'],
            "installer_code" => $row['dealer_code']
        ]);
        $stmt->close();
        $conn->close();
        exit;
    }
    $stmt->close();

    // 2. Check users table dealer_id column
    $stmt2 = $conn->prepare("SELECT dealer_id FROM users WHERE phone IN ($placeholders) AND dealer_id != '' LIMIT 1");
    $stmt2->bind_param($types, ...$variants);
    $stmt2->execute();
    $result2 = $stmt2->get_result();

    if ($result2->num_rows === 1) {
        $row = $result2->fetch_assoc();
        echo json_encode([
            "status" => "success",
            "dealer_code" => $row['dealer_id'],
            "installer_code" => $row['dealer_id']
        ]);
        $stmt2->close();
        $conn->close();
        exit;
    }
    $stmt2->close();
    $conn->close();

    throw new Exception("Dealer not found for phone: $phone");
    
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>