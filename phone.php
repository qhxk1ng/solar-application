<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Phone Inverter Details</title>
  <style>
    :root {
      --primary-color: #6C63FF;
      --text-color: #2D3748;
      --light-gray: #F7FAFC;
      --gray: #E2E8F0;
      --dark-gray: #718096;
      --offline-color: #E53E3E;
      --online-color: #38A169;
      --fault-color: #DD6B20;
    }
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
    }
    
    body {
      background-color: var(--light-gray);
      color: var(--text-color);
      min-height: 100vh;
    }
    
    .container {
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
    
    .content-section {
      flex: 1;
      padding: 40px;
    }
    
    .header {
      margin-bottom: 32px;
      text-align: center;
    }
    
    .header h1 {
      font-size: 24px;
      font-weight: 700;
      color: var(--primary-color);
      margin-bottom: 8px;
    }
    
    .header p {
      color: var(--dark-gray);
      font-size: 16px;
    }
    
    .table-container {
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      overflow: hidden;
      margin-bottom: 24px;
    }
    
    table {
      width: 100%;
      border-collapse: collapse;
    }
    
    th {
      background-color: var(--primary-color);
      color: white;
      padding: 12px 16px;
      text-align: left;
      font-weight: 600;
    }
    
    td {
      padding: 12px 16px;
      border-bottom: 1px solid var(--gray);
    }
    
    tr:last-child td {
      border-bottom: none;
    }
    
    .status-online {
      color: var(--online-color);
      font-weight: 600;
    }
    
    .status-offline {
      color: var(--offline-color);
      font-weight: 600;
    }
    
    .status-fault {
      color: var(--fault-color);
      font-weight: 600;
    }
    
    .total-row {
      background-color: rgba(108, 99, 255, 0.1);
      font-weight: 600;
    }
    
    .back-btn {
      display: inline-block;
      padding: 12px 24px;
      background-color: var(--primary-color);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.2s;
      text-decoration: none;
    }
    
    .back-btn:hover {
      background-color: #5a52e0;
    }
    
    .back-container {
      text-align: center;
      margin-top: 24px;
    }
    
    a {
      color: var(--primary-color);
      text-decoration: none;
      transition: color 0.2s;
    }
    
    a:hover {
      color: #5a52e0;
      text-decoration: underline;
    }
    
    @media (min-width: 768px) {
      .image-section {
        display: block;
      }
    }
    
    @media (max-width: 768px) {
      .content-section {
        padding: 24px;
      }
      
      th, td {
        padding: 8px 12px;
        font-size: 14px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="image-section"></div>
    
    <div class="content-section">
      <div class="header">
        <h1>Inverter Details</h1>
        <p id="phoneHeading">Loading data...</p>
      </div>
      
      <div class="table-container">
        <table id="phoneTable">
          <thead>
            <tr>
              <th>No</th>
              <th>Serial</th>
              <th>Customer</th>
              <th>Model</th>
              <th>Capacity (KW)</th>
              <th>Fault</th>
              <th>Status</th>
              <th>Today (kWh)</th>
              <th>Total (kWh)</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
      
      <div class="back-container">
        <button class="back-btn" onclick="history.back()">Back</button>
      </div>
    </div>
  </div>

  <script>
    async function loadPhoneData() {
      const urlParams = new URLSearchParams(window.location.search);
      const phone = urlParams.get('phone');
      if (!phone) return;

      // Set phone number in heading
      document.getElementById('phoneHeading').innerText = `Phone: ${phone}`;

      const response = await fetch(`http://34.195.239.143/get_customer_data.php?phone=${phone}`);
      const result = await response.json();
      if (result.status !== 'success') {
        document.getElementById('phoneHeading').innerText = `No data found for phone: ${phone}`;
        return;
      }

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
        let status, statusClass;
        
        if (diffMins > 5) {
          status = 'Offline';
          statusClass = 'status-offline';
        } else if (fault !== 0) {
          status = 'Fault';
          statusClass = 'status-fault';
        } else {
          status = 'Online';
          statusClass = 'status-online';
        }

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
            <td class="${statusClass}">${status}</td>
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