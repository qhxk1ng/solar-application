<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli(
        "database-1.cenucg2a8wsq.us-east-1.rds.amazonaws.com",
        "admin",
        "zeroday3259",
        "dbsolar"
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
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

    $role = $_POST['role']; // 'customer' or 'dealer'
    $email = $conn->real_escape_string($_POST['email']);
    $username = $email;
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    if ($role === "dealer") {
        $phone = $conn->real_escape_string($_POST['phone']);
        $company = $conn->real_escape_string($_POST['company_name']);

        // Check if company already exists
        $check = $conn->prepare("SELECT dealer_code FROM dealer_data WHERE name = ?");
        $check->bind_param("s", $company);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            die("Company name already exists. Please choose another.");
        }

        // Generate dealer code and insert into dealer_data
        $dealerCode = generateDealerCode($company, $conn);
        $stmt = $conn->prepare("INSERT INTO dealer_data (dealer_code, phone, name, password, email) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $dealerCode, $phone, $company, $password, $email);
        if (!$stmt->execute()) {
            echo "Error: " . $stmt->error;
            exit;
        }

        $dealer_id = $conn->insert_id;

        // Insert into users
        $userStmt = $conn->prepare("INSERT INTO users (username, password, email, role, dealer_id) VALUES (?, ?, ?, ?, ?)");
        $userStmt->bind_param("ssssi", $username, $password, $email, $role, $dealer_id);
        if (!$userStmt->execute()) {
            echo "Error: " . $userStmt->error;
            exit;
        }
    } else {
        // For customers/owners
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $password, $email, $role);
        if (!$stmt->execute()) {
            echo "Error: " . $stmt->error;
            exit;
        }
    }

    echo "<script>alert('Registration successful!'); window.location.href='login_new.php';</script>";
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
            color: #E53E3E;
            font-size: 14px;
            margin-top: -10px;
            text-align: left;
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
                <h1>Create Your Account</h1>
                <p>Join our solar monitoring system</p>
            </div>
            
            <div class="progress-bar">
                <div class="progress-step active">1</div>
                <div class="progress-step">2</div>
                <div class="progress-step">3</div>
            </div>
            
            <form method="POST" class="register-form">
                <div class="form-group">
                    <label for="role">Account Type</label>
                    <select name="role" id="role" onchange="toggleDealerFields()" required>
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
            
            <div class="login-link">
                Already have an account? <a href="login_new.php">Sign in</a>
            </div>
        </div>
    </div>

    <script>
    function toggleDealerFields() {
        const role = document.getElementById('role').value;
        document.getElementById('dealerFields').style.display = role === 'dealer' ? 'block' : 'none';
        
        // Update progress steps based on form state
        const progressSteps = document.querySelectorAll('.progress-step');
        if (role === 'dealer') {
            progressSteps[0].classList.add('completed');
            progressSteps[1].classList.add('active');
            progressSteps[2].classList.remove('active');
        } else {
            progressSteps[0].classList.add('completed');
            progressSteps[1].classList.remove('active');
            progressSteps[2].classList.remove('active');
        }
    }
    
    // Initialize form state
    window.onload = function() {
        toggleDealerFields();
    };
    </script>
</body>
</html>