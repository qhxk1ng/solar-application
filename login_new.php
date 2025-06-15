<?php
// Enable full error reporting and logging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set up error logging
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

session_start();
$error = '';

// Function to log errors with timestamp
function logError($message) {
    $timestamp = date('Y-m-d H:i:s');
    error_log("[$timestamp] ERROR: $message\n", 3, 'php_errors.log');
}

// Check if request is from Flutter app
$isFlutter = isset($_SERVER['HTTP_USER_AGENT']) && 
            (strpos($_SERVER['HTTP_USER_AGENT'], 'Dart') !== false || 
             strpos($_SERVER['HTTP_USER_AGENT'], 'Flutter') !== false);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $phone = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        // Manufacturer login (hardcoded)
        if ($phone === "9349299199" && $password === "!stm_solar_production!") {
            if ($isFlutter) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success',
                    'user_type' => 'manufacturer',
                    'phone' => $phone
                ]);
            } else {
                $_SESSION['username'] = $phone;
                $_SESSION['role'] = "manufacturer";
                header("Location: manufacturer.php");
            }
            exit();
        }

        // Connect to DB
        $conn = new mysqli(
            "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com",
            "admin",
            "zeroday3259",
            "dbsolar"
        );

        if ($conn->connect_error) {
            throw new Exception("Database connection failed: " . $conn->connect_error);
        }

        $username = $conn->real_escape_string($phone);
        $passwordInput = $conn->real_escape_string($password);

        // 1. Dealer login (dealer_data table)
        $sql = "SELECT * FROM dealer_data WHERE phone='$username' AND password='$passwordInput'";
        $result = $conn->query($sql);
        
        if ($result === false) {
            throw new Exception("Query failed: " . $conn->error);
        }

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            
            if ($isFlutter) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success',
                    'user_type' => 'dealer',
                    'dealer_code' => $row['dealer_code'],
                    'name' => $row['name'] ?? '',
                    'phone' => $username
                ]);
            } else {
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'dealer';
                header("Location: dealer.php?appuser=" . urlencode($row['dealer_code']));
            }
            exit();
        }

        // 2. App user login from users table
        $sql = "SELECT * FROM users WHERE username='$username'";
        $result = $conn->query($sql);
        
        if ($result === false) {
            throw new Exception("Query failed: " . $conn->error);
        }

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            $storedPassword = $row['password'];
            $isPasswordCorrect = false;

            if (strpos($storedPassword, '$2y$') === 0) {
                $isPasswordCorrect = password_verify($passwordInput, $storedPassword);
            } else {
                $isPasswordCorrect = ($passwordInput === $storedPassword);
            }

            if ($isPasswordCorrect) {
                if ($isFlutter) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'status' => 'success',
                        'user_type' => $row['role'] ?? 'user',
                        'phone' => $row['username']
                    ]);
                } else {
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'] ?? 'user';
                    header("Location: phone.php?phone=" . urlencode($row['username']));
                }
                exit();
            }
        }

        // 3. Customer login from external JSON API
        $url = "http://indexinformatics.in/get_customer_data.php?phone=" . urlencode($phone);
        $json = @file_get_contents($url);
        
        if ($json !== false) {
            $data = json_decode($json, true);
            if ($data['status'] === 'success' && isset($data['data']) && count($data['data']) > 0) {
                $firstEntry = $data['data'][0];
                if ($firstEntry['Phone'] === $phone && $firstEntry['Apppass'] === $password) {
                    if ($isFlutter) {
                        header('Content-Type: application/json');
                        echo json_encode([
                            'status' => 'success',
                            'user_type' => 'customer',
                            'name' => $firstEntry['Customer'],
                            'phone' => $phone
                        ]);
                    } else {
                        $_SESSION['username'] = $firstEntry['Customer'];
                        $_SESSION['role'] = "customer";
                        header("Location: phone.php?phone=" . urlencode($phone));
                    }
                    exit();
                }
            }
        }

        throw new Exception("Invalid login credentials");

    } catch (Exception $e) {
        logError($e->getMessage());
        
        if ($isFlutter) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        } else {
            $error = "Invalid login. Please try again.";
            // Continue to show HTML form below
        }
    }
}

// Show HTML form for web browsers
if (!$isFlutter) {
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
            background-color: white;
            color: var(--text-color);
            display: flex;
            min-height: 100vh;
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
            background: white;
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
            border: 1px solid var(--gray);
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.2s;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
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
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #5a52e0;
        }

        .btn-secondary {
            background-color: white;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }

        .btn-secondary:hover {
            background-color: var(--light-gray);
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

        @media (min-width: 768px) {
            .image-section {
                display: block;
            }
        }
    </style>
</head>
<body>
    <div class="image-section"></div>
    <div class="login-section">
        <div class="login-container">
            <div class="login-header">
                <h1>SOLAR CONTROL PANEL</h1>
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

                    <div class="form-options">
                        <a href="#" class="forgot-password">Forgot password?</a>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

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
