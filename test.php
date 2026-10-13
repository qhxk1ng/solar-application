<?php
// Comprehensive Dealer Code d07 Scanner & Purger
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "192.168.1.10";
$username   = "admin";
$password   = "zeroday3259";
$dbname     = "dbsolar";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed: " . $conn->connect_error]);
    exit;
}
$conn->set_charset("utf8mb4");

$action = $_GET['action'] ?? 'scan_and_clean';
$targetCode = 'd07';

function scanAllTables($conn, $targetCode) {
    $matches = [];
    $targetEsc = $conn->real_escape_string($targetCode);
    
    // Get all tables and columns of char/text type
    $sql = "SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = 'dbsolar' 
              AND DATA_TYPE IN ('varchar', 'char', 'text', 'mediumtext', 'longtext', 'tinytext')";
    $res = $conn->query($sql);
    
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $t = $row['TABLE_NAME'];
            $c = $row['COLUMN_NAME'];
            
            $q = "SELECT `$c` AS matched_val, COUNT(*) AS count_val 
                  FROM `$t` 
                  WHERE LOWER(TRIM(`$c`)) = LOWER('$targetEsc') OR `$c` LIKE '%$targetEsc%'
                  GROUP BY `$c`";
            $subRes = @$conn->query($q);
            if ($subRes && $subRes->num_rows > 0) {
                while ($subRow = $subRes->fetch_assoc()) {
                    $matches[] = [
                        'table' => $t,
                        'column' => $c,
                        'value' => $subRow['matched_val'],
                        'count' => (int)$subRow['count_val']
                    ];
                }
            }
        }
    }
    return $matches;
}

// 1. Initial scan
$initialMatches = scanAllTables($conn, $targetCode);

// 2. Perform targeted cleanup if requested
$cleaned = [];
if ($action === 'scan_and_clean' || $action === 'clean') {
    // Unlink in customer_data
    $r1 = $conn->query("UPDATE customer_data SET Appuser = '' WHERE LOWER(TRIM(Appuser)) = 'd07'");
    $cleaned['customer_data_Appuser'] = $conn->affected_rows;

    // Unlink in inverter_data_now
    $r2 = $conn->query("UPDATE inverter_data_now SET dealercode = '' WHERE LOWER(TRIM(dealercode)) = 'd07'");
    $cleaned['inverter_data_now_dealercode'] = $conn->affected_rows;

    // Delete from dealer_data
    $r3 = $conn->query("DELETE FROM dealer_data WHERE LOWER(TRIM(dealer_code)) = 'd07'");
    $cleaned['dealer_data'] = $conn->affected_rows;

    // Clear dealer_id in users
    $r4 = $conn->query("UPDATE users SET dealer_id = '' WHERE LOWER(TRIM(dealer_id)) = 'd07'");
    $cleaned['users_dealer_id'] = $conn->affected_rows;

    // Delete user if username or name was d07
    $r5 = $conn->query("DELETE FROM users WHERE LOWER(TRIM(username)) = 'd07'");
    $cleaned['users_username_d07'] = $conn->affected_rows;

    // Delete from deletion_requests
    $r6 = $conn->query("DELETE FROM deletion_requests WHERE LOWER(TRIM(dealer_code)) = 'd07'");
    $cleaned['deletion_requests'] = $conn->affected_rows;
}

// 3. Post-cleanup re-scan
$finalMatches = scanAllTables($conn, $targetCode);

echo json_encode([
    'status' => 'success',
    'initial_matches_found' => count($initialMatches),
    'initial_details' => $initialMatches,
    'cleanup_affected_rows' => $cleaned,
    'final_matches_remaining' => count($finalMatches),
    'final_details' => $finalMatches,
    'verified_clean' => (count($finalMatches) === 0)
], JSON_PRETTY_PRINT);

$conn->close();
