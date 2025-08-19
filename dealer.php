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
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif; }
    body { background-color: var(--light-gray); color: var(--text-color); padding: 20px; }
    .dashboard-container { max-width: 1200px; margin: 0 auto; }
    .header { background: var(--primary-color); color: white; padding: 24px; border-radius: 12px; margin-bottom: 24px; text-align: center; position: relative; }
    .header h1 { font-size: 24px; font-weight: 700; margin-bottom: 8px; }
    .header p { font-size: 16px; opacity: 0.9; }
    .dealer-info { background: white; border-radius: 12px; padding: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 24px; text-align: center; font-size: 1.1rem; font-weight: 500; }
    .table-container { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 24px; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    th { background-color: var(--primary-color); color: white; padding: 12px; text-align: left; }
    td { padding: 12px; border-bottom: 1px solid var(--gray); vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    .total-row { background-color: var(--primary-light); font-weight: 600; }
    .status-online { color: var(--online-color); font-weight: 600; }
    .status-offline { color: var(--offline-color); font-weight: 600; }
    .status-fault { color: var(--fault-color); font-weight: 600; }
    .link { color: var(--primary-color); text-decoration: none; font-weight: 500; }
    .link:hover { text-decoration: underline; }
    .btn { display: inline-block; padding: 10px 16px; background-color: var(--primary-color); color: white; border: none; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; transition: background-color 0.2s; text-decoration: none; }
    .btn:hover { background-color: #5a52e0; }
    .btn-secondary { background-color: #edf2f7; color: #2D3748; }
    .btn-container { text-align: center; margin-top: 24px; display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
    .action-cell { min-width: 140px; }
    @media (max-width: 768px) {
      th, td { padding: 8px; font-size: 14px; }
      .header h1 { font-size: 20px; }
      .dealer-info { font-size: 1rem; }
    }
  </style>
</head>
<body>
  <div class="dashboard-container">
    <div class="header">
      <h1>Dealer Dashboard</h1>
      <p>Inverter Overview (click a Serial to edit settings)</p>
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
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
    
    <div class="btn-container">
      <a class="btn" href="javascript:history.back()">← Back</a>
    </div>
  </div>

  <script>
    let phoneMap = {};

    // --- Helper: robust date/time parsing like phone.php ---
    function parseDeviceDate(entry) {
      // Accept both lower/upper case keys
      const dateRaw = entry.date || entry.Date || "";
      let timeRaw  = entry.time || entry.Time || "";

      if (!dateRaw) return new Date('Invalid');

      // dd/mm/yyyy OR yyyy-mm-dd
      let yyyy, mm, dd;
      if (dateRaw.includes('/')) {
        const [d, m, y] = dateRaw.split('/');
        dd = d; mm = m; yyyy = y;
      } else {
        // assume yyyy-mm-dd
        [yyyy, mm, dd] = dateRaw.split('-');
      }

      if (yyyy && yyyy.length === 2) yyyy = '20' + yyyy; // guard 2-digit year

      // pad seconds if missing
      if (timeRaw) {
        const parts = timeRaw.split(':');
        const h = parts[0] || '00';
        const m = parts[1] || '00';
        const s = parts[2] || '00';
        timeRaw = `${h}:${m}:${s}`;
      } else {
        timeRaw = '00:00:00';
      }

      // Build ISO-like string (treat as local time; add Z only if your feed is UTC)
      return new Date(`${yyyy}-${mm}-${dd}T${timeRaw}`);
    }

    async function loadDealerData() {
      const urlParams = new URLSearchParams(window.location.search);
      const dealerCode = urlParams.get('appuser');
      if (!dealerCode) {
        document.getElementById("dealerInfo").textContent = "Missing dealer code.";
        return;
      }

      // Dealer name
      try {
        const dealerResponse = await fetch(`get_dealer_name.php?dealer_code=${encodeURIComponent(dealerCode)}`);
        const dealerResult = await dealerResponse.json();
        if (dealerResult.status === "success") {
          document.getElementById("dealerInfo").innerHTML =
            `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> ${dealerResult.name}`;
        } else {
          document.getElementById("dealerInfo").innerHTML =
            `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> Not Found`;
        }
      } catch (error) {
        document.getElementById("dealerInfo").innerHTML =
          `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> Error fetching name`;
      }

      // Table data
      try {
        const response = await fetch(`http://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(dealerCode)}`);
        const result = await response.json();
        if (result.status !== "success" || !Array.isArray(result.data)) {
          throw new Error("No data available");
        }

        const tbody = document.querySelector("#dealerTable tbody");
        tbody.innerHTML = "";

        const stats = { count: 0, capacity: 0, today: 0, total: 0 };
        phoneMap = {};
        let rowNo = 1;

        // Group entries by phone number (accept upper/lower case keys)
        result.data.forEach(entry => {
          const phVal = entry.phone || entry.Phone || "";
          if (!phoneMap[phVal]) phoneMap[phVal] = { count: 0, entries: [] };
          phoneMap[phVal].count++;
          phoneMap[phVal].entries.push(entry);
        });

        // Create table rows
        for (const phKey in phoneMap) {
          phoneMap[phKey].entries.forEach((entry, index) => {
            const capacity = parseFloat(entry.model) || 0;
            const today = parseFloat(entry.Today) || 0;
            const total = parseFloat(entry.Total) || 0;
            const fault = parseInt(entry.Fault || "0", 10);

            // --- Online logic (<= 5 minutes) with robust parsing and fault override ---
            const dataDate = parseDeviceDate(entry);
            const now = new Date();
            const diffMins = (now - dataDate) / 60000;

            let status = "Online";
            let statusClass = "status-online";

            // If timestamp invalid or older than 5 minutes => Offline
            if (isNaN(dataDate.getTime()) || diffMins > 5) {
              status = "Offline";
              statusClass = "status-offline";
            }
            // Fault overrides when non-zero
            if (!isNaN(fault) && fault !== 0) {
              status = "Fault";
              statusClass = "status-fault";
            }
            // --- end online logic ---

            stats.count++;
            stats.capacity += capacity;
            stats.today += today;
            stats.total += total;

            const serial   = entry.serial   || entry.Serial   || "";
            const customer = entry.customer || entry.Customer || "";
            const apassword = entry.Apppass || entry.apppass || "";
            const dealerHref = `write_toinverter.php?serial=${encodeURIComponent(serial)}&customer=${encodeURIComponent(customer)}&appuser=${encodeURIComponent(dealerCode)}`;

            const row = `
              <tr>
                <td>${rowNo++}</td>
                <td>${index === 0 ? `<a href="phone.php?phone=${encodeURIComponent(phKey)}" class="link">${phKey}</a>` : ''}</td>
                <td>${index === 0 ? apassword : ''}</td>
                <td>${index === 0 ? phoneMap[phKey].count : ''}</td>
                <td><a href="${dealerHref}" class="link">${serial}</a></td>
                <td>${customer}</td>
                <td>${entry.model || ''}</td>
                <td>${capacity.toFixed(2)}</td>
                <td>${isNaN(fault) ? '' : fault}</td>
                <td class="${statusClass}">${status}</td>
                <td>${today.toFixed(2)}</td>
                <td>${total.toFixed(2)}</td>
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
          </tr>
        `;
        tbody.insertAdjacentHTML("beforeend", totalRow);

      } catch (error) {
        console.error("Error loading dealer data:", error);
        document.querySelector("#dealerTable tbody").innerHTML = `
          <tr>
            <td colspan="12" style="text-align: center; padding: 24px; color: var(--offline-color);">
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
