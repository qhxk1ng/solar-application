<?php
/**
 * Solar App Integration with Support App Unified Auth
 * 
 * This file provides functions to communicate with the Support App's unified login endpoint
 * Allows Solar app to authenticate users against the centralized Support app backend
 * 
 * Configuration:
 * - Set SUPPORT_APP_API_URL to your Support app backend URL
 * - Example: http://your-backend-url:5000/api
 */

// Support App Backend Configuration
if (!defined('SUPPORT_APP_API_URL')) {
    define('SUPPORT_APP_API_URL', getenv('SUPPORT_APP_API_URL') ?: 'http://localhost:5000/api');
}
if (!defined('SUPPORT_APP_TIMEOUT')) {
    define('SUPPORT_APP_TIMEOUT', 10); // seconds
}

/**
 * Unified login with Support App backend
 * Authenticates phone + password against centralized database
 * Automatically syncs Solar app accounts to Support app
 * 
 * @param string $phoneNumber User's phone number
 * @param string $password User's password
 * 
 * @return array {
 *   success: bool,
 *   message: string,
 *   data: {
 *     user: { id, phoneNumber, name, email, roles, activeRole },
 *     token: string (JWT),
 *     isNewSync: bool (true if account was just synced from Solar)
 *   },
 *   error?: string
 * }
 */
function unifiedAppLogin($phoneNumber, $password) {
    try {
        $url = SUPPORT_APP_API_URL . '/auth/unified-login';
        
        $payload = json_encode([
            'phoneNumber' => $phoneNumber,
            'password' => $password
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => SUPPORT_APP_TIMEOUT,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($payload)
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            error_log("[Solar Auth] Curl error: $error");
            return [
                'success' => false,
                'message' => 'Connection error with backend',
                'error' => $error
            ];
        }

        if ($httpCode !== 200) {
            error_log("[Solar Auth] HTTP $httpCode: $response");
            $decoded = json_decode($response, true);
            return [
                'success' => false,
                'message' => $decoded['message'] ?? 'Authentication failed',
                'error' => $decoded['message'] ?? 'Unknown error'
            ];
        }

        $decoded = json_decode($response, true);
        error_log("[Solar Auth] Login successful for: $phoneNumber, IsNewSync: " . ($decoded['data']['isNewSync'] ? 'true' : 'false'));
        
        return [
            'success' => true,
            'message' => $decoded['message'],
            'data' => $decoded['data'],
            'token' => $decoded['data']['token'] ?? null
        ];

    } catch (Exception $e) {
        error_log("[Solar Auth] Exception: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An error occurred during authentication',
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Local Solar login fallback
 * Use this if Support app is not available
 * 
 * @param string $phoneNumber User's phone number
 * @param string $password User's password
 * 
 * @return array Associative array with login result
 */
function localSolarLogin($phoneNumber, $password) {
    global $conn; // Assuming $conn is your MySQL connection
    
    if (!$conn) {
        $conn = new mysqli("192.168.1.10", "admin", "zeroday3259", "dbsolar");
        if ($conn->connect_error) {
            return [
                'success' => false,
                'message' => 'Database connection failed'
            ];
        }
    }

    $username = $conn->real_escape_string($phoneNumber);

    $verifyPass = function($input, $stored) {
        if (!$stored) return false;
        if (strpos($stored, '$2y$') === 0 || strpos($stored, '$2a$') === 0 || strpos($stored, '$2b$') === 0) {
            return password_verify($input, $stored);
        }
        return $input === $stored;
    };

    // Try users table
    $sql = "SELECT * FROM users WHERE phone='$username' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if ($verifyPass($password, $row['password'])) {
            return [
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => $row['id'],
                        'phone' => $row['phone'],
                        'email' => $row['email'],
                        'username' => $row['username'],
                        'role' => $row['role']
                    ]
                ]
            ];
        }
    }

    // Try dealer table
    $sql = "SELECT * FROM dealer_data WHERE phone='$username' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if ($verifyPass($password, $row['password'])) {
            return [
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => $row['dealer_code'],
                        'phone' => $row['phone'],
                        'email' => $row['email'],
                        'name' => $row['name'],
                        'role' => 'dealer'
                    ]
                ]
            ];
        }
    }

    return [
        'success' => false,
        'message' => 'Invalid phone number or password'
    ];
}

/**
 * Smart login - tries unified endpoint first, falls back to local
 * 
 * @param string $phoneNumber User's phone number
 * @param string $password User's password
 * 
 * @return array Login result
 */
function smartLogin($phoneNumber, $password) {
    // Try unified endpoint first
    $unifiedResult = unifiedAppLogin($phoneNumber, $password);
    
    if ($unifiedResult['success']) {
        // Store token in session for future API calls
        $_SESSION['support_token'] = $unifiedResult['token'];
        $_SESSION['is_support_user'] = true;
        return $unifiedResult;
    }

    // Fallback to local Solar login if unified fails
    error_log("[Solar Auth] Unified login failed for $phoneNumber, falling back to local authentication");
    return localSolarLogin($phoneNumber, $password);
}

?>
