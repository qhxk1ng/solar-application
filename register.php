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
    <title>Register</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f9f9f9;
            display: flex;
            justify-content: center;
            padding-top: 40px;
        }
        .form-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        input, select {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            font-size: 1rem;
            border-radius: 8px;
            border: 1px solid #ccc;
        }
        button {
            width: 100%;
            padding: 14px;
            background: #2196F3;
            color: white;
            border: none;
            font-size: 1rem;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<div class="form-container">
    <form method="POST">
        <h2>Register</h2>
        <label for="role">Register as:</label>
        <select name="role" id="role" onchange="toggleDealerFields()" required>
            <option value="customer">Owner</option>
            <option value="dealer">Dealer</option>
        </select>

        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>

        <div id="dealerFields" style="display:none;">
            <input type="text" name="phone" placeholder="Phone Number">
            <input type="text" name="company_name" placeholder="Company Name">
        </div>

        <button type="submit">Register</button>
    </form>
</div>

<script>
function toggleDealerFields() {
    const role = document.getElementById('role').value;
    document.getElementById('dealerFields').style.display = role === 'dealer' ? 'block' : 'none';
}
window.onload = toggleDealerFields;
</script>

</body>
</html>
