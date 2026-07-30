<?php
/**
 * Sync app-created account credentials into the Solar PHP app's local users table.
 *
 * This allows a registration completed in the new Flutter app to also work for
 * the legacy PHP-based solar project and inverter local access flow.
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

function normalizePhone($phone) {
    $phone = trim((string) $phone);
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (strlen($phone) > 10 && strpos($phone, '91') === 0) {
        $phone = substr($phone, 2);
    }

    if (strlen($phone) > 10) {
        $phone = substr($phone, -10);
    }

    $phone = ltrim($phone, '0');
    return $phone;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Method not allowed']));
}

$phone = normalizePhone($_POST['phone'] ?? ($_GET['phone'] ?? ''));
$password = $_POST['password'] ?? ($_GET['password'] ?? '');
$name = trim((string) ($_POST['name'] ?? ($_GET['name'] ?? '')));
$email = trim((string) ($_POST['email'] ?? ($_GET['email'] ?? '')));
$roleRaw = trim(strtolower((string) ($_POST['role'] ?? ($_GET['role'] ?? 'customer'))));

if (empty($phone) || empty($password)) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Phone and password are required']));
}

if ($roleRaw === 'owner' || $roleRaw === 'customer' || $roleRaw === 'user') {
    $role = 'customer';
} else {
    $role = $roleRaw !== '' ? $roleRaw : 'customer';
}

$username = $name !== '' ? substr($name, 0, 50) : substr($phone, 0, 15);
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

$conn = new mysqli('192.168.1.10', 'admin', 'zeroday3259', 'dbsolar');
if ($conn->connect_error) {
    http_response_code(500);
    exit(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

$phoneEsc = $conn->real_escape_string($phone);
$usernameEsc = $conn->real_escape_string($username);
$emailEsc = $conn->real_escape_string($email);
$roleEsc = $conn->real_escape_string($role);
$hashEsc = $conn->real_escape_string($hashedPassword);

$result = $conn->query("SELECT id FROM users WHERE phone = '$phoneEsc' OR username = '$usernameEsc' LIMIT 1");

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $userId = (int) $row['id'];
    $updateSql = "UPDATE users SET username = '$usernameEsc', password = '$hashEsc', email = '$emailEsc', role = '$roleEsc', phone = '$phoneEsc', is_verified = 1 WHERE id = $userId";
    if (!$conn->query($updateSql)) {
        $conn->close();
        http_response_code(500);
        exit(json_encode(['success' => false, 'message' => 'Failed to update local account']));
    }
} else {
    $insertSql = "INSERT INTO users (username, password, email, role, dealer_id, phone, is_verified) VALUES ('$usernameEsc', '$hashEsc', '$emailEsc', '$roleEsc', '', '$phoneEsc', 1)";
    if (!$conn->query($insertSql)) {
        $conn->close();
        http_response_code(500);
        exit(json_encode(['success' => false, 'message' => 'Failed to create local account']));
    }
}

$conn->close();

http_response_code(200);
exit(json_encode([
    'success' => true,
    'message' => 'Local solar account synced',
    'phone' => $phone,
]));
?>
