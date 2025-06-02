<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

$otp_sent = false;
$otp_error = '';
$password_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle OTP verification
    if (isset($_POST['verify_otp'])) {
        if ($_POST['otp'] == $_SESSION['registration_otp']) {
            $conn = new mysqli(
                "database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com",
                "admin",
                "zeroday3259",
                "dbsolar"
            );

            if ($conn->connect_error) {
                die("Connection failed: " . $conn->connect_error);
            }

            $role = $_SESSION['registration_role'];
            $email = $_SESSION['registration_email'];
            $username = $email;
            $password = $_SESSION['registration_password'];

            if ($role === "dealer") {
                $phone = $_SESSION['registration_phone'];
                $company = $_SESSION['registration_company'];
                $dealerCode = generateDealerCode($company, $conn);

                $stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $dealerCode, $phone, $company, $password, $email);
                if (!$stmt->execute()) {
                    echo "Error: " . $stmt->error;
                    exit;
                }

                $dealer_id = $conn->insert_id;

                $userStmt = $conn->prepare("INSERT INTO users (username, password, email, role, dealer_id) VALUES (?, ?, ?, ?, ?)");
                $userStmt->bind_param("ssssi", $username, $password, $email, $role, $dealer_id);
                if (!$userStmt->execute()) {
                    echo "Error: " . $userStmt->error;
                    exit;
                }
            } else {
                $stmt = $conn->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $username, $password, $email, $role);
                if (!$stmt->execute()) {
                    echo "Error: " . $stmt->error;
                    exit;
                }
            }

            session_unset();

            echo "<script>alert('Registration successful!'); window.location.href='login_new.php';</script>";
            exit;
        } else {
            $otp_error = "Invalid OTP. Please try again.";
        }
    } else {
        // Handle registration form submission
        if ($_POST['password'] !== $_POST['confirm_password']) {
            $password_error = "Passwords do not match";
        } else {
            $otp = rand(100000, 999999);
            $_SESSION['registration_otp'] = $otp;
            $_SESSION['registration_role'] = $_POST['role'];
            $_SESSION['registration_email'] = $_POST['email'];
            $_SESSION['registration_password'] = password_hash($_POST['password'], PASSWORD_BCRYPT);

            if ($_POST['role'] === "dealer") {
                $_SESSION['registration_phone'] = $_POST['phone'];
                $_SESSION['registration_company'] = $_POST['company_name'];
            }

            $to = $_POST['email'];

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'index.verifcation@gmail.com';
                $mail->Password   = 'qdaq znig dlhw yvro';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port       = 465;

                $mail->setFrom('index.verification@gmail.com', 'Index Solar System');
                $mail->addAddress($to);

                $mail->isHTML(true);
                $mail->Subject = 'Your Verification Code';
                $mail->Body    = "Dear User,<br><br>Your verification code is: <strong>$otp</strong><br><br>Thanks,<br>Solar System Team";

                $mail->send();
                $otp_sent = true;
            } catch (Exception $e) {
                echo "OTP could not be sent. Mailer Error: {$mail->ErrorInfo}";
                exit;
            }
        }
    }
}

function generateDealerCode($companyName, $conn) {
    $words = preg_split("/\s+/", strtoupper($companyName));
    $abbr = '';
    foreach ($words as $word) {
        $abbr .= substr($word, 0, 3);
    }
    $abbr = substr($abbr, 0, 6);

    $stmt = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE dealer_code LIKE CONCAT(?, '%')");
    $stmt->bind_param("s", $abbr);
    $stmt->execute();
    $result = $stmt->get_result();

    $existing = [];
    while ($row = $result->fetch_assoc()) {
        if (preg_match('/' . preg_quote($abbr) . '(\d{3})$/', $row['dealer_code'], $matches)) {
            $existing[] = (int)$matches[1];
        }
    }

    $next = (!empty($existing)) ? max($existing) + 1 : 1;
    return $abbr . str_pad($next, 3, '0', STR_PAD_LEFT);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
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
    <h2>Solar System Registration</h2>

    <?php if ($otp_sent): ?>
        <form method="post">
            <label>Enter OTP sent to <?= htmlspecialchars($_SESSION['registration_email']) ?>:</label><br>
            <input type="text" name="otp" required>
            <br>
            <?php if ($otp_error) echo "<p style='color:red;'>$otp_error</p>"; ?>
            <button type="submit" name="verify_otp">Verify OTP</button>
        </form>
    <?php else: ?>
        <form method="post">
            <label>Email:</label><br>
            <input type="email" name="email" required><br>

            <label>Password:</label><br>
            <input type="password" name="password" required><br>

            <label>Confirm Password:</label><br>
            <input type="password" name="confirm_password" required><br>
            <?php if ($password_error) echo "<p style='color:red;'>$password_error</p>"; ?>

            <label>Role:</label><br>
            <select name="role" onchange="toggleDealerFields(this.value)" required>
                <option value="customer">Customer</option>
                <option value="dealer">Dealer</option>
            </select><br>

            <div id="dealerFields" style="display:none;">
                <label>Company Name:</label><br>
                <input type="text" name="company_name"><br>

                <label>Phone:</label><br>
                <input type="text" name="phone"><br>
            </div>

            <br>
            <button type="submit">Register</button>
        </form>

        <script>
            function toggleDealerFields(value) {
                const dealerFields = document.getElementById('dealerFields');
                dealerFields.style.display = value === 'dealer' ? 'block' : 'none';
            }
        </script>
    <?php endif; ?>
</body>
</html>
