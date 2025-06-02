<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle OTP verification first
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

          // Retrieve registration data from session							  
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

            unset($_SESSION['registration_role']);
            unset($_SESSION['registration_email']);
            unset($_SESSION['registration_password']);
            unset($_SESSION['registration_otp']);
            unset($_SESSION['registration_phone']);
            unset($_SESSION['registration_company']);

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

            // Send OTP email using PHPMailer
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';   
                $mail->SMTPAuth   = true;
                $mail->Username   = 'index.verifcation@gmail.com';         // ⬅️ Your Gmail
                $mail->Password   = 'qdaq znig dlhw yvro';           // ⬅️ Your Gmail app password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port       = 465;

                $mail->setFrom('index.verification@gmail.com', 'Index Solar System');
                $mail->addAddress($to);

                $mail->isHTML(true);
                $mail->Subject = 'Your Verification Code';
                $mail->Body    = "Dear User,<br><br>Your verification code is: <strong>$otp</strong><br><br>Thanks,<br>Solar System Team";

                $mail->send();
                $otp_sent = true;
                $email_for_otp = $_POST['email'];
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Solar System</title>
    <style>
        :root {
            --primary-color: #6C63FF;
            --text-color: #2D3748;
            --light-gray: #F7FAFC;
            --gray: #E2E8F0;
            --dark-gray: #718096;
            --error-color: #E53E3E;
            --success-color: #38A169;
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
        
        .register-section {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
        }
        
        .register-container {
            background: white;
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        
        .register-header {
            margin-bottom: 32px;
        }
        
        .register-header h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 8px;
        }
        
        .register-header p {
            color: var(--dark-gray);
            font-size: 16px;
        }
        
        .progress-bar {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin-bottom: 30px;
        }
        
        .progress-bar::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 2px;
            background-color: var(--gray);
            z-index: 1;
            transform: translateY(-50%);
        }
        
        .progress-step {
            position: relative;
            z-index: 2;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background-color: var(--gray);
            color: var(--dark-gray);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .progress-step.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .progress-step.completed {
            background-color: var(--primary-color);
            color: white;
        }
        
        .progress-step.completed::after {
            content: "✓";
        }
        
        .register-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-group {
            text-align: left;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-color);
        }
        
        .form-group input, 
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--gray);
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.2s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .password-feedback {
            font-size: 12px;
            margin-top: 4px;
            display: none;
        }
        
        .password-feedback.match {
            color: var(--success-color);
        }
        
        .password-feedback.mismatch {
            color: var(--error-color);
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
        
        .login-link {
            margin-top: 20px;
            font-size: 14px;
            color: var(--dark-gray);
        }
        
        
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .error {
            color: var(--error-color);
            font-size: 14px;
            margin-top: 4px;
            text-align: left;
        }
        
        .otp-container {
            display: none;
        }
        
        .otp-input {
            width: 40px;
            height: 40px;
            text-align: center;
            font-size: 18px;
            margin: 0 5px;
            border: 1px solid var(--gray);
            border-radius: 4px;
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
    
    <div class="register-section">
        <div class="register-container">
            <div class="register-header">
                <h1><?php echo isset($otp_sent) ? 'Verify Your Email' : 'Create Your Account'; ?></h1>
                <p><?php echo isset($otp_sent) ? "We sent a code to $email_for_otp" : 'Join our solar monitoring system'; ?></p>
            </div>
            
            <div class="progress-bar">
                <div class="progress-step <?php echo !isset($otp_sent) ? 'active' : 'completed'; ?>">1</div>
                <div class="progress-step <?php echo isset($otp_sent) ? 'active' : ''; ?>">2</div>
                <div class="progress-step">3</div>
            </div>
            
            <?php if (!isset($otp_sent)): ?>
            <form method="POST" class="register-form" id="registrationForm">
                <div class="form-group">
                    <label for="role">Account Type</label>
                    <select name="role" id="role" onchange="toggleDealerFields()" required>
                        <option>--Select--</option>
                        <option value="customer">Owner</option>
                        <option value="dealer">Dealer</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Create a password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                    <div id="passwordFeedback" class="password-feedback"></div>
                    <?php if (isset($password_error)): ?>
                        <div class="error"><?php echo $password_error; ?></div>
                    <?php endif; ?>
                </div>
                <div id="ownerFields" style="display:none;">
                <div class="form-group">
                    <label for="role">Company Name</label>
                    <select name="role" id="role" onchange="toggleOwnerFields()" required>
                        <option value="Sun Solar">Sun Solar</option>
                        <option value="Moon Solar">Moon Solar</option>
                        <option value="Star Solar">Star Solar</option>
                    </select>
                </div>
                    </div>
                
                <div id="dealerFields" style="display:none;">
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="text" id="phone" name="phone" placeholder="Enter phone number">
                    </div>
                    
                    <div class="form-group">
                        <label for="company_name">Company Name</label>
                        <input type="text" id="company_name" name="company_name" placeholder="Enter company name">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Create Account</button>
            </form>
            <?php else: ?>
            <form method="POST" class="register-form" id="otpForm">
                <div class="form-group">
                    <label>Verification Code</label>
                    <div style="display: flex; justify-content: center;">
                        <input type="text" name="otp" maxlength="6" class="otp-input" required>
                    </div>
                    <?php if (isset($otp_error)): ?>
                        <div class="error"><?php echo $otp_error; ?></div>
                    <?php endif; ?>
                </div>
                
                <button type="submit" name="verify_otp" class="btn btn-primary">Verify Account</button>
                <button type="button" class="btn btn-secondary" onclick="resendOTP()">Resend Code</button>
            </form>
            <?php endif; ?>
            
            <div class="login-link">
                Already have an account? <a href="login_new.php">Sign in</a>
            </div>
        </div>
    </div>

    <script>
    function toggleDealerFields() {
        const role = document.getElementById('role').value;
        document.getElementById('dealerFields').style.display = role === 'dealer' ? 'block' : 'none';
    }
    function toggleOwnerFields() {
        const role = document.getElementById('role').value;
        document.getElementById('ownerFields').style.display = role === 'owner' ? 'block' : 'none';
    }
    
    // Password confirmation validation
    document.getElementById('confirm_password').addEventListener('input', function() {
        const password = document.getElementById('password').value;
        const confirmPassword = this.value;
        const feedback = document.getElementById('passwordFeedback');
        
        if (confirmPassword === '') {
            feedback.style.display = 'none';
            return;
        }
        
        if (password === confirmPassword) {
            feedback.textContent = 'Passwords match';
            feedback.className = 'password-feedback match';
            feedback.style.display = 'block';
        } else {
            feedback.textContent = 'Passwords do not match';
            feedback.className = 'password-feedback mismatch';
            feedback.style.display = 'block';
        }
    });
    
    function resendOTP() {
        // In a real application, you would make an AJAX call to resend the OTP
        alert('A new verification code has been sent to your email.');
    }
    
    // Initialize form state
    window.onload = function() {
        toggleDealerFields();
    };
    </script>
</body>
</html>		