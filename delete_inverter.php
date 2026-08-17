<?php
// delete_inverter.php — Remove an inverter from a customer account
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host     = '192.168.1.10';
$user     = 'admin';
$password = 'zeroday3259';
$dbname   = 'dbsolar';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'DB connection failed: ' . $conn->connect_error]);
    exit;
}

// Accept JSON body OR form-encoded POST
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$serial      = trim((string)($input['serial']      ?? ''));
$phone       = trim((string)($input['phone']       ?? ''));
$dealer_code = trim((string)($input['dealer_code'] ?? ''));
$caller      = trim((string)($input['caller']      ?? 'unknown')); // 'installer' | 'customer'

if (empty($serial)) {
    echo json_encode(['status' => 'error', 'message' => 'serial is required']);
    $conn->close();
    exit;
}

$serialEsc = $conn->real_escape_string($serial);
$deleted = [];
$errors  = [];

// ── 1. Remove from customer_data ─────────────────────────────────────────────
$q1 = "DELETE FROM customer_data WHERE Serial = '$serialEsc'";
if ($conn->query($q1)) {
    $deleted[] = 'customer_data (' . $conn->affected_rows . ' rows)';
} else {
    $errors[] = 'customer_data: ' . $conn->error;
}

// ── 2. Remove from inverter_data_now (live telemetry) ────────────────────────
$q2 = "DELETE FROM inverter_data_now WHERE serial = '$serialEsc'";
if ($conn->query($q2)) {
    $deleted[] = 'inverter_data_now (' . $conn->affected_rows . ' rows)';
} else {
    $errors[] = 'inverter_data_now: ' . $conn->error;
}

// ── 3. Remove serial binding from users table ─────────────────────────────────
$q3 = "UPDATE users SET serial = NULL WHERE serial = '$serialEsc'";
if ($conn->query($q3)) {
    $deleted[] = 'users (serial unlinked, ' . $conn->affected_rows . ' rows)';
} else {
    $errors[] = 'users: ' . $conn->error;
}

// ── 4. Optionally clear historical data (inverter_data) ───────────────────────
// NOTE: historical data is preserved by default; pass clear_history=1 to wipe it
$clearHistory = !empty($input['clear_history']) && $input['clear_history'] == '1';
if ($clearHistory) {
    // Only delete if table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'inverter_data'");
    if ($tableCheck && $tableCheck->num_rows > 0) {
        $q4 = "DELETE FROM inverter_data WHERE serial = '$serialEsc'";
        if ($conn->query($q4)) {
            $deleted[] = 'inverter_data (' . $conn->affected_rows . ' history rows)';
        } else {
            $errors[] = 'inverter_data: ' . $conn->error;
        }
    }
}

$conn->close();

if (empty($errors)) {
    echo json_encode([
        'status'  => 'success',
        'message' => 'Inverter deleted successfully',
        'serial'  => $serial,
        'deleted' => $deleted,
    ]);
} else {
    echo json_encode([
        'status'  => 'partial',
        'message' => 'Completed with some errors',
        'serial'  => $serial,
        'deleted' => $deleted,
        'errors'  => $errors,
    ]);
}
?>
