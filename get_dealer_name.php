<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!$data) $data = $_REQUEST;

$dealer_code = trim($data['dealer_code'] ?? $data['code'] ?? $data['installer_code'] ?? $data['phone'] ?? '');

$conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}
$conn->set_charset('utf8mb4');

if (empty($dealer_code)) {
    echo json_encode(["status" => "error", "message" => "Installer code is required"]);
    $conn->close();
    exit;
}

$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS company_name VARCHAR(150) DEFAULT NULL");
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS support_phone VARCHAR(50) DEFAULT NULL");
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS email VARCHAR(150) DEFAULT NULL");
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS address TEXT DEFAULT NULL");
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS city VARCHAR(100) DEFAULT NULL");
$conn->query("ALTER TABLE dealer_data ADD COLUMN IF NOT EXISTS state VARCHAR(100) DEFAULT NULL");

$codeEsc = $conn->real_escape_string($dealer_code);

// Generate phone variants if code is numeric
$clean = preg_replace('/\D/', '', $dealer_code);
$raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
$variants = array_values(array_unique([
    (string)$dealer_code,
    $raw10,
    '+91' . $raw10,
    '91' . $raw10,
    '0' . $raw10,
]));
$vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
$phoneInSql = implode(',', $vEscaped);

$sql = "SELECT dealer_code, name, company_name, support_phone, phone, email, address, city, state 
        FROM dealer_data 
        WHERE dealer_code = '$codeEsc' OR phone IN ($phoneInSql) 
        LIMIT 1";

$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {
    $companyName = !empty($row['company_name']) ? $row['company_name'] : (!empty($row['name']) ? $row['name'] : 'Solar Installer');
    $supportPhone = !empty($row['support_phone']) ? $row['support_phone'] : (!empty($row['phone']) ? $row['phone'] : '');
    $contactName = !empty($row['name']) ? $row['name'] : $companyName;
    $installerPhone = !empty($row['phone']) ? $row['phone'] : '';

    $addrParts = array_filter([$row['address'] ?? '', $row['city'] ?? '', $row['state'] ?? ''], fn($p) => !empty(trim($p)));
    $fullAddress = implode(', ', $addrParts);

    echo json_encode([
        "status"          => "success",
        "dealer_code"     => $row['dealer_code'],
        "installer_code"  => $row['dealer_code'],
        "company_name"    => $companyName,
        "contact_name"    => $contactName,
        "name"            => $contactName,
        "phone"           => $installerPhone,
        "installer_phone" => $installerPhone,
        "support_phone"   => $supportPhone,
        "email"           => $row['email'] ?? '',
        "address"         => $row['address'] ?? '',
        "city"            => $row['city'] ?? '',
        "state"           => $row['state'] ?? '',
        "full_address"    => $fullAddress,
    ]);
} else {
    // Fallback: Check users table for dealer account
    $userSql = "SELECT id, username, phone, email, dealer_id FROM users 
                WHERE (dealer_id = '$codeEsc' OR username = '$codeEsc' OR phone IN ($phoneInSql)) 
                AND role = 'dealer' LIMIT 1";
    $userRes = $conn->query($userSql);
    if ($userRes && $uRow = $userRes->fetch_assoc()) {
        $uName = $uRow['username'] ?? 'Solar Installer';
        $uPhone = $uRow['phone'] ?? '';
        $uDealer = !empty($uRow['dealer_id']) ? $uRow['dealer_id'] : $codeEsc;
        echo json_encode([
            "status"          => "success",
            "dealer_code"     => $uDealer,
            "installer_code"  => $uDealer,
            "company_name"    => $uName,
            "contact_name"    => $uName,
            "name"            => $uName,
            "phone"           => $uPhone,
            "installer_phone" => $uPhone,
            "support_phone"   => $uPhone,
            "email"           => $uRow['email'] ?? '',
            "address"         => '',
            "city"            => '',
            "state"           => '',
            "full_address"    => '',
        ]);
    } else {
        echo json_encode([
            "status"  => "error", 
            "message" => "No installer found matching '$dealer_code'. Please check the code."
        ]);
    }
}

$conn->close();
?>
