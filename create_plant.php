<?php
require_once __DIR__ . '/db_config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['username'])) {
    header("Location: login_new.php");
    exit();
}

$error_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = getDbConnection();

    $email        = $_SESSION['username'];
    $plant_name   = strip_tags(trim((string)($_POST['plant_name'] ?? '')));
    $address      = strip_tags(trim((string)($_POST['address'] ?? '')));
    $city         = strip_tags(trim((string)($_POST['city'] ?? '')));
    $district     = strip_tags(trim((string)($_POST['district'] ?? '')));
    $postal_code  = strip_tags(trim((string)($_POST['postal_code'] ?? '')));
    $country      = strip_tags(trim((string)($_POST['country'] ?? '')));
    $timezone     = strip_tags(trim((string)($_POST['timezone'] ?? '')));
    $company_code = strip_tags(trim((string)($_POST['company_code'] ?? '')));

    $stmt = $conn->prepare("INSERT INTO customer_data (Customer, Addrl1, City, District, PIN, State, Email, Appuser) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssssssss", $plant_name, $address, $city, $district, $postal_code, $country, $email, $company_code);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: phone.php?phone=" . urlencode($email));
            exit();
        } else {
            error_log("Failed to create plant: " . $stmt->error);
            $error_msg = "Error creating plant. Please try again.";
            $stmt->close();
        }
    } else {
        $error_msg = "Database error. Please try again later.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create New Plant</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #eef1f4;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }

        .form-box {
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
            width: 90%;
            max-width: 500px;
        }

        .form-box h2 {
            text-align: center;
            margin-bottom: 1rem;
            color: #333;
        }

        .form-box input, .form-box select {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            font-size: 1rem;
            border: 1px solid #ccc;
            border-radius: 8px;
        }

        .form-box button {
            width: 100%;
            padding: 14px;
            background-color: #4CAF50;
            color: white;
            font-size: 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 10px;
        }

        .form-box button:hover {
            background-color: #45a049;
        }

        label {
            font-weight: bold;
            display: block;
            margin-top: 10px;
            color: #444;
        }
    </style>
</head>
<body>

<div class="form-box">
    <h2>Create a New Plant</h2>
    <form method="POST">
        <label>Plant Name</label>
        <input type="text" name="plant_name" placeholder="Enter plant name" required>

        <label>Address</label>
        <input type="text" name="address" placeholder="Enter address" required>

        <label>City</label>
        <input type="text" name="city" placeholder="Enter city" required>

        <label>District</label>
        <input type="text" name="district" placeholder="Enter district" required>

        <label>Postal Code</label>
        <input type="text" name="postal_code" placeholder="Enter postal code" required>

        <label>Country / Region</label>
        <input type="text" name="country" placeholder="Enter country" required>

        <label>Time Zone</label>
        <select name="timezone" required>
            <option value="">Select Time Zone</option>
            <option value="Asia/Kolkata">Asia/Kolkata (IST)</option>
            <option value="Asia/Dubai">Asia/Dubai (GST)</option>
            <option value="Asia/Bangkok">Asia/Bangkok</option>
            <option value="Asia/Singapore">Asia/Singapore</option>
            <option value="Europe/Berlin">Europe/Berlin</option>
            <option value="Europe/London">Europe/London</option>
            <option value="America/New_York">America/New_York (EST)</option>
            <option value="America/Los_Angeles">America/Los_Angeles (PST)</option>
            <option value="Australia/Sydney">Australia/Sydney</option>
        </select>

        <label>Company Code</label>
        <input type="text" name="company_code" placeholder="Enter dealer's company code" required>

        <button type="submit">Create Plant</button>
    </form>
</div>

</body>
</html>
