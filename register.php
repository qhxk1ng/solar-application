<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

// Database connection function
function getDBConnection() {
    $conn = new mysqli(
        "database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com",
        "admin",
        "zeroday3259",
        "dbsolar"
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle OTP verification first
    if (isset($_POST['verify_otp'])) {
        try {
            if (empty($_SESSION['registration_otp']) {
                throw new Exception("OTP session expired. Please register again.");
            }

            if ($_POST['otp'] != $_SESSION['registration_otp']) {
                throw new Exception("Invalid OTP. Please try again.");
            }

            $conn = getDBConnection();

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
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("sssss", $dealerCode, $phone, $company, $password, $email);
                
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }

                $dealer_id = $conn->insert_id;

                $userStmt = $conn->prepare("INSERT INTO users (username, password, email, role, dealer_id) VALUES (?, ?, ?, ?, ?)");
                if (!$userStmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $userStmt->bind_param("ssssi", $username, $password, $email, $role, $dealer_id);
                
                if (!$userStmt->execute()) {
                    throw new Exception("Execute failed: " . $userStmt->error);
                }
            } else {
                // For customer/owner registration
                if (empty($_SESSION['dealer_code'])) {
                    throw new Exception("Dealer information missing. Please register again.");
                }

                $dealer_code = $_SESSION['dealer_code'];
                
                // Get the dealer information
                $stmt = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE dealer_code = ?");
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("s", $dealer_code);
                
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
                
                $result = $stmt->get_result();
                
                if ($result->num_rows === 0) {
                    throw new Exception("Selected dealer not found in database.");
                }
                
                // Insert into users table
                $stmt = $conn->prepare("INSERT INTO users (username, password, email, role, dealer_id) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("sssss", $username, $password, $email, $role, $dealer_code);
                
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
            }

            // Clean up session
            unset($_SESSION['registration_role']);
            unset($_SESSION['registration_email']);
            unset($_SESSION['registration_password']);
            unset($_SESSION['registration_otp']);
            unset($_SESSION['registration_phone']);
            unset($_SESSION['registration_company']);
            unset($_SESSION['dealer_code']);

            echo "<script>alert('Registration successful!'); window.location.href='login_new.php';</script>";
            exit;

        } catch (Exception $e) {
            $otp_error = $e->getMessage();
        }
    } else {
        // Handle registration form submission
        try {
            if ($_POST['password'] !== $_POST['confirm_password']) {
                throw new Exception("Passwords do not match");
            }

            $conn = getDBConnection();
            
            $email = $_POST['email'];
            $role = $_POST['role'];
            
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("s", $email);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                throw new Exception("Email already registered");
            }

            // Generate and store OTP
            $otp = rand(100000, 999999);
            $_SESSION['registration_otp'] = $otp;
            $_SESSION['registration_role'] = $role;
            $_SESSION['registration_email'] = $email;
            $_SESSION['registration_password'] = password_hash($_POST['password'], PASSWORD_BCRYPT);
            
            // Store additional fields based on role
            if ($role === "dealer") {
                if (empty($_POST['phone']) || empty($_POST['company_name'])) {
                    throw new Exception("Phone and company name are required for dealers");
                }
                $_SESSION['registration_phone'] = $_POST['phone'];
                $_SESSION['registration_company'] = $_POST['company_name'];
            } elseif ($role === "customer") {
                if (empty($_POST['phone']) || empty($_POST['owner_company'])) {
                    throw new Exception("Phone and company selection are required for owners");
                }
                $_SESSION['registration_phone'] = $_POST['phone'];
                
                // Get dealer_code for selected company
                $selected_company = $_POST['owner_company'];
                $stmt = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE name = ?");
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("s", $selected_company);
                
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
                
                $result = $stmt->get_result();
                
                if ($result->num_rows !== 1) {
                    throw new Exception("Selected dealer company not found");
                }
                
                $row = $result->fetch_assoc();
                $_SESSION['dealer_code'] = $row['dealer_code'];
            }

            // Send OTP email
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
                throw new Exception("OTP could not be sent. Mailer Error: {$mail->ErrorInfo}");
            }

        } catch (Exception $e) {
            $password_error = $e->getMessage();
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
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("s", $abbr);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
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
        /* Your existing styles remain the same */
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
                <form method="POST" class="register-form">
                    <div class="form-group">
                        <label for="otp">Enter OTP sent to <?php echo htmlspecialchars($email_for_otp); ?></label>
                        <input type="text" id="otp" name="otp" required placeholder="6-digit OTP" maxlength="6" pattern="\d{6}" />
                        <?php if (isset($otp_error)): ?>
                            <div class="error-msg"><?= htmlspecialchars($otp_error) ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="verify_otp" class="btn-primary">Verify OTP</button>
                </form>
            <?php else: ?>
                <form method="POST" class="register-form" id="registrationForm">
                    <div class="form-group">
                        <label for="role">Register as:</label>
                        <select name="role" id="role" required>
                            <option value="customer" <?= (isset($_POST['role']) && $_POST['role'] === 'customer') ? 'selected' : '' ?>>Owner</option>
                            <option value="dealer" <?= (isset($_POST['role']) && $_POST['role'] === 'dealer') ? 'selected' : '' ?>>Dealer</option>
                        </select>
                    </div>
                                       
                    <div id="ownerFields" style="display:none;">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="text" id="phone" name="phone" placeholder="Enter phone number" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required />
                        </div>
                        <div class="form-group">
                            <label for="owner_company">Company Name</label>
                            <select name="owner_company" id="owner_company" required>
                                <option value="">Select a company</option>
                                <?php
                                try {
                                    $conn = getDBConnection();
                                    $sql = "SELECT name FROM dealer_data ORDER BY name ASC";
                                    $result = $conn->query($sql);
                                    
                                    if ($result && $result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) { 
                                ?>
                                            <option value="<?= htmlspecialchars($row['name']) ?>" 
                                                <?= (isset($_POST['owner_company']) && $_POST['owner_company'] === $row['name'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($row['name']) ?>
                                            </option>
                                <?php 
                                        }
                                    }
                                    $conn->close();
                                } catch (Exception $e) {
                                    // Silently fail - companies won't show in dropdown but error will appear when form is submitted
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div id="dealerFields" style="display:none;">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="text" id="phone" name="phone" placeholder="Enter phone number" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required />
                        </div>
                        <div class="form-group">
                            <label for="company_name">Company Name</label>
                            <input type="text" id="company_name" name="company_name" placeholder="Enter company name" value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>" required />
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Enter password" required />
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required />
                    </div>

                    <?php if (isset($password_error)): ?>
                        <div class="error-msg"><?= htmlspecialchars($password_error) ?></div>
                    <?php endif; ?>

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