<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Connection failed: " . $conn->connect_error]));
}
$conn->set_charset('utf8mb4');

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    $data = $_POST;
}

$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS company_name VARCHAR(150) DEFAULT NULL");
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS support_phone VARCHAR(50) DEFAULT NULL");

$dealer_code  = isset($data['dealer_code'])  ? $conn->real_escape_string(trim($data['dealer_code']))  : '';
$phone        = isset($data['phone'])        ? $conn->real_escape_string(trim($data['phone']))        : '';
$name         = isset($data['name'])         ? $conn->real_escape_string(trim($data['name']))         : '';
$company_name = isset($data['company_name']) ? $conn->real_escape_string(trim($data['company_name'])) : '';
$support_phone= isset($data['support_phone'])? $conn->real_escape_string(trim($data['support_phone'])): '';
$rawPass      = isset($data['password'])     ? trim((string)$data['password'])                       : '';

if (empty($dealer_code)) {
    die(json_encode(["status" => "error", "message" => "Installer code required"]));
}

$isPassUpdate = (!empty($rawPass) && $rawPass !== '••••••••' && $rawPass !== '***' && strpos($rawPass, '$2y$') !== 0 && strpos($rawPass, '$2a$') !== 0);

if ($isPassUpdate) {
    $hashedPass = password_hash($rawPass, PASSWORD_BCRYPT);
    $passEsc = $conn->real_escape_string($hashedPass);
    
    $sql = "INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone, password)
            VALUES ('$dealer_code', '$phone', '$name', '$company_name', '$support_phone', '$passEsc')
            ON DUPLICATE KEY UPDATE 
                phone = IF('$phone' != '', '$phone', phone),
                name = IF('$name' != '', '$name', name),
                company_name = IF('$company_name' != '', '$company_name', company_name),
                support_phone = IF('$support_phone' != '', '$support_phone', support_phone),
                password = '$passEsc'";
            
    $userSql = "UPDATE users SET password='$passEsc', phone='$phone', username='$name' WHERE username='$dealer_code' OR dealer_id='$dealer_code'";
    $conn->query($userSql);
} else {
    $sql = "INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone, password)
            VALUES ('$dealer_code', '$phone', '$name', '$company_name', '$support_phone', '')
            ON DUPLICATE KEY UPDATE 
                phone = IF('$phone' != '', '$phone', phone),
                name = IF('$name' != '', '$name', name),
                company_name = IF('$company_name' != '', '$company_name', company_name),
                support_phone = IF('$support_phone' != '', '$support_phone', support_phone)";
}

if ($conn->query($sql)) {
    echo json_encode([
        "status" => "success",
        "message" => "Updated installer: $dealer_code",
        "dealer_code" => $dealer_code,
        "company_name" => $company_name,
        "support_phone" => $support_phone
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Error: " . $conn->error]);
}
$conn->close();
?>
