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