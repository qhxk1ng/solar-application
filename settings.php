<?php
$serial = $_GET['serial'] ?? '';
$customer = $_GET['customer'] ?? '';
$updateMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['captcha']) && $_POST['captcha'] === '1234') {
    $mainslowcut = $_POST['mainslowcut'] ?? '';
    $mainshighcut = $_POST['mainshighcut'] ?? '';
    $flowcut = $_POST['flowcut'] ?? '';
    $fhighcut = $_POST['fhighcut'] ?? '';
    $restartdelay = $_POST['restartdelay'] ?? '';

    // Create HTML-formatted echo string
    $echoString = "<p>mainslowcut={$mainslowcut}</p>"
                . "<p>mainshighcut={$mainshighcut}</p>"
                . "<p>flowcut={$flowcut}</p>"
                . "<p>fhighcut={$fhighcut}</p>"
                . "<p>restartdelay={$restartdelay}</p>";

    $conn = new mysqli("awseb-e-6bakv6wtxs-stack-awsebrdsdatabase-9n0byfktbipu.cenucg2a8wsq.us-east-1.rds.amazonaws.com", "admin", "zeroday3259", "dbsolar");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $stmt = $conn->prepare("UPDATE customer_data 
                            SET mainslowcut=?, mainshighcut=?, flowcut=?, fhighcut=?, restartdelay=?, echo=? 
                            WHERE Serial=?");
    $stmt->bind_param("ddddsss", $mainslowcut, $mainshighcut, $flowcut, $fhighcut, $restartdelay, $echoString, $serial);
    
    if ($stmt->execute()) {
        $updateMessage = "Settings updated successfully.";
    } else {
        $updateMessage = "Update failed.";
    }

    $stmt->close();
    $conn->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inverter Settings</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 0;
      padding: 0;
      background: #f8f9fa;
    }
    .header {
      height: 20vh;
      background-image: url('solar.webp');
      background-size: cover;
      background-position: center;
    }
    .title {
      text-align: center;
      font-size: 1.4rem;
      font-weight: bold;
      margin: 1rem;
    }
    table {
      width: 80%;
      margin: 0 auto;
      border-collapse: collapse;
    }
    th, td {
      padding: 0.5rem;
      text-align: left;
    }
    th {
      background-color: #007bff;
      color: white;
    }
    td input {
      width: 100%;
      padding: 0.4rem;
      font-size: 1rem;
    }
    .form-row {
      margin: 1rem auto;
      width: 80%;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .form-row input {
      padding: 0.6rem;
      font-size: 1rem;
      width: 200px;
    }
    .form-row button {
      padding: 0.6rem 1.2rem;
      font-size: 1rem;
      background-color: #007bff;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
    }
    .back-button {
      text-align: center;
      margin: 2rem;
    }
    .back-button button {
      padding: 0.6rem 1.2rem;
      font-size: 1rem;
      border-radius: 8px;
      background-color: #007bff;
      color: white;
      border: none;
      cursor: pointer;
    }
    .message {
      text-align: center;
      color: green;
      font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="header"></div>
  <div class="title">Inverter Settings: <?php echo htmlspecialchars($serial); ?> - <?php echo htmlspecialchars($customer); ?></div>
  <?php if ($updateMessage): ?>
    <div class="message"><?php echo htmlspecialchars($updateMessage); ?></div>
  <?php endif; ?>

  <form method="POST">
    <table>
      <tr><th>Parameter</th><th>Value</th></tr>
      <tr><td>Mains Low Cut</td><td><input type="number" step="0.1" name="mainslowcut" id="mainslowcut"></td></tr>
      <tr><td>Mains High Cut</td><td><input type="number" step="0.1" name="mainshighcut" id="mainshighcut"></td></tr>
      <tr><td>Frequency Low Cut</td><td><input type="number" step="0.1" name="flowcut" id="flowcut"></td></tr>
      <tr><td>Frequency High Cut</td><td><input type="number" step="0.1" name="fhighcut" id="fhighcut"></td></tr>
      <tr><td>Restart Delay</td><td><input type="number" name="restartdelay" id="restartdelay"></td></tr>
    </table>

    <div class="form-row">
      <input type="text" name="captcha" id="captcha" placeholder="Enter 1234" required>
      <button type="submit">Update</button>
    </div>
  </form>

  <div class="back-button">
    <button onclick="history.back()">&larr; Back</button>
  </div>

  <script>
    async function loadSettings() {
      const serial = '<?php echo htmlspecialchars($serial); ?>';
      const response = await fetch(`http://www.indexsolar.co.in/get_customer_data.php?serial=${serial}`);
      const result = await response.json();
      if (result.status === 'success' && result.data.length > 0) {
        const d = result.data[0];
        document.getElementById('mainslowcut').value = d.mainslowcut;
        document.getElementById('mainshighcut').value = d.mainshighcut;
        document.getElementById('flowcut').value = d.flowcut;
        document.getElementById('fhighcut').value = d.fhighcut;
        document.getElementById('restartdelay').value = d.restartdelay;
      }
    }
    window.onload = loadSettings;
  </script>
</body>
</html>
