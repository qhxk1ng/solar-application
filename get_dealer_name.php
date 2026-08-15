<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$dealer_code = trim($_GET['dealer_code'] ?? $_GET['code'] ?? $_GET['phone'] ?? '');

$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}
$conn->set_charset('utf8mb4');

if (empty($dealer_code)) {
    echo json_encode(["status" => "error", "message" => "Dealer code required"]);
    $conn->close();
    exit;
}

$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS company_name VARCHAR(150) DEFAULT NULL");
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS support_phone VARCHAR(50) DEFAULT NULL");

$codeEsc = $conn->real_escape_string($dealer_code);
$result = $conn->query("SELECT dealer_code, name, company_name, support_phone, phone FROM dealer_data WHERE dealer_code = '$codeEsc' OR phone = '$codeEsc' LIMIT 1");

if ($result && $row = $result->fetch_assoc()) {
    $companyName = !empty($row['company_name']) ? $row['company_name'] : $row['name'];
    $supportPhone = !empty($row['support_phone']) ? $row['support_phone'] : $row['phone'];

    echo json_encode([
        "status"        => "success",
        "dealer_code"   => $row['dealer_code'],
        "name"          => $row['name'] ?? '',
        "phone"         => $row['phone'] ?? '',
        "company_name"  => $companyName ?? '',
        "support_phone" => $supportPhone ?? '',
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Installer not found"]);
}

$conn->close();
?>
