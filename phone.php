<?php
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$phone = isset($_GET['phone']) ? $_GET['phone'] : '';

$sql = "SELECT * FROM inverters WHERE phone='$phone'";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer Inverters</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
        th { background-color: #6c63ff; color: white; }
        a.button {
            display: inline-block; padding: 5px 10px;
            margin: 2px; border-radius: 6px;
            background: #6c63ff; color: white; text-decoration: none;
        }
        a.button:hover { background: #4b42c7; }
    </style>
</head>
<body>
    <h2>Customer Inverters</h2>

    <table>
        <tr>
            <th>Serial</th>
            <th>Customer</th>
            <th>Capacity (KW)</th>
            <th>Status</th>
            <th>Today (kWh)</th>
            <th>Total (kWh)</th>
            <th>Actions</th>
        </tr>
        <?php
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                // Status check logic (based on last update time)
                $status = "Offline";
                if (!empty($row['last_update'])) {
                    $last_update = strtotime($row['last_update']);
                    if ((time() - $last_update) < 300) { // 5 min = online
                        $status = "Online";
                    }
                }

                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['serial']) . "</td>";
                echo "<td>" . htmlspecialchars($row['customer']) . "</td>";
                echo "<td>" . htmlspecialchars($row['capacity']) . "</td>";
                echo "<td style='color:" . ($status == "Online" ? "green" : "red") . ";'>" . $status . "</td>";
                echo "<td>" . htmlspecialchars($row['todaykwh']) . "</td>";
                echo "<td>" . htmlspecialchars($row['totalkwh']) . "</td>";
                echo "<td>
                        <a class='button' href='dashboard.php?serial=" . urlencode($row['serial']) . "'>Graph</a>
                        <a class='button' href='write_toinverter.php?serial=" . urlencode($row['serial']) . "&customer=" . urlencode($row['customer']) . "'>Settings</a>
                      </td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='7'>No inverters found.</td></tr>";
        }
        ?>
    </table>
</body>
</html>

<?php $conn->close(); ?>
