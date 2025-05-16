<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dealer Dashboard</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 0;
      padding: 0;
      background: #f8f9fa;
    }
    .header {
      position: relative;
      height: 20vh;
      background-image: url('solar.webp');
      background-size: cover;
      background-position: center;
    }
    .title {
      text-align: center;
      font-size: 1.4rem;
      font-weight: bold;
      margin: 1rem 0;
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
    .total-row {
      background-color: #dff0d8;
      font-weight: bold;
    }
    .back-button {
      display: flex;
      justify-content: center;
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
  </style>
</head>
<body>
  <div class="header"></div>
  <div id="dealerInfo" class="title">Loading Dealer Info...</div>
  <div class="title">Dealer Inverter Overview</div>

  <div style="overflow-x: auto;">
    <table id="dealerTable">
      <thead>
        <tr>
          <th>No</th>
          <th>Phone</th>
          <th>Password</th>
          <th># Inverters</th>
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

  <div class="back-button">
    <button onclick="history.back()">&larr; Back</button>
  </div>

  <script>
    let phoneMap = {};

    async function loadDealerData() {
      const urlParams = new URLSearchParams(window.location.search);
      const dealerCode = urlParams.get('appuser');
      if (!dealerCode) return;

      try {
        const dealerResponse = await fetch(`get_dealer_name.php?dealer_code=${dealerCode}`);
        const dealerResult = await dealerResponse.json();
        if (dealerResult.status === "success") {
          document.getElementById("dealerInfo").innerText =
            `Dealer Code: ${dealerCode} | Name: ${dealerResult.name}`;
        } else {
          document.getElementById("dealerInfo").innerText = `Dealer Code: ${dealerCode} | Name: Not Found`;
        }
      } catch (error) {
        document.getElementById("dealerInfo").innerText = `Dealer Code: ${dealerCode} | Name: Error fetching name`;
      }

      const response = await fetch(`http://www.indexsolar.co.in/get_customer_data.php?appuser=${dealerCode}`);
      const result = await response.json();
      if (result.status !== "success") return;

      const now = new Date();
      const tbody = document.querySelector("#dealerTable tbody");
      tbody.innerHTML = "";

      const stats = {
        count: 0,
        capacity: 0,
        today: 0,
        total: 0
      };

      phoneMap = {};
      let rowNo = 1;

      result.data.forEach(entry => {
        const phone = entry.Phone;
        if (!phoneMap[phone]) {
          phoneMap[phone] = {
            count: 0,
            entries: []
          };
        }
        phoneMap[phone].count++;
        phoneMap[phone].entries.push(entry);
      });

      for (const phone in phoneMap) {
        phoneMap[phone].entries.forEach((entry, index) => {
          const capacity = parseFloat(entry.model) || 0;
          const today = parseFloat(entry.Today) || 0;
          const total = parseFloat(entry.Total) || 0;
          const fault = parseInt(entry.Fault);

          const dataDate = new Date(entry.Date + 'T' + entry.Time);
          const diffMins = (now - dataDate) / 1000 / 60;
          const status = diffMins > 5 ? "Offline" : (fault !== 0 ? "Fault" : "Online");

          stats.count++;
          stats.capacity += capacity;
          stats.today += today;
          stats.total += total;

          const row = `
            <tr>
              <td>${rowNo++}</td>
              <td>${index === 0 ? `<a href="phone.php?phone=${phone}">${phone}</a>` : ''}</td>
              <td>${index === 0 ? entry.Apppass : ''}</td>
              <td>${index === 0 ? phoneMap[phone].count : ''}</td>
              <td><a href="settings.php?serial=${entry.Serial}&customer=${encodeURIComponent(entry.Customer)}">${entry.Serial}</a></td>
              <td>${entry.Customer}</td>
              <td>${entry.model}</td>
              <td>${capacity.toFixed(2)}</td>
              <td>${fault}</td>
              <td>${status}</td>
              <td>${today.toFixed(2)}</td>
              <td>${total.toFixed(2)}</td>
            </tr>
          `;
          tbody.insertAdjacentHTML("beforeend", row);
        });
      }

      const totalRow = `
        <tr class="total-row">
          <td>Total</td>
          <td>-</td>
          <td>-</td>
          <td>${stats.count}</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>${stats.capacity.toFixed(2)}</td>
          <td>-</td>
          <td>-</td>
          <td>${stats.today.toFixed(2)}</td>
          <td>${stats.total.toFixed(2)}</td>
        </tr>
      `;
      tbody.insertAdjacentHTML("beforeend", totalRow);
    }

    window.onload = loadDealerData;
  </script>
</body>
</html>
