<?php
session_start();
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone = $_POST['username'];
    $password = $_POST['password'];

    // Manufacturer login (hardcoded)
    if ($phone === "9349299199" && $password === "!stm_solar_production!") {
        $_SESSION['username'] = $phone;
        $_SESSION['role'] = "manufacturer";
        header("Location: manufacturer.php");
        exit();
    }

    // Connect to DB
    $conn = new mysqli(
        "index-db.cr8ms204oxq1.ap-south-1.rds.amazonaws.com",
        "admin",
        "zeroday3259",
        "dbsolar"
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $username = $conn->real_escape_string($phone);
    $passwordInput = $conn->real_escape_string($password);

    // 1. Dealer login (dealer_data table)
    $sql = "SELECT * FROM dealer_data WHERE phone='$username' AND password='$passwordInput'";
    $result = $conn->query($sql);
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'dealer';
        header("Location: dealer.php?appuser=" . urlencode($row['dealer_code']));
        exit();
    }

  // 2. App user login from users table - UPDATED
$escaped_username = $conn->real_escape_string($username);
$sql = "SELECT * FROM users WHERE username='$escaped_username' OR phone='$escaped_username' LIMIT 1";
$result = $conn->query($sql);
if ($result && $result->num_rows === 1) {
    $row = $result->fetch_assoc();

    $storedPassword = $row['password'];
    $isPasswordCorrect = false;

    // Check if password is hashed
    if (strpos($storedPassword, '$2y$') === 0) {
        $isPasswordCorrect = password_verify($passwordInput, $storedPassword);
    } else {
        $isPasswordCorrect = ($passwordInput === $storedPassword);
    }

    if ($isPasswordCorrect) {
    $_SESSION['username'] = $row['username'];
    $_SESSION['role'] = $row['role'] ?? 'user';
    // Use the actual login credential for the redirect, not the username from database
    header("Location: phone.php?phone=" . urlencode($username));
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
                $_SESSION['username'] = $firstEntry['Customer'];
                $_SESSION['role'] = "customer";
                header("Location: phone.php?phone=" . urlencode($phone));
                exit();
            }
        }
    }

    $error = "Invalid login. Please try again.";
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
            background: #0a0e1a;
            color: #FFFFFF;
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }
        /* Video Background */
        .video-bg{
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }
        .video-bg video{
            position: absolute;
            top: 50%;
            left: 50%;
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            transform: translate(-50%, -50%);
            object-fit: cover;
            opacity: 0.3;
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
            position: relative;
            z-index: 10;
        }

        .login-container {
            background: rgba(26,45,77,0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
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
            color: #00C2FF;
            margin-bottom: 8px;
        }

        .login-header p {
            color: rgba(255,255,255,0.8);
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
            color: #FFFFFF;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            font-size: 16px;
            background: rgba(10,35,61,0.6);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: #FFFFFF;
            transition: all 0.3s ease;
        }
        .form-group input::placeholder {
            color: rgba(255,255,255,0.5);
        }

        .form-group input:focus {
            outline: none;
            border-color: rgba(0,194,255,0.6);
            box-shadow: 0 0 0 2px rgba(0,194,255,0.2);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: -10px;
        }

        .forgot-password {
            color: #00C2FF;
            text-decoration: none;
            font-size: 14px;
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 20px 0;
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }

        .divider::before, .divider::after {
            content: "";
            flex: 1;
            border-bottom: 1px solid rgba(255,255,255,0.2);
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
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: rgba(0,194,255,0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(0,194,255,0.4);
            color: #FFFFFF;
        }

        .btn-primary:hover {
            background: rgba(0,194,255,0.3);
            border-color: rgba(0,194,255,0.6);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: rgba(44,63,99,0.4);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: #FFFFFF;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .btn-secondary:hover {
            background: rgba(44,63,99,0.6);
            border-color: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        .signup-link {
            margin-top: 20px;
            font-size: 14px;
            color: rgba(255,255,255,0.6);
        }

        .signup-link a {
            color: #00C2FF;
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
            color: rgba(255,255,255,0.6);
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
    <!-- Video Background -->
    <div class="video-bg">
        <video autoplay muted loop playsinline preload="auto" onloadeddata="this.play()" onended="this.play()">
            <source src="1851190-uhd_3840_2160_25fps.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
    </div>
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
    I agree to the <a href="privacy.html" target="_blank">Privacy Policy</a>
  </label>
  
  <label class="agree-label">
    <div class="checkbox-wrapper">
      <input type="checkbox" name="agree_terms" required>
      <span class="checkbox-custom"></span>
    </div>
    I agree to the <a href="terms.html" target="_blank">Terms and Conditions</a>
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
</style>


                <button type="submit" class="btn btn-primary">Sign in</button>

                <div class="divider">Or</div>

                <a href="register.php" class="btn btn-secondary">Create account</a>
            </form>

            <div class="footer">
                © 2023 Index Informatics. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>
