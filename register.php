<?php
require_once __DIR__ . '/db_config.php';

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$otp_error = '';
$password_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Handle OTP verification first
    if (isset($_POST['verify_otp'])) {
        $enteredOtp = trim((string)($_POST['otp'] ?? ''));
        $sessionOtp = trim((string)($_SESSION['registration_otp'] ?? ''));

        if (!empty($enteredOtp) && !empty($sessionOtp) && hash_equals($sessionOtp, $enteredOtp)) {
            $conn = getDbConnection();

            // Retrieve registration data from session
            $role = $_SESSION['registration_role'] ?? 'customer';
            $email = $_SESSION['registration_email'] ?? '';
            $username = $email;
            $password = $_SESSION['registration_password'] ?? '';
           
            if ($role === "dealer") {
                $phone = $_SESSION['registration_phone'] ?? '';
                $company = $_SESSION['registration_company'] ?? '';
                $dealerCode = generateDealerCode($company, $conn);

                $stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("sssss", $dealerCode, $phone, $company, $password, $email);
                    if (!$stmt->execute()) {
                        error_log("Dealer Registration Error: " . $stmt->error);
                        echo "<script>alert('Registration error. Please contact support.'); window.history.back();</script>";
                        exit;
                    }
                    $stmt->close();
                }

            } else {
                // Owner / Customer registration logic
                $dealer_id = $_SESSION['dealer_code'] ?? '';

                $stmt = $conn->prepare("INSERT INTO users (username, password, email, role, dealer_id) VALUES (?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("sssss", $username, $password, $email, $role, $dealer_id);
                    if (!$stmt->execute()) {
                        error_log("User Registration Error: " . $stmt->error);
                        echo "<script>alert('Registration error. Please contact support.'); window.history.back();</script>";
                        exit;
                    }
                    $stmt->close();
                }
            }

            unset($_SESSION['registration_role']);
            unset($_SESSION['registration_email']);
            unset($_SESSION['registration_password']);
            unset($_SESSION['registration_otp']);
            unset($_SESSION['registration_phone']);
            unset($_SESSION['registration_company']);
            unset($_SESSION['dealer_code']);

            echo "<script>alert('Registration successful!'); window.location.href='login_new.php';</script>";
            exit;
        } else {
            $otp_error = "Invalid OTP. Please try again.";
        }
    } else {
        // Handle registration form submission
        $pwd = (string)($_POST['password'] ?? '');
        $confirmPwd = (string)($_POST['confirm_password'] ?? '');

        if ($pwd !== $confirmPwd) {
            $password_error = "Passwords do not match";
        } elseif (strlen($pwd) < 6) {
            $password_error = "Password must be at least 6 characters long";
        } else {
            $reqEmail = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_SANITIZE_EMAIL);
            if (empty($reqEmail) || !filter_var($reqEmail, FILTER_VALIDATE_EMAIL)) {
                $password_error = "Please provide a valid email address.";
            } elseif (!checkRateLimit('web_register_otp_' . $reqEmail, 5, 600)) {
                $password_error = "Too many OTP requests. Please wait 10 minutes before trying again.";
            } else {
                $otp = (string)random_int(100000, 999999);
                $_SESSION['registration_otp'] = $otp;
                $_SESSION['registration_role'] = $_POST['role'] ?? 'customer';
                $_SESSION['registration_email'] = $reqEmail;
                $_SESSION['registration_password'] = password_hash($pwd, PASSWORD_BCRYPT);
              
                if (($_POST['role'] ?? '') === "dealer") {
                    $_SESSION['registration_phone'] = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
                    $_SESSION['registration_company'] = strip_tags(trim((string)($_POST['company_name'] ?? '')));
                }
                if (($_POST['role'] ?? '') === "customer") {
                    $_SESSION['dealer_code'] = strip_tags(trim((string)($_POST['owner_company'] ?? '')));
                }

                $to = $reqEmail;

                // Send OTP email using PHPMailer with centralized credentials
                $smtp = getSmtpConfig();
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = $smtp['host'];   
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $smtp['user'];
                    $mail->Password   = $smtp['pass'];
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                    $mail->Port       = $smtp['port'];

                    $mail->setFrom($smtp['from'], $smtp['name']);
                    $mail->addAddress($to);

                    $mail->isHTML(true);
                    $mail->Subject = 'Your Verification Code';
                    $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
                    $mail->Body    = "Dear User,<br><br>Your verification code is: <strong>{$safeOtp}</strong><br><br>Thanks,<br>Index Solar System Team";

                    $mail->send();
                    $otp_sent = true;
                    $email_for_otp = $to;
                } catch (Exception $e) {
                    error_log("OTP could not be sent. Mailer Error: " . $mail->ErrorInfo);
                    $password_error = "Unable to send verification email. Please check the address or try again later.";
                }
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
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Register - Solar System</title>
    <style>
        /* Your existing styles here... */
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
            background-image: url('solar.gif');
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
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            height: 40px;
            padding: 0 10px;
            border: 1px solid var(--gray);
            border-radius: 4px;
            font-size: 16px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--primary-color);
            outline: none;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            height: 44px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 700;
            font-size: 16px;
        }
        
        .btn-primary:hover {
            background-color: #574fd6;
        }
        
        .error-msg {
            color: var(--error-color);
            font-size: 14px;
            margin-top: 5px;
        }
        
        .success-msg {
            color: var(--success-color);
            font-size: 14px;
            margin-top: 5px;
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
                <h1>Solar System Registration</h1>
                <p>Create your account to start monitoring</p>
            </div>

            <?php if (isset($otp_sent) && $otp_sent): ?>
                <form method="POST" class="register-form" >
                    <div class="form-group">
                        <label for="otp">Enter OTP sent to <?php echo htmlspecialchars($email_for_otp); ?></label>
                        <input type="text" id="otp" name="otp" required placeholder="6-digit OTP" maxlength="6" pattern="\d{6}" />
                        <?php if (isset($otp_error)): ?>
                            <div class="error-msg"><?= $otp_error ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="verify_otp" class="btn-primary">Verify OTP</button>
                </form>
            <?php else: ?>
                <form method="POST" class="register-form" id="registrationForm">
                    <div class="form-group">
                        <label for="role">Register as:</label>
                        <select name="role" id="role" required>
                            <option value="customer" <?php if(isset($_POST['role']) && $_POST['role'] === 'customer') echo 'selected'; ?>>Owner</option>
                            <option value="dealer" <?php if(isset($_POST['role']) && $_POST['role'] === 'dealer') echo 'selected'; ?>>Dealer</option>
                        </select>
                    </div>
                                       
                    
                    <div id="ownerFields" style="display:none;">
                        <div class="form-group">
                        <label for="owner_company">Company Name</label>                         <select name="owner_company" id="owner_company" required>
                         <option value="" disabled selected>Select a company</option>
                            <?php
                             $conn = getDbConnection();
                             $sql = "SELECT dealer_code, name FROM dealer_data ORDER BY name ASC";
                             $result = $conn->query($sql);
                             if ($result && $result->num_rows > 0) {
                                 while ($row = $result->fetch_assoc()) {
                                     $selected = (isset($_SESSION['dealer_code']) && $_SESSION['dealer_code'] === $row['dealer_code']) ? 'selected' : '';
                                     $codeEsc = htmlspecialchars($row['dealer_code'], ENT_QUOTES, 'UTF-8');
                                     $nameEsc = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
                                     echo "<option value=\"{$codeEsc}\" {$selected}>{$nameEsc}</option>";
                                 }
                             }
                           ?>
                             </select>
                         </div>
                     </div>

                     <div id="dealerFields" style="display:none;">
                         <div class="form-group">
                             <label for="phone">Phone Number</label>
                             <input type="text" id="phone" name="phone" required placeholder="Enter phone number" value="<?php echo htmlspecialchars((string)($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" />
                         </div>
                         <div class="form-group">
                             <label for="company_name">Company Name</label>
                             <input type="text" id="company_name" name="company_name" required placeholder="Enter company name" value="<?php echo htmlspecialchars((string)($_POST['company_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" />
                         </div>
                     </div>

                     <div class="form-group">
                         <label for="email">Email</label>
                         <input type="email" id="email" name="email" placeholder="Enter your email" required value="<?php echo htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" />
                     </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Enter password" required />
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required />
                        <?php if (isset($password_error)): ?>
                            <div class="error-msg"><?= $password_error ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn-primary">Register</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleFields() {
            const role = document.getElementById('role').value;
            document.getElementById('dealerFields').style.display = (role === 'dealer') ? 'block' : 'none';
            document.getElementById('ownerFields').style.display = (role === 'customer') ? 'block' : 'none';
        }

        document.getElementById('role').addEventListener('change', toggleFields);
        window.onload = function() {
            toggleFields();
        };
    </script>
</body>
</html>
