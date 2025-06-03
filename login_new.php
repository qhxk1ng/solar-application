<?php
session_start();
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Manufacturer login (consider hashing this password too)
    if ($username === "9349299199" && $password === "!stm_solar_production!") {
        $_SESSION['username'] = $username;
        $_SESSION['role'] = "manufacturer";
        header("Location: manufacturer.php");
        exit();
    }

    // Connect to DB
    $conn = new mysqli(
        "database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com",
        "admin", 
        "zeroday3259",
        "dbsolar"
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Check dealer login (using prepared statements)
    $stmt = $conn->prepare("SELECT * FROM dealer_data WHERE phone = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'dealer';
            header("Location: dealer.php?appuser=" . urlencode($row['dealer_code']));
            exit();
        }
    }
    
    // Customer login from JSON (consider hashing these passwords too)
    $url = "http://www.indexsolar.co.in/get_customer_data.php?phone=" . urlencode($username);
    $json = @file_get_contents($url);

    if ($json !== false) {
        $data = json_decode($json, true);
        if ($data['status'] === 'success' && isset($data['data']) && count($data['data']) > 0) {
            $firstEntry = $data['data'][0];
            if ($firstEntry['Phone'] === $username && $firstEntry['Apppass'] === $password) {
                $_SESSION['username'] = $firstEntry['Customer'];
                $_SESSION['role'] = "customer";
                header("Location: phone.php?phone=" . urlencode($username));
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
        
        .btn-secondary {
            background-color: white;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }
        
        .btn-secondary:hover {
            background-color: var(--light-gray);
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
                <h1>Solar Login</h1>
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
                        <a href="#" class="forgot-password" style="margin-top: 10px; display: inline-block;">
                            Forgot password?
                        </a>
                    </div>
                </div>
                
                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <button type="submit" class="btn btn-primary">Sign in</button>
                
                <div class="divider">Or</div>
                
                <a href="register.php" class="btn btn-secondary">Create account</a>
                
                <div class="signup-link">
                    Already have an account? <a href="#">Sign in</a>
                </div>
            </form>
            
            <div class="footer">
                © 2023 Solar App. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>