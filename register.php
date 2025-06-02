<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

$conn = new mysqli(
    "database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com",
    "admin",
    "zeroday3259",
    "dbsolar"
);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['verify_otp'])) {
        if ($_POST['otp'] == $_SESSION['registration_otp']) {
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
                $stmt->execute();

                $dealer_id = $conn->insert_id;

                $userStmt = $conn->prepare("INSERT INTO users (username, password, email, role, dealer_id) VALUES (?, ?, ?, ?, ?)");
                $userStmt->bind_param("ssssi", $username, $password, $email, $role, $dealer_id);
                $userStmt->execute();
            } else {
                $company_name = $_SESSION['registration_owner_company'];

                // Get dealer_id from selected company
                $dealerStmt = $conn->prepare("SELECT id FROM dealer_data WHERE name = ? LIMIT 1");
                $dealerStmt->bind_param("s", $company_name);
                $dealerStmt->execute();
                $dealerResult = $dealerStmt->get_result();

                if ($dealerResult->num_rows === 0) {
                    echo "<script>alert('Invalid dealer selected.'); window.location.href='register.php';</script>";
                    exit;
                }

                $dealerRow = $dealerResult->fetch_assoc();
                $dealer_id = $dealerRow['id'];

                $stmt = $conn->prepare("INSERT INTO users (username, password, email, role, dealer_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $username, $password, $email, $role, $dealer_id);
                $stmt->execute();
            }

            // Cleanup session
            session_unset();
            session_destroy();

            echo "<script>alert('Registration successful!'); window.location.href='login_new.php';</script>";
            exit;
        } else {
            $otp_error = "Invalid OTP. Please try again.";
        }
    } else {
        // Email uniqueness check
        $email = $_POST['email'];
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            echo "<script>alert('Email already exists. Please use a different email.'); window.location.href='register.php';</script>";
            exit;
        }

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
            if ($_POST['role'] === "customer") {
                $_SESSION['registration_owner_company'] = $_POST['owner_company'];
            }

            // Send OTP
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
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Your Verification Code';
                $mail->Body    = "Dear User,<br><br>Your verification code is: <strong>$otp</strong><br><br>Thanks,<br>Solar System Team";
                $mail->send();

                $otp_sent = true;
                $email_for_otp = $email;
            } catch (Exception $e) {
                echo "OTP could not be sent. Mailer Error: {$mail->ErrorInfo}";
                exit;
            }
        }
    }
}

function generateDealerCode($companyName, $conn) {
    $words = preg_split("/\s+/"," . " strtoupper($companyName));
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
                            <label for="owner_company">Company Name</label>
                            <select name="owner_company" id="owner_company">
                            <?php
                            $conn = new mysqli(
                                "database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com",
                                "admin",
                                "zeroday3259",
                                "dbsolar"
                            );
                    $sql = "SELECT * FROM dealer_data ORDER BY name ASC";
                    $result = $conn->query($sql);
                    if ($result && $result->num_rows > 0) {
                     while ($row = $result->fetch_assoc()) { 
                        ?>
                                <option value="<?php $_POST['Dealcode'] = $row['dealer_code']; ?>"><?php echo  $row['name']; ?></option>
                                <?php }
                   } ?>
                            </select>
                        </div>
                    </div>

                    <div id="dealerFields" style="display:none;">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="text" id="phone" name="phone" placeholder="Enter phone number" value="<?php echo $_POST['phone'] ?? '' ?>" />
                        </div>
                        <div class="form-group">
                            <label for="company_name">Company Name</label>
                            <input type="text" id="company_name" name="company_name" placeholder="Enter company name" value="<?php echo $_POST['company_name'] ?? '' ?>" />
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required value="<?php echo $_POST['email'] ?? '' ?>" />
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
