<?php
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!$data || !is_array($data)) $data = $_REQUEST;

    $dealer_code = trim((string)($data['dealer_code'] ?? $data['code'] ?? $data['installer_code'] ?? $data['phone'] ?? ''));

    if (empty($dealer_code)) {
        echo json_encode(["status" => "error", "message" => "Installer code is required"]);
        exit;
    }

    @mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
    if ($conn->connect_error) {
        echo json_encode(["status" => "error", "message" => "Database connection failed"]);
        exit;
    }
    $conn->set_charset('utf8mb4');

    // Auto-migrate missing columns safely
    @$conn->query("ALTER TABLE `dealer_data` ADD COLUMN `company_name` VARCHAR(150) DEFAULT NULL");
    @$conn->query("ALTER TABLE `dealer_data` ADD COLUMN `support_phone` VARCHAR(50) DEFAULT NULL");

    $codeClean = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $dealer_code));
    $codeEsc = $conn->real_escape_string($dealer_code);
    $cleanEsc = $conn->real_escape_string($codeClean);

    // Generate phone variants if code or query looks like a phone number
    $clean = preg_replace('/\D/', '', $dealer_code);
    $raw10 = (strlen($clean) >= 10) ? substr($clean, -10) : $clean;
    $variants = array_values(array_unique([
        (string)$dealer_code,
        $clean,
        $raw10,
        '+91' . $raw10,
        '91' . $raw10,
        '0' . $raw10,
    ]));
    $vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $variants);
    $phoneInSql = implode(',', $vEscaped);

    // 1. Inspect existing columns in dealer_data
    $existingCols = [];
    $colRes = $conn->query("SHOW COLUMNS FROM dealer_data");
    if ($colRes) {
        while ($c = $colRes->fetch_assoc()) {
            $existingCols[] = strtolower($c['Field']);
        }
    }

    $selectCols = ["dealer_code", "name", "phone"];
    if (in_array('email', $existingCols)) $selectCols[] = "email";
    if (in_array('company_name', $existingCols)) $selectCols[] = "company_name";
    if (in_array('support_phone', $existingCols)) $selectCols[] = "support_phone";
    if (in_array('address', $existingCols)) $selectCols[] = "address";
    if (in_array('city', $existingCols)) $selectCols[] = "city";
    if (in_array('state', $existingCols)) $selectCols[] = "state";

    $selectSql = implode(', ', $selectCols);

    $whereParts = [
        "LOWER(TRIM(dealer_code)) = LOWER('$codeEsc')",
        "UPPER(TRIM(dealer_code)) = '$cleanEsc'",
        "phone IN ($phoneInSql)"
    ];
    if (in_array('support_phone', $existingCols)) {
        $whereParts[] = "(support_phone IS NOT NULL AND support_phone IN ($phoneInSql))";
    }
    if (in_array('company_name', $existingCols)) {
        $whereParts[] = "LOWER(TRIM(company_name)) = LOWER('$codeEsc')";
    }
    $whereSql = implode(' OR ', $whereParts);

    $sql = "SELECT $selectSql FROM dealer_data WHERE $whereSql LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        $codeFound = $row['dealer_code'] ?? $dealer_code;
        $companyName = trim((string)($row['company_name'] ?? ''));
        $contactName = trim((string)($row['name'] ?? ''));
        $installerPhone = trim((string)($row['phone'] ?? ''));
        $supportPhone = trim((string)($row['support_phone'] ?? ''));
        $email = trim((string)($row['email'] ?? ''));

        // If company_name, phone, or email is empty, look up users table to enrich profile
        if (empty($companyName) || empty($installerPhone) || empty($email)) {
            $uRes = $conn->query("SELECT username, phone, email, name FROM users WHERE (LOWER(TRIM(dealer_id)) = LOWER('$codeEsc') OR UPPER(TRIM(dealer_id)) = '$cleanEsc' OR phone IN ($phoneInSql)) AND (role = 'dealer' OR role = 'installer') LIMIT 1");
            if ($uRes && $uRow = $uRes->fetch_assoc()) {
                if (empty($companyName) && !empty($uRow['name'])) $companyName = $uRow['name'];
                if (empty($companyName) && !empty($uRow['username'])) $companyName = $uRow['username'];
                if (empty($installerPhone) && !empty($uRow['phone'])) $installerPhone = $uRow['phone'];
                if (empty($email) && !empty($uRow['email'])) $email = $uRow['email'];
            }
        }

        if (empty($companyName)) {
            $companyName = !empty($contactName) ? $contactName : 'Solar Installer';
        }
        if (empty($contactName)) {
            $contactName = $companyName;
        }
        if (empty($supportPhone)) {
            $supportPhone = $installerPhone;
        }

        $addrParts = array_filter([$row['address'] ?? '', $row['city'] ?? '', $row['state'] ?? ''], function($p) { return !empty(trim((string)$p)); });
        $fullAddress = implode(', ', $addrParts);

        echo json_encode([
            "status"          => "success",
            "dealer_code"     => $codeFound,
            "installer_code"  => $codeFound,
            "company_name"    => $companyName,
            "contact_name"    => $contactName,
            "name"            => $contactName,
            "phone"           => $installerPhone,
            "installer_phone" => $installerPhone,
            "support_phone"   => $supportPhone,
            "email"           => $email,
            "address"         => $row['address'] ?? '',
            "city"            => $row['city'] ?? '',
            "state"           => $row['state'] ?? '',
            "full_address"    => $fullAddress,
        ]);
        $conn->close();
        exit;
    }

    // 2. Fallback: Check users table for dealer / installer account
    $userSql = "SELECT id, username, phone, email, dealer_id, name FROM users 
                WHERE (LOWER(TRIM(dealer_id)) = LOWER('$codeEsc') OR UPPER(TRIM(dealer_id)) = '$cleanEsc' OR LOWER(TRIM(username)) = LOWER('$codeEsc') OR phone IN ($phoneInSql)) 
                AND (role = 'dealer' OR role = 'installer' OR (dealer_id IS NOT NULL AND dealer_id != '')) LIMIT 1";
    $userRes = $conn->query($userSql);
    if ($userRes && $uRow = $userRes->fetch_assoc()) {
        $uName = !empty($uRow['name']) ? $uRow['name'] : (!empty($uRow['username']) ? $uRow['username'] : 'Solar Installer');
        $uPhone = $uRow['phone'] ?? '';
        $uDealer = !empty($uRow['dealer_id']) ? $uRow['dealer_id'] : $dealer_code;

        // Auto-sync into dealer_data safely
        $uEscCode = $conn->real_escape_string($uDealer);
        $uEscName = $conn->real_escape_string($uName);
        $uEscPhone = $conn->real_escape_string($uPhone);
        
        $hasCompanyCol = in_array('company_name', $existingCols);
        $hasSupportCol = in_array('support_phone', $existingCols);

        if ($hasCompanyCol && $hasSupportCol) {
            $conn->query("INSERT INTO dealer_data (dealer_code, phone, name, company_name, support_phone) 
                          VALUES ('$uEscCode', '$uEscPhone', '$uEscName', '$uEscName', '$uEscPhone') 
                          ON DUPLICATE KEY UPDATE name = VALUES(name), company_name = VALUES(company_name)");
        } else {
            $conn->query("INSERT INTO dealer_data (dealer_code, phone, name) 
                          VALUES ('$uEscCode', '$uEscPhone', '$uEscName') 
                          ON DUPLICATE KEY UPDATE name = VALUES(name)");
        }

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
        $conn->close();
        exit;
    }

    echo json_encode([
        "status"  => "error", 
        "message" => "No installer found matching '$dealer_code'. Please check the code or phone."
    ]);
    $conn->close();

} catch (Exception $e) {
    echo json_encode([
        "status"  => "error",
        "message" => "Server error: " . $e->getMessage()
    ]);
}
?>
