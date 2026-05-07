<?php
session_start();
$success = '';
$error = '';

// ── JSON API mode ────────────────────────────────────────────────
$isJson = false;
$inputData = [];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $isJson = true;
        $raw = file_get_contents('php://input');
        $inputData = json_decode($raw, true) ?? [];
    }
}

// Merge JSON input into POST so the same logic works for both
if ($isJson && !empty($inputData)) {
    $_POST = array_merge($_POST, $inputData);
}

// Pre-fill from GET parameters when coming from an app WebView
$prefillEmail = isset($_GET['email']) ? trim($_GET['email']) : '';
$prefillPhone = isset($_GET['phone']) ? trim($_GET['phone']) : '';
$prefillDealerCode = isset($_GET['dealer_code']) ? trim($_GET['dealer_code']) : '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    $confirm = isset($_POST['confirm_delete']);
    $dealerCode = trim($_POST['dealer_code'] ?? '');

    if (empty($email) && empty($phone) && empty($dealerCode)) {
        $error = "Please provide your registered email, phone number, or dealer code.";
    } elseif (!$confirm && !$isJson) {
        $error = "You must confirm that you understand the deletion is permanent.";
    } else {
        $conn = new mysqli(
            "192.168.1.10",
            "admin",
            "zeroday3259",
            "dbsolar"
        );

        if ($conn->connect_error) {
            $error = "Service temporarily unavailable. Please try again later or email info.indexinformatics@gmail.com.";
        } else {
            $found = false;
            $resolvedEmail = '';
            $resolvedPhone = '';

            // Check users table by email
            if (!empty($email)) {
                $stmt = $conn->prepare("SELECT id, username, email FROM users WHERE email = ? LIMIT 1");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $found = true;
                    $row = $result->fetch_assoc();
                    $resolvedEmail = $row['email'] ?? $email;
                }
                $stmt->close();
            }

            // Check users table by phone
            if (!$found && !empty($phone)) {
                $stmt = $conn->prepare("SELECT id, username, phone FROM users WHERE phone = ? OR username = ? LIMIT 1");
                $stmt->bind_param("ss", $phone, $phone);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $found = true;
                    $row = $result->fetch_assoc();
                    $resolvedPhone = $row['phone'] ?? $phone;
                }
                $stmt->close();
            }

            // Check dealer_data by dealer_code first (for installer/manufacturer lookups)
            if (!$found && !empty($dealerCode)) {
                $stmt = $conn->prepare("SELECT dealer_code, email, phone FROM dealer_data WHERE dealer_code = ? LIMIT 1");
                $stmt->bind_param("s", $dealerCode);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $found = true;
                    $row = $result->fetch_assoc();
                    $resolvedEmail = $row['email'] ?? '';
                    $resolvedPhone = $row['phone'] ?? '';
                }
                $stmt->close();
            }

            // Check dealer_data by email
            if (!$found && !empty($email)) {
                $stmt = $conn->prepare("SELECT dealer_code, email, phone FROM dealer_data WHERE email = ? LIMIT 1");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $found = true;
                    $row = $result->fetch_assoc();
                    $resolvedEmail = $row['email'] ?? $email;
                    $resolvedPhone = $row['phone'] ?? '';
                }
                $stmt->close();
            }

            // Check dealer_data by phone
            if (!$found && !empty($phone)) {
                $stmt = $conn->prepare("SELECT dealer_code, email, phone FROM dealer_data WHERE phone = ? LIMIT 1");
                $stmt->bind_param("s", $phone);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $found = true;
                    $row = $result->fetch_assoc();
                    $resolvedEmail = $row['email'] ?? '';
                    $resolvedPhone = $row['phone'] ?? $phone;
                }
                $stmt->close();
            }

            if ($found) {
                // Log the deletion request
                $conn->query("CREATE TABLE IF NOT EXISTS `deletion_requests` (
                    `id` int NOT NULL AUTO_INCREMENT,
                    `email` varchar(100) DEFAULT NULL,
                    `phone` varchar(20) DEFAULT NULL,
                    `dealer_code` varchar(50) DEFAULT NULL,
                    `reason` text DEFAULT NULL,
                    `status` varchar(20) NOT NULL DEFAULT 'pending',
                    `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                $logEmail = $resolvedEmail ?: $email;
                $logPhone = $resolvedPhone ?: $phone;
                $stmt = $conn->prepare("INSERT INTO deletion_requests (email, phone, dealer_code, reason) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $logEmail, $logPhone, $dealerCode, $reason);
                $stmt->execute();
                $stmt->close();

                // Delete from users table
                if (!empty($email)) {
                    $stmt = $conn->prepare("DELETE FROM users WHERE email = ?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $stmt->close();
                }
                if (!empty($phone)) {
                    $stmt = $conn->prepare("DELETE FROM users WHERE phone = ? OR username = ?");
                    $stmt->bind_param("ss", $phone, $phone);
                    $stmt->execute();
                    $stmt->close();
                }

                // Delete from dealer_data table
                if (!empty($dealerCode)) {
                    $stmt = $conn->prepare("DELETE FROM dealer_data WHERE dealer_code = ?");
                    $stmt->bind_param("s", $dealerCode);
                    $stmt->execute();
                    $stmt->close();
                }
                if (!empty($resolvedEmail)) {
                    $stmt = $conn->prepare("DELETE FROM dealer_data WHERE email = ?");
                    $stmt->bind_param("s", $resolvedEmail);
                    $stmt->execute();
                    $stmt->close();
                }
                if (!empty($resolvedPhone)) {
                    $stmt = $conn->prepare("DELETE FROM dealer_data WHERE phone = ?");
                    $stmt->bind_param("s", $resolvedPhone);
                    $stmt->execute();
                    $stmt->close();
                }

                $success = "Your account deletion request has been processed. Your account and associated data have been deleted. This may take up to 30 days to fully propagate across all systems.";
            } else {
                $error = "No account found with the provided email, phone number, or dealer code. If you believe this is an error, please contact info.indexinformatics@gmail.com.";
            }

            $conn->close();
        }
    }
}

// ── JSON response for API calls ──────────────────────────────────
if ($isJson) {
    header('Content-Type: application/json');
    if (!empty($success)) {
        echo json_encode(['success' => true, 'message' => $success]);
    } else {
        echo json_encode(['success' => false, 'error' => $error]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Deletion</title>
    <style>
        :root {
            --primary-color: #6C63FF;
            --text-color: #2D3748;
            --light-gray: #F7FAFC;
            --gray: #E2E8F0;
            --dark-gray: #718096;
            --error-color: #E53E3E;
            --success-color: #38A169;
            --warning-color: #DD6B20;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            animation: fadeIn 0.6s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .container {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.15);
            width: 100%;
            max-width: 540px;
        }

        .header {
            text-align: center;
            margin-bottom: 32px;
        }

        .header h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 8px;
        }

        .header p {
            color: var(--dark-gray);
            font-size: 15px;
            line-height: 1.5;
        }

        .warning-box {
            background: #FFF5F5;
            border: 1px solid #FED7D7;
            border-left: 4px solid var(--error-color);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
        }

        .warning-box h3 {
            color: var(--error-color);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .warning-box ul {
            margin: 0;
            padding-left: 20px;
            font-size: 13px;
            color: #742A2A;
            line-height: 1.8;
        }

        .info-box {
            background: #EBF8FF;
            border: 1px solid #BEE3F8;
            border-left: 4px solid #3182CE;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            font-size: 13px;
            color: #2A4365;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--gray);
            border-radius: 10px;
            font-size: 15px;
            background: rgba(255, 255, 255, 0.6);
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group .hint {
            font-size: 12px;
            color: var(--dark-gray);
            margin-top: 4px;
        }

        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 24px;
            padding: 14px;
            background: #FFFAF0;
            border: 1px solid #FEEBC8;
            border-radius: 8px;
        }

        .checkbox-group input[type="checkbox"] {
            margin-top: 3px;
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            accent-color: var(--error-color);
        }

        .checkbox-group label {
            font-size: 13px;
            color: #744210;
            line-height: 1.5;
            cursor: pointer;
        }

        .btn-delete {
            width: 100%;
            padding: 14px;
            background-color: var(--error-color);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-delete:hover {
            background-color: #C53030;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(229, 62, 62, 0.3);
        }

        .btn-delete:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .success-message {
            background: #F0FFF4;
            border: 1px solid #C6F6D5;
            border-left: 4px solid var(--success-color);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }

        .success-message h3 {
            color: var(--success-color);
            margin-bottom: 8px;
        }

        .success-message p {
            font-size: 14px;
            color: #276749;
            line-height: 1.6;
        }

        .error-message {
            background: #FFF5F5;
            border: 1px solid #FED7D7;
            border-left: 4px solid var(--error-color);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #742A2A;
        }

        .footer {
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
            color: var(--dark-gray);
            line-height: 1.6;
        }

        .footer a {
            color: var(--primary-color);
            text-decoration: none;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        .back-link {
            display: inline-block;
            margin-top: 16px;
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .company-info {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--gray);
            font-size: 12px;
            color: var(--dark-gray);
            line-height: 1.8;
        }

        @media (max-width: 480px) {
            .container {
                padding: 24px;
            }
            .header h1 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Account Deletion</h1>
            <p>Request deletion of your account and associated data</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="success-message">
                <h3>Account Deleted Successfully</h3>
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
            <div class="footer">
                <p>If you have any further questions, contact us at<br>
                <a href="mailto:info.indexinformatics@gmail.com">info.indexinformatics@gmail.com</a></p>
                <a href="login_new.php" class="back-link">Back to Login</a>
                <br>
                <a href="privacy_policy_unified.php" class="privacy-link">Privacy Policy & Terms</a>
            </div>
        <?php else: ?>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="warning-box">
                <h3>Before you proceed, please note:</h3>
                <ul>
                    <li>Your account will be permanently deleted</li>
                    <li>All your plant data, monitoring history, and settings will be removed</li>
                    <li>This action cannot be undone</li>
                    <li>Deletion will be completed within 30 days</li>
                </ul>
            </div>

            <div class="info-box">
                <strong>What data will be deleted:</strong><br>
                Account information (email, phone, password), plant configurations, 
                energy monitoring data, inverter settings, and any associated dealer/customer records.
            </div>

            <form method="POST" id="deletionForm" action="">
                <div class="form-group">
                    <label for="email">Registered Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your registered email"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? $prefillEmail); ?>">
                    <p class="hint">The email address you used to create your account</p>
                </div>

                <div class="form-group">
                    <label for="phone">Or Registered Phone Number</label>
                    <input type="text" id="phone" name="phone" placeholder="Enter your registered phone number"
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? $prefillPhone); ?>">
                    <p class="hint">The phone number associated with your account</p>
                </div>

                <?php if (!empty($prefillDealerCode)): ?>
                <input type="hidden" name="dealer_code" value="<?php echo htmlspecialchars($prefillDealerCode); ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="reason">Reason for deletion (optional)</label>
                    <textarea id="reason" name="reason" placeholder="Help us improve by sharing why you're leaving"><?php echo htmlspecialchars($_POST['reason'] ?? ''); ?></textarea>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="confirm_delete" name="confirm_delete" required>
                    <label for="confirm_delete">
                        I understand that deleting my account is <strong>permanent and irreversible</strong>. 
                        All my data including plant monitoring history, settings, and personal information will be removed.
                    </label>
                </div>

                <button type="submit" class="btn-delete" id="deleteBtn" disabled>Delete My Account</button>
            </form>

            <div class="footer">
                <p>Need help? Contact us at 
                <a href="mailto:info.indexinformatics@gmail.com">info.indexinformatics@gmail.com</a>
                or call <a href="tel:+918714137672">+91-87141-37672</a></p>
                <a href="login_new.php" class="back-link">Back to Login</a>
            </div>

        <?php endif; ?>

        <div class="company-info">
            Index Informatics Systems Pvt. Ltd.<br>
            HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036
        </div>
    </div>

    <script>
        const checkbox = document.getElementById('confirm_delete');
        const deleteBtn = document.getElementById('deleteBtn');

        if (checkbox && deleteBtn) {
            checkbox.addEventListener('change', function() {
                deleteBtn.disabled = !this.checked;
            });
        }

        const form = document.getElementById('deletionForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const email = document.getElementById('email').value.trim();
                const phone = document.getElementById('phone').value.trim();

                if (!email && !phone) {
                    e.preventDefault();
                    alert('Please provide either your registered email or phone number.');
                    return;
                }

                if (!confirm('Are you sure you want to permanently delete your account? This action cannot be undone.')) {
                    e.preventDefault();
                }
            });
        }
    </script>
</body>
</html>
