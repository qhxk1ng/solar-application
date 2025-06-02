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
                $mail->Username   = 'index.verification@gmail.com';         // ⬅️ Your Gmail
                $mail->Password   = 'qdaq znig dlhw yvro';           // ⬅️ Your Gmail app password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port       = 587;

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
