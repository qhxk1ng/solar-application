<?php
session_start();
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $phone = $_POST['username'];
    $password = $_POST['password'];

    // Manufacturer login
    if ($phone === "9349299199" && $password === "!stm_solar_production!") {
        $_SESSION['username'] = $phone;
        $_SESSION['role'] = "manufacturer";
        header("Location: manufacturer.php");
        exit();
    }

    // Connect to DB
   // Connect to AWS RDS
     $conn = new mysqli(
    "awseb-e-6bakv6wtxs-stack-awsebrdsdatabase-9n0byfktbipu.cenucg2a8wsq.us-east-1.rds.amazonaws.com", // RDS endpoint
    "admin",           // RDS username
    "zeroday3259",     // RDS password
    "dbsolar"          // Database name
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Sanitize
    $username = $conn->real_escape_string($phone);
    $password = $conn->real_escape_string($password);

    // Check dealer login (from dealer_data)
    $sql = "SELECT * FROM dealer_data WHERE phone='$username' AND password='$password'";
    $result = $conn->query($sql);
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'dealer';
        header("Location: dealer.php?appuser=" . urlencode($row['dealer_code']));
        exit();
    }
    
    // Customer login from JSON
    $url = "http://www.indexsolar.co.in/get_customer_data.php?phone=" . urlencode($phone);
    $json = @file_get_contents($url);

    if ($json !== false) {
        $data = json_decode($json, true);
        if ($data['status'] === 'success' && isset($data['data']) && count($data['data']) > 0) {
            $firstEntry = $data['data'][0];
            if ($firstEntry['Phone'] === $phone && $firstEntry['Apppass'] === $password) {
                $_SESSION['username'] = $firstEntry['Customer'];
                $_SESSION['role'] = "customer";
                header("Location: phone.php?phone=" . urlencode($phone));
                exit();
            }
        }
    }

    $error = "Invalid login. Please try again.";
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Solar Login</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: #f2f2f2;
            color: #333;
        }

        .top-image {
            height: 20vh;
            width: 100%;
            object-fit: cover;
        }

        .container {
            padding: 20px;
            display: flex;
            justify-content: center;
        }

        .login-box {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        input[type="text"], input[type="password"] {
            width: 75%;
            padding: 12px;
            margin: 12px 0;
            font-size: 1rem;
            border: 1px solid #ccc;
            border-radius: 8px;
        }

        .btn {
            width: 75%;
            background: #2196F3;
            color: white;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 10px;
        }

        .error {
            color: red;
            font-size: 0.9rem;
            margin-top: 10px;
        }

        @media (max-width: 600px) {
            input[type="text"], input[type="password"], .btn {
                font-size: 1rem;
            }

            .container {
                padding: 10px;
            }
        }
    </style>
</head>
<body>

    <img src="solar.webp" class="top-image" alt="Solar">

    <div class="container">
        <form method="POST" class="login-box">
            <input type="text" name="username" placeholder="Mobile Number" required pattern="[0-9]{10}">
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" class="btn">Login</button>

            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
        </form>
    </div>

</body>
</html>
