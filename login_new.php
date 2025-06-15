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
        "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com",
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
        $_SESSION['role'] = 'dealer';<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Accept");

// Determine if request is from Flutter app
$isFlutterRequest = isset($_SERVER['HTTP_USER_AGENT']) && 
                   strpos($_SERVER['HTTP_USER_AGENT'], 'Dart') !== false;
$acceptsJson = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get input data
    $phone = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Manufacturer login (hardcoded)
    if ($phone === "9349299199" && $password === "!stm_solar_production!") {
        if ($isFlutterRequest || $acceptsJson) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'user_type' => 'manufacturer',
                'phone' => $phone,
                'name' => 'Manufacturer Admin'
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
        if ($isFlutterRequest || $acceptsJson) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'error',
                'message' => 'Database connection failed'
            ]);
        } else {
            die("Connection failed: " . $conn->connect_error);
        }
        exit();
    }

    $username = $conn->real_escape_string($phone);
    $passwordInput = $conn->real_escape_string($password);

    // 1. Dealer login (dealer_data table)
    $sql = "SELECT * FROM dealer_data WHERE phone='$username' AND password='$passwordInput'";
    $result = $conn->query($sql);
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        
        if ($isFlutterRequest || $acceptsJson) {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'user_type' => 'dealer',
                'dealer_code' => $row['dealer_code'],
                'phone' => $username,
                'name' => $row['name']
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
            if ($isFlutterRequest || $acceptsJson) {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success',
                    'user_type' => $row['role'] ?? 'user',
                    'phone' => $row['username'],
                    'name' => $row['username'] // Can be updated if you have name field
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
                if ($isFlutterRequest || $acceptsJson) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'status' => 'success',
                        'user_type' => 'customer',
                        'phone' => $phone,
                        'name' => $firstEntry['Customer']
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

    // If login failed
    if ($isFlutterRequest || $acceptsJson) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid login credentials'
        ]);
    } else {
        $error = "Invalid login. Please try again.";
        include 'login_html.php';
    }
    exit();
}

// For GET requests or direct access - show HTML form
include 'login_html.php';

// HTML Form with CSS (login_html.php content)
function renderLoginForm($error = '') {
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solar Control Panel - Login</title>
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --error-color: #e74c3c;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--light-color);
            color: var(--dark-color);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-image: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }
        
        .login-container {
            background: white;
            width: 100%;
            max-width: 420px;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .logo {
            width: 80px;
            margin-bottom: 1.5rem;
        }
        
        h1 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-size: 1.8rem;
        }
        
        .subtitle {
            color: #7f8c8d;
            margin-bottom: 2rem;
            font-size: 0.9rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
            font-weight: 500;
        }
        
        input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .error-message {
            color: var(--error-color);
            margin: -1rem 0 1rem;
            font-size: 0.9rem;
            text-align: center;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .options {
            display: flex;
            justify-content: space-between;
            margin: 1rem 0;
            font-size: 0.9rem;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
        }
        
        .remember-me input {
            width: auto;
            margin-right: 0.5rem;
        }
        
        .forgot-password {
            color: var(--secondary-color);
            text-decoration: none;
        }
        
        .divider {
            display: flex;
            align-items: center;
            margin: 1.5rem 0;
            color: #95a5a6;
        }
        
        .divider::before, .divider::after {
            content: "";
            flex: 1;
            border-bottom: 1px solid #ddd;
        }
        
        .divider::before {
            margin-right: 1rem;
        }
        
        .divider::after {
            margin-left: 1rem;
        }
        
        .footer {
            margin-top: 2rem;
            font-size: 0.8rem;
            color: #95a5a6;
        }
        
        @media (max-width: 480px) {
            .login-container {
                padding: 1.5rem;
                margin: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <img src="logo.png" alt="Company Logo" class="logo">
        <h1>SOLAR CONTROL PANEL</h1>
        <p class="subtitle">Please login to continue</p>
        
        <form method="POST" action="login_new.php">
            <div class="form-group">
                <label for="username">Username or Phone</label>
                <input type="text" id="username" name="username" placeholder="Enter your username or phone" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            
            {$error ? '<div class="error-message">'.$error.'</div>' : ''}
            
            <div class="options">
                <div class="remember-me">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember me</label>
                </div>
                <a href="forgot_password.php" class="forgot-password">Forgot password?</a>
            </div>
            
            <button type="submit" class="btn btn-primary">Sign In</button>
            
            <div class="divider">OR</div>
            
            <p>Don't have an account? <a href="register.php">Sign up</a></p>
        </form>
        
        <div class="footer">
            &copy; 2023 Index Informatics. All rights reserved.
        </div>
    </div>
</body>
</html>
HTML;
}
?>
        header("Location: dealer.php?appuser=" . urlencode($row['dealer_code']));
        exit();
    }

    // 2. App user login from users table
    $sql = "SELECT * FROM users WHERE username='$username'";
    $result = $conn->query($sql);
    if ($result->num_rows === 1) {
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
            header("Location: phone.php?phone=" . urlencode($row['username']));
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
