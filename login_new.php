<?php
session_start();
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Manufacturer login (consider moving this to database with hashed password)
    if ($username === "9349299199" && $password === "!stm_solar_production!") {
        $_SESSION['username'] = $username;
        $_SESSION['role'] = "manufacturer";
        header("Location: manufacturer.php");
        exit();
    }

    // Connect to DB
    $conn = new mysqli(
        "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com
",
        "admin",
        "zeroday3259",
        "dbsolar"
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Check dealer login (secure version)
    $stmt = $conn->prepare("SELECT dealer_code, phone, password FROM dealer_data WHERE phone = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        
        // Debug output - log the verification attempt
        error_log("Login attempt for: $username");
        error_log("Submitted password: $password");
        error_log("Stored hash: " . $row['password']);
        
        // Verify plaintext password against hashed password
        $isValid = password_verify($password, $row['password']);
        error_log("Password verification result: " . ($isValid ? 'Valid' : 'Invalid'));
        
        if ($isValid) {
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'dealer';
            header("Location: dealer.php?appuser=" . urlencode($row['dealer_code']));
            exit();
    }
}
    
    // Check customer login in users table (if applicable)
    $stmt = $conn->prepare("SELECT username, password, role, dealer_id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $row['role'];
            $_SESSION['dealer_id'] = $row['dealer_id'];
            header("Location: customer_dashboard.php");
            exit();
        }
    }
    
    // Customer login from JSON (if these need to remain plaintext)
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

    $error = "Invalid username or password";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solar System - Login</title>
    <style>
        /* Your existing CSS styles remain the same */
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
                        <a href="forgot_password.php" class="forgot-password" style="margin-top: 10px; display: inline-block;">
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
                    Don't have an account? <a href="register.php">Register now</a>
                </div>
            </form>
            
            <div class="footer">
                © <?php echo date('Y'); ?> Solar App. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>