<?php
header('Content-Type: application/json');

try {
    // Get phone number from either GET or POST
    $phone = isset($_REQUEST['phone']) ? filter_var($_REQUEST['phone'], FILTER_SANITIZE_STRING) : null;
    
    if (empty($phone)) {
        throw new Exception("Phone number is required");
    }

    $conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
    
    if ($conn->connect_error) {
        throw new Exception("DB connection failed: " . $conn->connect_error);
    }

    // Use prepared statement for security
    $stmt = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE phone = ? LIMIT 1");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        echo json_encode([
            "status" => "success",
            "dealer_code" => $row['dealer_code'],
            "installer_code" => $row['dealer_code']
        ]);
    } else {
        throw new Exception("Dealer not found for phone: $phone");
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>