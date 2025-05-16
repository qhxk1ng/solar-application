<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Phone Inverter Details</title>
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
    table {
      width: 100%;
      border-collapse: collapse;
      margin: 1rem;
    }
    th, td {
      border: 1px solid #ccc;
      padding: 0.5rem;
      text-align: center;
    }
    th {
      background-color: #007bff;
      color: white;
    }
    .title {
      text-align: center;
      font-size: 1.4rem;
      margin: 1rem;
    }
    .back {
      text-align: center;
      margin: 1rem;
    }
    .back button {
      padding: 0.5rem 1rem;
      background-color: #007bff;
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 1rem;
      cursor: pointer;
    }
    .total-row {
      background-color: #dff0d8;
      font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="header"></div>
  <div id="phoneHeading" class="title">Inverters Under This Phone</div>
  <div style="overflow-x: auto;">
    <table id="phoneTable">
      <thead>
        <tr>
          <th>No</th>
          <th>Serial</th>
          <th>Customer</th>
          <th>Model</th>
          <th>Installed Capacity (KW)</th>
          <th>Fault</th>
          <th>Status</th>
          <th>Today's Production (kWh)</th>
          <th>Total Production (kWh)</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>

  <div class="back">
    <button onclick="history.back()">← Back</button>
  </div>

  <script>
    async function loadPhoneData() {
      const urlParams = new URLSearchParams(window.location.search);
      const phone = urlParams.get('phone');
      if (!phone) return;

      // 🔹 Set phone number in heading
      document.getElementById('phoneHeading').innerText = `Inverters Under Phone: ${phone}`;

      const response = await fetch(`http://www.indexsolar.co.in/get_customer_data.php?phone=${phone}`);
      const result = await response.json();
      if (result.status !== 'success') return;

      const now = new Date();
      const tbody = document.querySelector('#phoneTable tbody');
      tbody.innerHTML = '';

      let totalCapacity = 0, totalToday = 0, totalTotal = 0;
      let rowNum = 1;

      result.data.forEach(entry => {
        const cap = parseFloat(entry.model) || 0;
        const today = parseFloat(entry.Today) || 0;
        const total = parseFloat(entry.Total) || 0;
        const fault = parseInt(entry.Fault);

        const dataDate = new Date(entry.Date + 'T' + entry.Time);
        const diffMins = (now - dataDate) / 1000 / 60;
        const status = diffMins > 5 ? 'Offline' : (fault !== 0 ? 'Fault' : 'Online');

        totalCapacity += cap;
        totalToday += today;
        totalTotal += total;

        const row = `
          <tr>
            <td>${rowNum++}</td>
            <td><a href='set_session.php?serial=${entry.Serial}&username=${encodeURIComponent(entry.Customer)}'>${entry.Serial}</a></td>
            <td>${entry.Customer}</td>
            <td>${entry.model}</td>
            <td>${cap.toFixed(2)}</td>
            <td>${fault}</td>
            <td>${status}</td>
            <td>${today.toFixed(2)}</td>
            <td>${total.toFixed(2)}</td>
          </tr>
        `;
        tbody.insertAdjacentHTML('beforeend', row);
      });

      const totalRow = `
        <tr class="total-row">
          <td>Total</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>${totalCapacity.toFixed(2)}</td>
          <td>-</td>
          <td>-</td>
          <td>${totalToday.toFixed(2)}</td>
          <td>${totalTotal.toFixed(2)}</td>
        </tr>
      `;
      tbody.insertAdjacentHTML('beforeend', totalRow);
    }

    window.onload = loadPhoneData;
  </script>
</body>
</html>
