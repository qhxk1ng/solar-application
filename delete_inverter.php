<?php
// delete_inverter.php — Remove an inverter from a customer account
header('Content-Type: application/json');
require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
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
    echo json_encode(['status' => 'error', 'message' => 'Serial number is required']);
    exit;
}

if (!checkRateLimit('delete_inverter_' . $serial, 10, 600)) {
    echo json_encode(['status' => 'error', 'message' => 'Rate limit exceeded. Please try again later.']);
    exit;
}

$conn = getDbConnection();
$deleted = [];
$errors  = [];

// ── 1. Remove from customer_data ─────────────────────────────────────────────
$stmt1 = $conn->prepare("DELETE FROM customer_data WHERE Serial = ?");
if ($stmt1) {
    $stmt1->bind_param("s", $serial);
    if ($stmt1->execute()) {
        $deleted[] = 'customer_data (' . $stmt1->affected_rows . ' rows)';
    } else {
        error_log("Error deleting from customer_data: " . $stmt1->error);
        $errors[] = 'customer_data';
    }
    $stmt1->close();
}

// ── 2. Remove from inverter_data_now (live telemetry) ────────────────────────
$stmt2 = $conn->prepare("DELETE FROM inverter_data_now WHERE serial = ?");
if ($stmt2) {
    $stmt2->bind_param("s", $serial);
    if ($stmt2->execute()) {
        $deleted[] = 'inverter_data_now (' . $stmt2->affected_rows . ' rows)';
    } else {
        error_log("Error deleting from inverter_data_now: " . $stmt2->error);
        $errors[] = 'inverter_data_now';
    }
    $stmt2->close();
}

// ── 3. Remove serial binding from users table ─────────────────────────────────
$stmt3 = $conn->prepare("UPDATE users SET serial = NULL WHERE serial = ?");
if ($stmt3) {
    $stmt3->bind_param("s", $serial);
    if ($stmt3->execute()) {
        $deleted[] = 'users (serial unlinked, ' . $stmt3->affected_rows . ' rows)';
    } else {
        error_log("Error unlinking serial from users: " . $stmt3->error);
        $errors[] = 'users';
    }
    $stmt3->close();
}

// ── 4. Optionally clear historical data (inverter_data) ───────────────────────
$clearHistory = !empty($input['clear_history']) && $input['clear_history'] == '1';
if ($clearHistory) {
    $tableCheck = $conn->query("SHOW TABLES LIKE 'inverter_data'");
    if ($tableCheck && $tableCheck->num_rows > 0) {
        $stmt4 = $conn->prepare("DELETE FROM inverter_data WHERE serial = ?");
        if ($stmt4) {
            $stmt4->bind_param("s", $serial);
            if ($stmt4->execute()) {
                $deleted[] = 'inverter_data (' . $stmt4->affected_rows . ' history rows)';
            } else {
                error_log("Error deleting from inverter_data: " . $stmt4->error);
                $errors[] = 'inverter_data';
            }
            $stmt4->close();
        }
    }
}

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
    ]);
}
