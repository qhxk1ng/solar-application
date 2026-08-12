<?php
$servername = "192.168.1.10";
$username = "admin";
$password = "zeroday3259";
$dbname = "dbsolar";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = json_decode(file_get_contents("php://input"), true);
    $serial = $input["serial"] ?? "";
    $echo = $input["echo"] ?? "";
    $fields = $input["fields"] ?? [];

    if ($serial && $echo && is_array($fields)) {
        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) {
            http_response_code(500);
            echo "DB connection failed.";
            exit();
        }

        $setClauses = [];
        foreach ($fields as $key => $value) {
            $escapedKey = $conn->real_escape_string($key);
            $escapedVal = $conn->real_escape_string($value);
            $setClauses[] = "`$escapedKey`='$escapedVal'";
        }

        $escapedEcho = $conn->real_escape_string($echo);
        $setClauses[] = "`echo`='$escapedEcho'";

        $setClause = implode(", ", $setClauses);
        $escapedSerial = $conn->real_escape_string($serial);
        $sql = "UPDATE inverter_data_now SET $setClause WHERE serial='$escapedSerial'";

        if ($conn->query($sql) === TRUE) {
            echo "Updated successfully.";
        } else {
            echo "Update failed: " . $conn->error;
        }

        $conn->close();
        exit();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>User Profile Editor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f8f9fa;
      margin: 0;
      padding: 0;
    }
    .header {
      height: 20vh;
      background-image: url('solar.webp');
      background-size: cover;
      background-position: center;
    }
    .title {
      font-size: 1.4rem;
      font-weight: bold;
      text-align: center;
      margin: 1rem 0;
    }
    .container {
      max-width: 800px;
      margin: auto;
      background: white;
      padding: 1rem;
      border-radius: 8px;
    }
    input, button {
      width: 100%;
      padding: 0.5rem;
      margin: 0.5rem 0;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 1rem;
    }
    td, th {
      border: 1px solid #ccc;
      padding: 0.5rem;
    }
    .back-button {
      text-align: center;
      margin: 1rem 0;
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
    
    input[type="text"], input[type="number"] {
      width: 95%;
      max-width: 300px;
      box-sizing: border-box;
    }
    
    td input {
      width: 95%;
      max-width: 250px;
      box-sizing: border-box;
    }

  </style>
</head>
<body>
  <div class="header"></div>
  <div class="title">User Profile Editor</div>

  <div class="container">
    <div style="margin-bottom:1rem;">
      <label style="display:block;margin-bottom:0.5rem;font-weight:600;">Search by Phone Number</label>
      <input type="text" id="searchPhone" placeholder="Enter phone number (e.g., 9876543210)" style="margin:0;">
    </div>
    
    <div style="margin-bottom:1rem;">
      <label style="display:block;margin-bottom:0.5rem;font-weight:600;">Or Search by Serial Number</label>
      <input type="text" id="searchSerial" placeholder="Enter serial number" style="margin:0;">
    </div>
    
    <button onclick="searchUser()" style="width:auto;padding:10px 24px;background:#007bff;color:white;border:none;border-radius:6px;font-weight:600;cursor:pointer;">🔍 Search Customer</button>

    <div id="result" style="margin-top:2rem;"></div>

    <div class="back-button">
      <button onclick="window.location.href='manufacturer.php'">🔙 Back</button>
    </div>
  </div>

  <script>
    let originalData = {};

    async function searchUser() {
      const phone = document.getElementById("searchPhone").value.trim();
      const serial = document.getElementById("searchSerial").value.trim();
      const resultDiv = document.getElementById("result");

      if (!phone && !serial) {
        resultDiv.innerHTML = "<p style='color:red;'>⚠ Please enter phone number or serial number</p>";
        return;
      }

      // Show loading state
      resultDiv.innerHTML = `
        <div style='text-align:center;padding:2rem;'>
          <div style='font-size:2rem;'>⏳</div>
          <p style='color:#666;margin-top:1rem;'>Searching for customer data...</p>
        </div>`;

      // Normalize phone number (remove non-digits)
      const normalizePhone = (p) => String(p || '').replace(/\D/g, '');
      const normalizedSearchPhone = normalizePhone(phone);

      try {
        let match = null;

        // Search by serial first (most specific)
        if (serial) {
          const serialUrl = `https://indexinformatics.in/get_customer_data.php?serial=${encodeURIComponent(serial)}`;
          const serialResponse = await fetch(serialUrl);
          const serialResult = await serialResponse.json();
          
          if (serialResult && serialResult.status === 'success' && serialResult.data && serialResult.data.length > 0) {
            // Find exact or partial match
            match = serialResult.data.find(item => {
              const itemSerial = (item.serial || item.Serial || '').toLowerCase();
              return itemSerial === serial.toLowerCase() || itemSerial.includes(serial.toLowerCase());
            }) || serialResult.data[0];
          }
        }

        // Search by phone if no serial match
        if (!match && normalizedSearchPhone) {
          const phoneUrl = `https://indexinformatics.in/get_customer_data.php?phone=${encodeURIComponent(phone)}`;
          const phoneResponse = await fetch(phoneUrl);
          const phoneResult = await phoneResponse.json();
          
          if (phoneResult && phoneResult.status === 'success' && phoneResult.data && phoneResult.data.length > 0) {
            // Find match with normalized phone comparison
            match = phoneResult.data.find(item => {
              const itemPhone = normalizePhone(item.phone || item.Phone || '');
              const searchLast10 = normalizedSearchPhone.slice(-10);
              const itemLast10 = itemPhone.slice(-10);
              return searchLast10 && itemLast10 && searchLast10 === itemLast10;
            }) || phoneResult.data[0];
          }
        }

        if (!match) {
          document.getElementById("result").innerHTML = "<p style='color:red;'>No matching records found. Try searching with full phone number or exact serial number.</p>";
          return;
        }

        const container = document.getElementById("result");
        container.innerHTML = "";

        originalData = match;
        const isEditable = (match.echo === null || match.echo === "" || match.echo === undefined);

        let html = "<h3 style='margin:1rem 0;'>Customer Details</h3>";
        html += `<p style='font-size:14px;color:#666;margin-bottom:1rem;'>Serial: <strong>${match.serial || match.Serial || 'N/A'}</strong></p>`;
        html += "<table><tbody>";
        
        // Define editable fields
        const editableFields = ['phone', 'password', 'apppass'];
        
        for (const [key, val] of Object.entries(match)) {
          if (key.toLowerCase() === "echo") continue;

          let displayVal = val !== null && val !== undefined ? String(val) : '';
          const isPassField = key.toLowerCase() === 'password' || key.toLowerCase() === 'apppass';
          const isHashed = isPassField && (displayVal.startsWith('$2y$') || displayVal.startsWith('$2a$'));
          const isFieldEditable = editableFields.some(f => key.toLowerCase() === f);

          html += "<tr><td><strong>" + key + "</strong></td><td>";
          
          if (isPassField) {
            html += `<input type="password" id="edit_${key}" placeholder="${isHashed ? 'Leave blank to keep current password' : 'Enter password'}" style="width:100%;padding:6px;border:1px solid #007bff;" ${isEditable ? '' : 'readonly'}>`;
          } else if (isEditable && isFieldEditable) {
            html += `<input id="edit_${key}" value="${displayVal}" style="width:100%;padding:6px;border:1px solid #007bff;">`;
          } else {
            html += `<input id="edit_${key}" value="${displayVal}" style="width:100%;padding:6px;" readonly>`;
          }
          html += "</td></tr>";
        }
        html += "</tbody></table>";

        html += `
          <div style="margin-top:1.5rem;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <input type="text" id="captcha" placeholder="Enter captcha 1234" style="padding:8px;border:1px solid #ccc;width:180px;margin:0;">
            ${isEditable ? '<button onclick="submitUpdate()" style="padding:8px 20px;background:#007bff;color:white;border:none;border-radius:6px;font-weight:bold;cursor:pointer;">Update Profile</button>' : ''}
            <button onclick="deleteCustomerAccount()" style="padding:8px 20px;background:#dc3545;color:white;border:none;border-radius:6px;font-weight:bold;cursor:pointer;">🗑 Delete Account</button>
          </div>
        `;

        if (!isEditable) {
          html += `<p style="color:orange;margin-top:0.5rem;font-size:12px;">⚠ Note: Device is currently syncing echo settings. Profile update is locked, but full account deletion is available.</p>`;
        }

        html += `<div id="output" style="margin-top:1rem;"></div>`;
        container.innerHTML = html;

      } catch (error) {
        console.error('Search error:', error);
        document.getElementById("result").innerHTML = "<p style='color:red;'>Error searching for customer data</p>";
      }
    }

    async function deleteCustomerAccount() {
      const captcha = document.getElementById("captcha");
      if (!captcha || captcha.value !== "1234") {
        alert("Invalid captcha. Please enter 1234 to confirm account deletion.");
        return;
      }

      const phone = originalData.phone || originalData.Phone || '';
      const serial = originalData.serial || originalData.Serial || '';

      const confirmDelete = confirm(`Are you sure you want to COMPLETELY DELETE customer account (Phone: ${phone}, Serial: ${serial})?\n\nThis will permanently erase the user account, inverters, and all telemetry graph data from MySQL.`);
      if (!confirmDelete) return;

      const outputDiv = document.getElementById("output");
      if (outputDiv) outputDiv.innerHTML = `<p style='color:#dc3545;'>⏳ Deleting customer account and purging data...</p>`;

      try {
        const response = await fetch("delete_account.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ type: 'customer', phone, serial })
        });

        const data = await response.json();
        if (data.status === 'success') {
          alert("✓ Customer account and telemetry completely deleted.");
          document.getElementById("searchPhone").value = "";
          document.getElementById("searchSerial").value = "";
          document.getElementById("result").innerHTML = "<p style='color:green;'>Customer account completely purged. You can search another record.</p>";
        } else {
          alert("Error: " + (data.message || "Failed to delete account"));
        }
      } catch (error) {
        console.error("Delete error:", error);
        alert("Error connecting to server to delete account.");
      }
    }

    async function submitUpdate() {
      const captcha = document.getElementById("captcha");
      if (!captcha || captcha.value !== "1234") {
        alert("Invalid captcha. Please enter 1234");
        return;
      }

      const changes = [];
      const fieldUpdates = {};
      const editableFields = ['phone', 'password', 'apppass'];

      for (const key in originalData) {
        if (key.toLowerCase() === "echo") continue;
        const input = document.getElementById(`edit_${key}`);
        if (input && input.value !== String(originalData[key] || '')) {
          // Only allow changes to editable fields
          if (editableFields.some(f => key.toLowerCase() === f)) {
            changes.push(`<p>${key}=${input.value}</p>`);
            fieldUpdates[key] = input.value;
          }
        }
      }

      if (Object.keys(fieldUpdates).length === 0) {
        alert("No changes detected in Phone, Password, or Apppass fields.");
        return;
      }

      if (changes.length > 5) {
        alert("Only 5 changes allowed at a time.");
        return;
      }

      const serial = originalData.serial || originalData.Serial;
      if (!serial) {
        alert("Serial number not found in record.");
        return;
      }

      const echoString = changes.join("");
      
      // Show loading
      const outputDiv = document.getElementById("output");
      if (outputDiv) outputDiv.innerHTML = `<p style='color:#007bff;'>⏳ Updating record...</p>`;
      
      try {
        const response = await fetch("settings_all.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            serial: serial,
            echo: echoString,
            fields: fieldUpdates
          })
        });

        const text = await response.text();
        console.log("Server response:", text);
        
        if (text.includes('success')) {
          if (outputDiv) {
            outputDiv.innerHTML = `
              <div style='background:#d4edda;border:1px solid #c3e6cb;padding:12px;border-radius:6px;color:#155724;'>
                <strong>✓ Success!</strong><br>
                ${text}<br>
                Changes will be sent to the device on next sync (usually within 5 minutes).
              </div>`;
          }
          // Clear the search inputs after successful update
          setTimeout(() => {
            document.getElementById("searchPhone").value = "";
            document.getElementById("searchSerial").value = "";
            document.getElementById("result").innerHTML = "<p style='color:green;'>Update completed successfully. You can search for another customer.</p>";
          }, 3000);
        } else {
          if (outputDiv) {
            outputDiv.innerHTML = `
              <div style='background:#f8d7da;border:1px solid #f5c6cb;padding:12px;border-radius:6px;color:#721c24;'>
                <strong>⚠ Error</strong><br>
                ${text}
              </div>`;
          }
        }
      } catch (error) {
        console.error('Update error:', error);
        if (outputDiv) {
          outputDiv.innerHTML = `
            <div style='background:#f8d7da;border:1px solid #f5c6cb;padding:12px;border-radius:6px;color:#721c24;'>
              <strong>⚠ Network Error</strong><br>
              Failed to connect to server. Please check your connection and try again.
            </div>`;
        }
      }
    }
  </script>
</body>
</html>
