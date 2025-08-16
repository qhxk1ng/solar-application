<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dealer Dashboard</title>
  <style>
    :root {
      --primary-color: #6C63FF;
      --primary-light: rgba(108, 99, 255, 0.1);
      --text-color: #2D3748;
      --light-gray: #F7FAFC;
      --gray: #E2E8F0;
      --dark-gray: #718096;
      --online-color: #38A169;
      --offline-color: #E53E3E;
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
      padding: 20px;
    }
    
    .dashboard-container {
      max-width: 1200px;
      margin: 0 auto;
    }
    
    .header {
      background: var(--primary-color);
      color: white;
      padding: 24px;
      border-radius: 12px;
      margin-bottom: 24px;
      text-align: center;
      position: relative;
    }
    
    .header h1 {
      font-size: 24px;
      font-weight: 700;
      margin-bottom: 8px;
    }
    
    .header p {
      font-size: 16px;
      opacity: 0.9;
    }
    
    .dealer-info {
      background: white;
      border-radius: 12px;
      padding: 16px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      margin-bottom: 24px;
      text-align: center;
      font-size: 1.1rem;
      font-weight: 500;
    }
    
    .table-container {
      background: white;
      border-radius: 12px;
      padding: 24px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      margin-bottom: 24px;
      overflow-x: auto;
    }
    
    table {
      width: 100%;
      border-collapse: collapse;
    }
    
    th {
      background-color: var(--primary-color);
      color: white;
      padding: 12px;
      text-align: left;
    }
    
    td {
      padding: 12px;
      border-bottom: 1px solid var(--gray);
      vertical-align: middle;
    }
    
    tr:last-child td {
      border-bottom: none;
    }
    
    .total-row {
      background-color: var(--primary-light);
      font-weight: 600;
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
    
    .link {
      color: var(--primary-color);
      text-decoration: none;
      font-weight: 500;
    }
    
    .link:hover {
      text-decoration: underline;
    }
    
    .btn {
      display: inline-block;
      padding: 10px 16px;
      background-color: var(--primary-color);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 0.95rem;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.2s;
      text-decoration: none;
    }
    
    .btn:hover {
      background-color: #5a52e0;
    }
    
    .btn-secondary {
      background-color: #edf2f7;
      color: #2D3748;
    }
    
    .btn-container {
      text-align: center;
      margin-top: 24px;
      display: flex;
      gap: 12px;
      justify-content: center;
      flex-wrap: wrap;
    }

    .action-cell {
      min-width: 140px;
    }
    
    @media (max-width: 768px) {
      th, td {
        padding: 8px;
        font-size: 14px;
      }
      
      .header h1 {
        font-size: 20px;
      }
      
      .dealer-info {
        font-size: 1rem;
      }
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    <div class="header">
      <h1>Dealer Dashboard</h1>
      <p>Inverter Overview (click a Serial or use “Open in Dealer” to edit settings)</p>
    </div>
    
    <div id="dealerInfo" class="dealer-info">Loading dealer information...</div>
    
    <div class="table-container">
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
            <th>Capacity (KW)</th>
            <th>Fault</th>
            <th>Status</th>
            <th>Today (kWh)</th>
            <th>Total (kWh)</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
    
    <div class="btn-container">
      <a class="btn" href="javascript:history.back()">← Back</a>
      <a class="btn btn-secondary" id="openDealerBlank" href="dealer.php">Open Dealer (blank)</a>
    </div>
  </div>

  <script>
    let phoneMap = {};

    async function loadDealerData() {
      const urlParams = new URLSearchParams(window.location.search);
      const dealerCode = urlParams.get('appuser');
      if (!dealerCode) {
        document.getElementById("dealerInfo").textContent = "Missing dealer code.";
        return;
      }

      try {
        const dealerResponse = await fetch(`get_dealer_name.php?dealer_code=${encodeURIComponent(dealerCode)}`);
        const dealerResult = await dealerResponse.json();
        if (dealerResult.status === "success") {
          document.getElementById("dealerInfo").innerHTML = `
            <strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> ${dealerResult.name}
          `;
        } else {
          document.getElementById("dealerInfo").innerHTML = `
            <strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> Not Found
          `;
        }
      } catch (error) {
        document.getElementById("dealerInfo").innerHTML = `
          <strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> Error fetching name
        `;
      }

      try {
        const response = await fetch(`http://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(dealerCode)}`);
        const result = await response.json();
        if (result.status !== "success" || !Array.isArray(result.data)) {
          throw new Error("No data available");
        }

        const now = new Date();
        const tbody = document.querySelector("#dealerTable tbody");
        tbody.innerHTML = "";

        const stats = { count: 0, capacity: 0, today: 0, total: 0 };
        phoneMap = {};
        let rowNo = 1;

        // Group entries by phone number
        result.data.forEach(entry => {
          const phone = entry.Phone;
          if (!phoneMap[phone]) {
            phoneMap[phone] = { count: 0, entries: [] };
          }
          phoneMap[phone].count++;
          phoneMap[phone].entries.push(entry);
        });

        // Create table rows
        for (const phone in phoneMap) {
          phoneMap[phone].entries.forEach((entry, index) => {
            const capacity = parseFloat(entry.model) || 0;
            const today = parseFloat(entry.Today) || 0;
            const total = parseFloat(entry.Total) || 0;
            const fault = parseInt(entry.Fault || "0", 10);

            const dataDate = new Date(entry.Date + 'T' + entry.Time);
            const diffMins = (now - dataDate) / 1000 / 60;
            let status = "Online";
            let statusClass = "status-online";
            
            if (isNaN(diffMins) || diffMins > 5) {
              status = "Offline";
              statusClass = "status-offline";
            } else if (fault !== 0) {
              status = "Fault";
              statusClass = "status-fault";
            }

            stats.count++;
            stats.capacity += capacity;
            stats.today += today;
            stats.total += total;

            const serial = entry.Serial;
            const customer = entry.Customer || "";

            // Link the Serial to the new dealer.php (JSON workflow page)
            const dealerHref = `dealer.php?serial=${encodeURIComponent(serial)}&customer=${encodeURIComponent(customer)}`;

            const row = `
              <tr>
                <td>${rowNo++}</td>
                <td>${index === 0 ? `<a href="phone.php?phone=${encodeURIComponent(phone)}" class="link">${phone}</a>` : ''}</td>
                <td>${index === 0 ? (entry.Apppass || '') : ''}</td>
                <td>${index === 0 ? phoneMap[phone].count : ''}</td>
                <td><a href="${dealerHref}" class="link">${serial}</a></td>
                <td>${customer}</td>
                <td>${entry.model}</td>
                <td>${capacity.toFixed(2)}</td>
                <td>${fault}</td>
                <td class="${statusClass}">${status}</td>
                <td>${today.toFixed(2)}</td>
                <td>${total.toFixed(2)}</td>
                <td class="action-cell">
                  <a class="btn" href="${dealerHref}">Open in Dealer</a>
                </td>
              </tr>
            `;
            tbody.insertAdjacentHTML("beforeend", row);
          });
        }

        // Add total row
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
            <td>-</td>
          </tr>
        `;
        tbody.insertAdjacentHTML("beforeend", totalRow);

      } catch (error) {
        console.error("Error loading dealer data:", error);
        document.querySelector("#dealerTable tbody").innerHTML = `
          <tr>
            <td colspan="13" style="text-align: center; padding: 24px; color: var(--offline-color);">
              Error loading data. Please try again later.
            </td>
          </tr>
        `;
      }
    }

    window.onload = loadDealerData;
  </script>
</body>
</html>
