<?php
/**
 * Microcontroller Account Sync Endpoint
 * 
 * When the microcontroller sends inverter data, this script:
 * 1. Creates/updates account in Solar app (local MySQL)
 * 2. Syncs account to Support app backend (centralized)
 * 
 * This ensures users can log in with same credentials across both apps
 */

// Support App Configuration
if (!defined('SUPPORT_APP_API_URL')) {
    define('SUPPORT_APP_API_URL', getenv('SUPPORT_APP_API_URL') ?: 'http://localhost:5000/api');
}
if (!defined('SUPPORT_APP_TIMEOUT')) {
    define('SUPPORT_APP_TIMEOUT', 10);
}

require 'unified_auth.php';

/**
 * Register user in Support app backend
 * Called after account is created in Solar app
 * 
 * @param string $phoneNumber
 * @param string $password Plain text password (will be hashed on server)
 * @param string $name
 * @param string $email
 * @param string $role
 * 
 * @return bool Success status
 */
function syncAccountToSupport($phoneNumber, $password, $name = '', $email = '', $role = 'CUSTOMER') {
    try {
        $url = SUPPORT_APP_API_URL . '/auth/register';
        
        $payload = json_encode([
            'phoneNumber' => $phoneNumber,
            'password' => $password,
            'name' => $name ?: 'Solar User',
            'email' => $email,
            'role' => $role,
            'latitude' => 0,
            'longitude' => 0,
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
            error_log("[Microcontroller Sync] Curl error: $error");
            return false;
        }

        if ($httpCode !== 201) {
            error_log("[Microcontroller Sync] HTTP $httpCode: $response");
            return false;
        }

        error_log("[Microcontroller Sync] Account $phoneNumber registered in Support app");
        return true;

    } catch (Exception $e) {
        error_log("[Microcontroller Sync] Exception: " . $e->getMessage());
        return false;
    }
}

/**
 * Verify OTP in Support app
 * Called after user receives OTP
 * 
 * @param string $userId User ID from Support app
 * @param string $otp OTP code entered by user
 * 
 * @return array Result with token
 */
function verifyOtpSupport($userId, $otp) {
    try {
        $url = SUPPORT_APP_API_URL . '/auth/verify-otp';
        
        $payload = json_encode([
            'userId' => $userId,
            'otp' => $otp,
            'type' => 'REGISTRATION'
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
        curl_close($ch);

        if ($httpCode !== 200) {
            error_log("[Microcontroller Sync] OTP verification failed: $response");
            return false;
        }

        $decoded = json_decode($response, true);
        return $decoded['data'] ?? false;

    } catch (Exception $e) {
        error_log("[Microcontroller Sync] OTP Exception: " . $e->getMessage());
        return false;
    }
}

/**
 * Called from upload_inverter_data.php after creating local account
 * Syncs the newly created user to Support app backend
 */
function processAccountSyncOnDataUpload($phoneNumber, $password, $customerName, $email, $serialNumber) {
    // Log the sync attempt
    error_log("[Microcontroller Data Upload] Processing account sync for: $phoneNumber");

    // Try to sync to Support app
    $syncResult = syncAccountToSupport(
        $phoneNumber,
        $password,
        $customerName,
        $email,
        'CUSTOMER'
    );

    if ($syncResult) {
        error_log("[Microcontroller Data Upload] Successfully synced $phoneNumber to Support app");
    } else {
        error_log("[Microcontroller Data Upload] Failed to sync $phoneNumber to Support app (will retry on next upload)");
    }

    return $syncResult;
}

?>
