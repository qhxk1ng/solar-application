<?php
session_start();
require 'vendor/autoload.php';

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

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Check users table
    $stmt = $conn->prepare("SELECT id FROM users WHERE verification_token = ? AND is_verified = 0");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Verify user
        $update = $conn->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE verification_token = ?");
        $update->bind_param("s", $token);
        $update->execute();
        
        // Check if dealer also needs verification
        $dealerUpdate = $conn->prepare("UPDATE dealer_data SET is_verified = 1, verification_token = NULL WHERE verification_token = ?");
        $dealerUpdate->bind_param("s", $token);
        $dealerUpdate->execute();
        
        $message = "Email verified successfully! You can now login.";
    } else {
        $message = "Invalid or expired verification link.";
    }
} else {
    $message = "No verification token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f5f7fa;
            margin: 0;
        }
        .verification-container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .success {
            color: #38a169;
        }
        .error {
            color: #e53e3e;
        }
        a {
            color: #4299e1;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="verification-container">
        <h1>Email Verification</h1>
        <p class="<?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
        <?php if (strpos($message, 'successfully') !== false): ?>
            <p><a href="login_new.php">Click here to login</a></p>
        <?php endif; ?>
    </div>
</body>
</html>