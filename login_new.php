<?php
session_start();
require_once __DIR__ . '/db_config.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Rate limiting: Max 5 failed attempts per 15 minutes
    if (!checkRateLimit('web_login_' . $phone, 5, 900)) {
        $error = "Too many failed login attempts. Please wait 15 minutes before trying again.";
    } else {
        // Manufacturer login (secure bcrypt verify)
        if ($phone === "9349299199" && password_verify($password, '$2a$10$YKRWl2yquytrRCS1Nm83V.1xEExKAmnWwVxPcoirMTopXr169rUoe')) {
            clearRateLimit('web_login_' . $phone);
            $_SESSION['username'] = $phone;
            $_SESSION['role'] = "manufacturer";
            header("Location: manufacturer.php");
            exit();
        }

        // Connect to DB securely
        $conn = getDbConnection();

        $cleanPhone = preg_replace('/\D/', '', (string)$phone);
        $raw10 = (strlen($cleanPhone) >= 10) ? substr($cleanPhone, -10) : $cleanPhone;
        $vEscaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, array_unique([
            (string)$phone,
            $raw10,
            '+91' . $raw10,
            '91' . $raw10,
            '0' . $raw10,
        ]));
        $inSql = implode(',', $vEscaped);

        // 1. App user login from users table (primary source of truth for all registered accounts)
        $sql = "SELECT * FROM users WHERE phone IN ($inSql) LIMIT 1";
        $result = $conn->query($sql);
        if (!$result || $result->num_rows === 0) {
            $sql = "SELECT * FROM users WHERE username IN ($inSql) LIMIT 1";
            $result = $conn->query($sql);
        }
        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $storedPassword = $row['password'];
            $isPasswordCorrect = false;

            if (strpos($storedPassword, '$2y$') === 0 || strpos($storedPassword, '$2a$') === 0 || strpos($storedPassword, '$2b$') === 0) {
                $isPasswordCorrect = password_verify($password, $storedPassword);
            } else {
                $isPasswordCorrect = ($password === $storedPassword);
            }

            if ($isPasswordCorrect) {
                clearRateLimit('web_login_' . $phone);
                // Automatic Password Re-hash Upgrade for legacy accounts
                if (password_needs_rehash($storedPassword, PASSWORD_BCRYPT)) {
                    $newHash = password_hash($password, PASSWORD_BCRYPT);
                    $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    if ($upd) {
                        $upd->bind_param("si", $newHash, $row['id']);
                        $upd->execute();
                        $upd->close();
                    }
                }

                $_SESSION['username'] = $row['username'];
                $userRole = strtolower((string)($row['role'] ?? ''));
                if (($userRole === 'installer' || $userRole === 'dealer') && !empty($row['dealer_id'])) {
                    $_SESSION['role'] = 'dealer';
                    header("Location: dealer.php?appuser=" . urlencode($row['dealer_id']));
                } else {
                    $_SESSION['role'] = 'customer';
                    header("Location: phone.php?phone=" . urlencode($row['phone']));
                }
                exit();
            }
        }

        // 2. Legacy Dealer login (dealer_data table) — only if not found in users table
        $sql = "SELECT * FROM dealer_data WHERE phone IN ($inSql) LIMIT 1";
        $result = $conn->query($sql);
        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $storedPass = $row['password'];
            $passOk = false;
            if (strpos($storedPass, '$2y$') === 0 || strpos($storedPass, '$2a$') === 0 || strpos($storedPass, '$2b$') === 0) {
                $passOk = password_verify($password, $storedPass);
            } else {
                $passOk = ($storedPass === $password);
            }
            if ($passOk) {
                clearRateLimit('web_login_' . $phone);
                // Re-hash legacy dealer password
                if (password_needs_rehash($storedPass, PASSWORD_BCRYPT)) {
                    $newDHash = password_hash($password, PASSWORD_BCRYPT);
                    $dUpd = $conn->prepare("UPDATE dealer_data SET password = ? WHERE dealer_code = ?");
                    if ($dUpd) {
                        $dUpd->bind_param("ss", $newDHash, $row['dealer_code']);
                        $dUpd->execute();
                        $dUpd->close();
                    }
                }

                $_SESSION['username'] = $row['phone'];
                $_SESSION['role'] = 'dealer';
                header("Location: dealer.php?appuser=" . urlencode($row['dealer_code']));
                exit();
            }
        }

        // 3. Customer login from external JSON API
        $url = "https://indexinformatics.in/get_customer_data.php?phone=" . urlencode($phone);
        $json = @file_get_contents($url);
        if ($json !== false) {
            $data = json_decode($json, true);
            if ($data['status'] === 'success' && isset($data['data']) && count($data['data']) > 0) {
                $firstEntry = $data['data'][0];
                if ($firstEntry['Phone'] === $phone && $firstEntry['Apppass'] === $password) {
                    clearRateLimit('web_login_' . $phone);
                    $_SESSION['username'] = $firstEntry['Customer'];
                    $_SESSION['role'] = "customer";
                    header("Location: phone.php?phone=" . urlencode($phone));
                    exit();
                }
            }
        }

        $error = "Invalid login credentials. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Index Informatics - Login</title>
    <style>
        :root {
            --primary-color: #6C63FF;
            --text-color: #2D3748;
            --light-gray: #F7FAFC;
            --gray: #E2E8F0;
            --dark-gray: #718096;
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
            display: flex;
            min-height: 100vh;
            animation: fadeIn 0.6s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        body.fade-out {
            animation: fadeOut 0.4s ease-out forwards;
        }

        .image-section {
            flex: 1;
            background-image: url('solar.gif');
            background-size: cover;
            background-position: center;
            display: none;
        }

        .login-section {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.15);
            width: 100%;
            max-width: 420px;
            text-align: center;
        }

        .login-header {
            margin-bottom: 32px;
        }

        .login-header h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 8px;
        }

        .login-header p {
            color: var(--dark-gray);
            font-size: 16px;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-group {
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-color);
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 10px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            background: rgba(255, 255, 255, 0.5);
            box-shadow: 0 4px 12px rgba(108, 99, 255, 0.15);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: -10px;
        }

        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 20px 0;
            color: var(--dark-gray);
            font-size: 14px;
        }

        .divider::before, .divider::after {
            content: "";
            flex: 1;
            border-bottom: 1px solid var(--gray);
        }

        .divider::before {
            margin-right: 16px;
        }

        .divider::after {
            margin-left: 16px;
        }

        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #5a52e0;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 99, 255, 0.3);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.3);
            color: var(--primary-color);
            border: 1px solid rgba(108, 99, 255, 0.3);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108, 99, 255, 0.15);
        }

        .signup-link {
            margin-top: 20px;
            font-size: 14px;
            color: var(--dark-gray);
        }

        .signup-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .error {
            color: #E53E3E;
            font-size: 14px;
            margin-top: -10px;
            text-align: left;
        }

        .footer {
            margin-top: 40px;
            font-size: 12px;
            color: var(--dark-gray);
        }

        .delete-account-link {
            color: #E53E3E;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            display: inline-block;
            margin-bottom: 8px;
        }

        .delete-account-link:hover {
            text-decoration: underline;
        }

        @media (min-width: 768px) {
            .image-section {
                display: block;
            }
        }
        @media (max-width: 480px) {
            .login-section {
                padding: 20px;
            }
            .login-container {
                padding: 24px;
            }
            .login-header h1 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="image-section"></div>
    <div class="login-section">
        <div class="login-container">
            <div class="login-header">
                <h1>INDEX INFORMATICS SOLAR CONTROL PANEL</h1>
                <p>Please login to continue</p>
            </div>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">Email or phone number</label>
                    <input type="text" id="username" name="username" placeholder="Enter your email or phone number" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter password" required>

                
                </div>

                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
<div class="form-group checkbox-container">
  <label class="agree-label">
    <div class="checkbox-wrapper">
      <input type="checkbox" name="agree_privacy" required>
      <span class="checkbox-custom"></span>
    </div>
    I agree to the <a href="privacy_policy.php" target="_blank">Privacy Policy</a>
  </label>
  
  <label class="agree-label">
    <div class="checkbox-wrapper">
      <input type="checkbox" name="agree_terms" required>
      <span class="checkbox-custom"></span>
    </div>
    I agree to the <a href="terms_and_conditions.php" target="_blank">Terms and Conditions</a>
  </label>
</div>

<style>
.checkbox-container {
  display: flex;
  flex-direction: column;
  gap: 12px;
  background: #E8F0FE;
  padding: 16px;
  border-radius: 8px;
  margin: 16px 0;
}

.agree-label {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 14px;
  color: #2C5282;
  margin: 0;
  line-height: 1.5;
  cursor: pointer;
}

.checkbox-wrapper {
  position: relative;
  width: 20px;
  height: 20px;
  flex-shrink: 0;
}

.agree-label input[type="checkbox"] {
  position: absolute;
  opacity: 0;
  cursor: pointer;
  height: 0;
  width: 0;
}

.checkbox-custom {
  position: absolute;
  top: 0;
  left: 0;
  height: 20px;
  width: 20px;
  background-color: white;
  border: 2px solid #4299E1;
  border-radius: 4px;
  transition: all 0.2s;
}

.agree-label:hover input ~ .checkbox-custom {
  background-color: #EBF8FF;
}

.agree-label input:checked ~ .checkbox-custom {
  background-color: #4299E1;
  border-color: #4299E1;
}

.checkbox-custom:after {
  content: "";
  position: absolute;
  display: none;
  left: 6px;
  top: 2px;
  width: 4px;
  height: 10px;
  border: solid white;
  border-width: 0 2px 2px 0;
  transform: rotate(45deg);
}

.agree-label input:checked ~ .checkbox-custom:after {
  display: block;
}

.agree-label a {
  color: #4299E1;
  text-decoration: none;
  font-weight: 500;
}

.agree-label a:hover {
  text-decoration: underline;
}

.agree-label a {
  color: var(--primary-color);
  text-decoration: none;
  white-space: nowrap;
}

.agree-label a:hover {
  text-decoration: underline;
}

.delete-account-link, .privacy-link {
  color: var(--dark-gray);
  text-decoration: none;
  font-size: 14px;
  margin: 4px 0;
  transition: color 0.2s;
}

.delete-account-link:hover, .privacy-link:hover {
  color: var(--primary-color);
  text-decoration: underline;
}
</style>


                <button type="submit" class="btn btn-primary">Sign in</button>

                <div class="divider">Or</div>

                <a href="register.php" class="btn btn-secondary">Create account</a>
            </form>

            <div class="footer">
                <a href="account_deletion.php" class="delete-account-link">Delete Account</a>
                <br>
                <a href="privacy_policy_unified.php" class="privacy-link">Privacy Policy & Terms</a>
                <br>
                &copy; 2023 Index Informatics. All rights reserved.
            </div>
        </div>
    </div>
    <script>
        // Smooth page transition on form submit
        const form = document.querySelector('.login-form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
                // Don't prevent default - let form submit naturally after animation
                document.body.classList.add('fade-out');
            });
        }

        // Smooth transition for register link
        const registerLink = document.querySelector('a[href="register.php"]');
        if (registerLink) {
            registerLink.addEventListener('click', function(e) {
                e.preventDefault();
                const href = this.href;
                document.body.classList.add('fade-out');
                setTimeout(() => {
                    window.location.href = href;
                }, 400);
            });
        }
    </script>
</body>
</html>