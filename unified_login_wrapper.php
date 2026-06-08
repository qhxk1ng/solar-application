<?php
/**
 * Unified Login Wrapper
 * Handles login for both Index Care (Support app) and Index Solar accounts
 * 
 * This endpoint:
 * 1. Tries Support app backend unified-login (Index Care accounts)
 * 2. Falls back to local Solar app login if Support app unavailable
 * 3. Syncs Solar accounts to Support app on first login
 * 
 * Usage: POST /unified_login_wrapper.php
 * Body: { "phone": "9876543210", "password": "test123" }
 */

header('Content-Type: application/json');

// Support app backend configuration
$SUPPORT_APP_URL = getenv('SUPPORT_APP_API_URL') ?: 'http://localhost:5000/api';
$SUPPORT_APP_TIMEOUT = 5; // seconds

// MySQL Solar app configuration
$SOLAR_DB_HOST = getenv('SOLAR_DB_HOST') ?: 'localhost';
$SOLAR_DB_USER = getenv('SOLAR_DB_USER') ?: 'root';
$SOLAR_DB_PASSWORD = getenv('SOLAR_DB_PASSWORD') ?: '';
$SOLAR_DB_NAME = getenv('SOLAR_DB_NAME') ?: 'dbsolar';

function tryUnifiedLoginFromSupport($phone, $password) {
    global $SUPPORT_APP_URL, $SUPPORT_APP_TIMEOUT;
    
    $url = $SUPPORT_APP_URL . '/auth/unified-login';
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $SUPPORT_APP_TIMEOUT,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'phoneNumber' => $phone,
            'password' => $password,
        ]),
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (isset($data['token']) && isset($data['user'])) {
            return [
                'success' => true,
                'source' => 'support_app',
                'user' => $data['user'],
                'token' => $data['token'],
                'isNewSync' => $data['isNewSync'] ?? false,
            ];
        }
    }
    
    return null;
}

function tryLocalSolarLogin($phone, $password) {
    global $SOLAR_DB_HOST, $SOLAR_DB_USER, $SOLAR_DB_PASSWORD, $SOLAR_DB_NAME;
    
    try {
        $conn = new mysqli($SOLAR_DB_HOST, $SOLAR_DB_USER, $SOLAR_DB_PASSWORD, $SOLAR_DB_NAME);
        
        if ($conn->connect_error) {
            return null;
        }
        
        // Query user from users table
        $sql = "SELECT * FROM users WHERE phone = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        $stmt->close();
        $conn->close();
        
        if ($user && $user['password'] === $password) {
            return [
                'success' => true,
                'source' => 'solar_app',
                'user' => [
                    'phone' => $user['phone'],
                    'email' => $user['email'] ?? null,
                    'role' => $user['role'] ?? 'CUSTOMER',
                    'serial' => $user['serial'] ?? null,
                    'status' => $user['status'] ?? 'verified',
                ],
                'token' => null, // No token for local auth
                'isNewSync' => false,
            ];
        }
        
    } catch (Exception $e) {
        // Database error, continue
    }
    
    return null;
}

function syncSolarToSupport($phone, $password, $userData) {
    global $SUPPORT_APP_URL;
    
    // Attempt to sync Solar account to Support app
    $url = $SUPPORT_APP_URL . '/auth/register';
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'phoneNumber' => $phone,
            'password' => $password,
            'email' => $userData['email'] ?? null,
            'role' => 'CUSTOMER',
        ]),
    ]);
    
    curl_exec($ch);
    curl_close($ch);
    
    // Don't wait for response, just attempt sync
    return true;
}

// Main logic
$input = json_decode(file_get_contents('php://input'), true);
$phone = $input['phone'] ?? null;
$password = $input['password'] ?? null;

if (!$phone || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'Phone and password required']);
    exit;
}

// Step 1: Try Support app unified-login first (includes Index Care + synced Solar accounts)
$result = tryUnifiedLoginFromSupport($phone, $password);

if ($result) {
    http_response_code(200);
    echo json_encode($result);
    exit;
}

// Step 2: Try local Solar login as fallback
$result = tryLocalSolarLogin($phone, $password);

if ($result) {
    // Attempt to sync this account to Support app for future use
    syncSolarToSupport($phone, $password, $result['user']);
    
    http_response_code(200);
    echo json_encode($result);
    exit;
}

// No account found
http_response_code(401);
echo json_encode(['error' => 'Invalid credentials']);
exit;
?>
