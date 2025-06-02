<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'vendor/autoload.php';  // Composer autoload

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Database connection (adjust credentials as needed)
$conn = new mysqli("database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to send OTP email using PHPMailer and Gmail SMTP
function sendOTPEmail($to, $otp) {
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'index.verification@gmail.com';       // <-- REPLACE with your Gmail address
        $mail->Password   = 'qdaq znig dlhw yvro';       // Your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('index.verification@gmail.com', 'Solar System'); // <-- REPLACE with your Gmail address
        $mail->addAddress($to);

        // Content
        $mail->Subject = 'Your Verification Code';
        $mail->Body    = "Your verification code is: $otp";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

$otp_sent = false;
$otp_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $phone = $conn->real_escape_string($_POST['phone']);
    $email = $conn->real_escape_string($_POST['email']);
    $name = $conn->real_escape_string($_POST['name']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    // Check if phone or email already exists
    $sql_check = "SELECT * FROM users WHERE phone='$phone' OR email='$email'";
    $result_check = $conn->query($sql_check);

    if ($result_check->num_rows > 0) {
        $otp_error = "User with this phone or email already exists.";
    } else {
        // Generate OTP
        $otp = rand(100000, 999999);
        $_SESSION['otp'] = $otp;
        $_SESSION['phone'] = $phone;
        $_SESSION['email'] = $email;
        $_SESSION['name'] = $name;
        $_SESSION['password'] = $password;

        // Send OTP email
        if (sendOTPEmail($email, $otp)) {
            $otp_sent = true;
        } else {
            $otp_error = "Failed to send OTP email. Please try again.";
        }
    }
}

// OTP verification form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verify_otp'])) {
    $user_otp = $_POST['otp'];

    if ($user_otp == $_SESSION['otp']) {
        // Insert new user into DB
        $phone = $_SESSION['phone'];
        $email = $_SESSION['email'];
        $name = $_SESSION['name'];
        $password = $_SESSION['password'];

        $stmt = $conn->prepare("INSERT INTO users (phone, email, name, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $phone, $email, $name, $password);

        if ($stmt->execute()) {
            // Clear OTP session data
            unset($_SESSION['otp'], $_SESSION['phone'], $_SESSION['email'], $_SESSION['name'], $_SESSION['password']);
            echo "<p>Registration successful! You can now <a href='login.php'>login</a>.</p>";
        } else {
            echo "<p>Error: Could not register user.</p>";
        }
        $stmt->close();
    } else {
        $otp_error = "Incorrect OTP. Please try again.";
        $otp_sent = true;  // Show OTP form again
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register - Solar System</title>
</head>
<body>
    <h2>Register</h2>

    <?php if ($otp_error) echo "<p style='color:red;'>$otp_error</p>"; ?>

    <?php if (!$otp_sent): ?>
    <form method="post" action="">
        <label>Name:</label><br>
        <input type="text" name="name" required><br><br>

        <label>Phone:</label><br>
        <input type="text" name="phone" required><br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <input type="submit" name="register" value="Register">
    </form>
    <?php else: ?>
    <form method="post" action="">
        <label>Enter OTP sent to your email:</label><br>
        <input type="text" name="otp" required><br><br>
        <input type="submit" name="verify_otp" value="Verify OTP">
    </form>
    <?php endif; ?>
</body>
</html>
