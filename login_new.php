<?php
session_start();
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone = $_POST['username'];
    $password = $_POST['password'];

    // Manufacturer login
    if ($phone === "9349299199" && $password === "!stm_solar_production!") {
        $_SESSION['username'] = $phone;
        $_SESSION['role'] = "manufacturer";
        header("Location: manufacturer.php");
        exit();
    }

    // Connect to DB
    $conn = new mysqli(
        "database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com", // RDS endpoint
        "admin",           // RDS username
        "zeroday3259",     // RDS password
        "dbsolar"          // Database name
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Sanitize
    $username = $conn->real_escape_string($phone);
    $password = $conn->real_escape_string($password);

    // Check dealer login (from dealer_data)
    $sql = "SELECT * FROM dealer_data WHERE phone='$username' AND password='$password'";
    $result = $conn->query($sql);
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'dealer';
        header("Location: dealer.php?appuser=" . urlencode($row['dealer_code']));
        exit();
    }
    
    // Customer login from JSON
    $url = "http://www.indexsolar.co.in/get_customer_data.php?phone=" . urlencode($phone);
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UI Unicorn - Login</title>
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
            background-image: url('solar.png');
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
        
        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .remember-me input {
            width: 16px;
            height: 16px;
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
        
        .btn-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background-color: white;
            color: var(--text-color);
            border: 1px solid var(--gray);
        }
        
        .btn-google:hover {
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
                <h1>UI Unicorn</h1>
                <p>Nice to see you again</p>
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
                        <div class="remember-me">
                            <input type="checkbox" id="remember">
                            <label for="remember">Remember me</label>
                        </div>
                        <a href="#" class="forgot-password">Forgot password?</a>
                    </div>
                </div>
                
                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <button type="submit" class="btn btn-primary">Sign in</button>
                
                <div class="divider">Or</div>
                
                <button type="button" class="btn btn-google">
                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17.5781 9.20578C17.5781 8.56641 17.5223 7.95234 17.418 7.36328H9.14062V10.845H13.8984C13.7115 11.97 13.0903 12.9234 12.1137 13.5562V15.5639H14.9117C16.6043 14.0023 17.5781 11.7906 17.5781 9.20578Z" fill="#4285F4"/>
                        <path d="M9.14062 18C11.407 18 13.3113 17.1945 14.9117 15.5639L12.1137 13.5562C11.3355 14.1082 10.3271 14.4209 9.14062 14.4209C6.91348 14.4209 5.00859 12.8379 4.32422 10.792H1.45312V12.8613C3.04336 15.9832 5.87227 18 9.14062 18Z" fill="#34A853"/>
                        <path d="M4.32422 10.792C4.12422 10.212 4.01367 9.59062 4.01367 8.95312C4.01367 8.31562 4.12422 7.69453 4.32422 7.11453V5.04525H1.45312C0.798047 6.34219 0.4375 7.80891 0.4375 9.35391C0.4375 10.8989 0.798047 12.3656 1.45312 13.6625L4.32422 11.5932V10.792Z" fill="#FBBC05"/>
                        <path d="M9.14062 3.58672C10.407 3.58672 11.5297 4.04297 12.4113 4.94883L14.9766 2.38359C13.3078 0.815625 11.4035 0 9.14062 0C5.87227 0 3.04336 2.0168 1.45312 5.04525L4.32422 7.11453C5.00859 5.06859 6.91348 3.58672 9.14062 3.58672Z" fill="#EA4335"/>
                    </svg>
                    Sign in with Google
                </button>
                
                <div class="signup-link">
                    Don't have an account? <a href="#">Sign up now</a>
                </div>
            </form>
            
            <div class="footer">
                <strong>Privately Assistant English</strong>
            </div>
        </div>
    </div>
</body>
</html>