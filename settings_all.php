<?php
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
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
        $sql = "UPDATE customer_data SET $setClause WHERE Serial='$escapedSerial'";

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
    <input type="text" id="searchPhone" placeholder="Enter Phone">
    <input type="text" id="searchSerial" placeholder="Enter Serial">
    <button onclick="searchUser()">Search</button>

    <div id="result"></div>

    <div class="back-button">
      <button onclick="window.location.href='manufacturer.php'">🔙 Back</button>
    </div>
  </div>

  <script>
    let originalData = {};

    async function searchUser() {
      const phone = document.getElementById("searchPhone").value.trim();
      const serial = document.getElementById("searchSerial").value.trim();

const url = new URL("https://indexinformatics.in/get_customer_data.php");
if (phone) url.searchParams.append("phone", phone);
if (serial) url.searchParams.append("serial", serial);

const response = await fetch(url.toString());
      const result = await response.json();

      const match = result.data.find(item =>
        (phone && item.Phone && item.Phone.includes(phone)) ||
        (serial && item.Serial && item.Serial.includes(serial))
      );

      const container = document.getElementById("result");
      container.innerHTML = "";

      if (!match) {
        container.innerHTML = "<p>No match found</p>";
        return;
      }

      originalData = match;
      const isEditable = (match.echo === null || match.echo === "");

      let html = "<table><tbody>";
      for (const [key, val] of Object.entries(match)) {
        if (key.toLowerCase() === "echo") continue;

        html += "<tr><td>" + key + "</td><td>";
        if (isEditable) {
          html += `<input id="edit_${key}" value="${val}">`;
          
        } else {
          html += `${val}`;
        }
        html += "</td></tr>";
      }
      html += "</tbody></table>";

      if (isEditable) {
        html += `
          <input type="text" id="captcha" placeholder="Enter captcha 1234">
          <button onclick="submitUpdate()">Update</button>
        `;
      } else {
        html += `<p style="color:red;">Editing not allowed. Try it after some time.</p>`;
      }

      html += `<div id="output"></div>`;
      container.innerHTML = html;
    }

    async function submitUpdate() {
      const captcha = document.getElementById("captcha").value;
      if (captcha !== "1234") {
        alert("Invalid captcha");
        return;
      }

      const changes = [];
      const fieldUpdates = {};

      for (const key in originalData) {
        if (key.toLowerCase() === "echo") continue;
        const input = document.getElementById(`edit_${key}`);
        if (input && input.value !== originalData[key]) {
          changes.push(`<p>${key.toLowerCase()}=${input.value}</p>`);
          fieldUpdates[key] = input.value;
        }
      }

      if (changes.length > 5) {
        alert("Only 5 changes allowed.");
        return;
      }

      const echoString = changes.join("");
      const response = await fetch("settings_all.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          serial: originalData.Serial,
          echo: echoString,
          fields: fieldUpdates
        })
      });

      const text = await response.text();
      document.getElementById("result").innerHTML = `<h4>${text}</h4>`;
    }
  </script>
</body>
</html>
