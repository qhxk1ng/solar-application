<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Manufacturer Dashboard</title>

  <!-- jsPDF + autoTable -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>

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
      cursor: pointer;
    }
    .dealer-table {
      width: 100%;
      border-collapse: collapse;
      margin: 1rem;
    }
    .dealer-table th, .dealer-table td {
      border: 1px solid #ccc;
      padding: 0.5rem;
      text-align: center;
    }
    .dealer-table th {
      background-color: #007bff;
      color: white;
    }
    .dealer-code {
      color: #007bff;
      cursor: pointer;
      text-decoration: underline;
    }
    .title {
      font-size: 1.4rem;
      font-weight: bold;
      text-align: center;
      margin: 1rem 0;
    }
    .total-row {
      background-color: #dff0d8;
      font-weight: bold;
    }
    .back-button {
      text-align: center;
      margin: 2rem 0;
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
    .tab-buttons {
      text-align: center;
      margin-top: 1rem;
    }
    .tab-buttons button {
      padding: 0.5rem 1rem;
      margin: 0.5rem;
      cursor: pointer;
    }
    .tab-content {
      display: none;
    }
    .tab-content.active {
      display: block;
    }
    .export-btn {
      text-align: right;
      margin: 1rem;
    }
    .export-btn button {
      padding: 0.5rem 1rem;
      background-color: #28a745;
      color: white;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }
  </style>
</head>
<body>
  <div class="header" onclick="loadDealerData()"></div>
  <div class="title">Manufacturer Dashboard (Index)</div>

  <div class="tab-buttons">
    <button onclick="showTab('overview')">Dealer Overview</button>
    <button onclick="showTab('details')">Dealer Profile Editor</button>
    <button onclick="window.location.href='settings_all.php'">User Profile Editor</button>
  </div>

  <!-- Dealer Overview -->
  <div id="overview" class="tab-content active">
    <div style="overflow-x: auto;">
      <table class="dealer-table" id="dealerTable">
        <thead>
          <tr>
            <th>No</th>
            <th>Dealer Code</th>
            <th># Inverters</th>
            <th>Installed Capacity (KW)</th>
            <th>Faulty Inverters</th>
            <th>Normal Inverters</th>
            <th>Offline Inverters</th>
            <th>Today's Production (kWh)</th>
            <th>Total Production (kWh)</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
    <div class="back-button">
      <button onclick="window.location.href='login_new.php'">🔙 Back</button>
    </div>
  </div>

  <!-- Dealer Profile Editor -->
  <div id="details" class="tab-content">
    <div class="export-btn">
      <button onclick="exportDealerProfilePDF()">Export PDF</button>
    </div>
    <div style="overflow-x: auto;">
      <table class="dealer-table" id="dealerDataTable">
        <thead>
          <tr>
            <th>No</th>
            <th>Dealer Code</th>
            <th>Phone</th>
            <th>Name of Dealer</th>
            <th>Password</th>
            <th>Captcha</th>
            <th>Update</th>
          </tr>
        </thead>
        <tbody id="dealerDataBody"></tbody>
      </table>
    </div>
  </div>

  <script>
    const dealerStatsCache = {};

    function showTab(tabId) {
      document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
      });
      document.getElementById(tabId).classList.add('active');
    }

    async function loadDealerData() {
      const response = await fetch("http://www.indexsolar.co.in/get_customer_data.php");
      const result = await response.json();
      if (result.status !== "success") return;

      const now = new Date();
      const dealers = {};
      const totals = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };

      result.data.forEach(entry => {
        const dealer = entry.Appuser;
        if (!dealers[dealer]) {
          dealers[dealer] = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };
        }
        const dealerStats = dealers[dealer];

        dealerStats.count++;
        dealerStats.capacity += parseFloat(entry.model) || 0;
        dealerStats.today += parseFloat(entry.Today) || 0;
        dealerStats.total += parseFloat(entry.Total) || 0;

        totals.count++;
        totals.capacity += parseFloat(entry.model) || 0;
        totals.today += parseFloat(entry.Today) || 0;
        totals.total += parseFloat(entry.Total) || 0;

        if (parseInt(entry.Fault) !== 0) {
          dealerStats.faults++;
          totals.faults++;
        }

        const dataDate = new Date(entry.Date + 'T' + entry.Time);
        const diffMins = (now - dataDate) / 1000 / 60;
        if (diffMins > 5) {
          dealerStats.offline++;
          totals.offline++;
        }
      });

      const tableBody = document.querySelector("#dealerTable tbody");
      tableBody.innerHTML = "";

      let rowNo = 1;
      for (const [dealer, stats] of Object.entries(dealers)) {
        dealerStatsCache[dealer] = stats;
        const normal = stats.count - stats.faults;
        const row = `
          <tr>
            <td>${rowNo++}</td>
            <td><span class="dealer-code" onclick="viewDealer('${dealer}')">${dealer}</span></td>
            <td>${stats.count}</td>
            <td>${stats.capacity.toFixed(2)}</td>
            <td>${stats.faults}</td>
            <td>${normal}</td>
            <td>${stats.offline}</td>
            <td>${stats.today.toFixed(2)}</td>
            <td>${stats.total.toFixed(2)}</td>
          </tr>
        `;
        tableBody.insertAdjacentHTML("beforeend", row);
      }

      const totalNormal = totals.count - totals.faults;
      const totalRow = `
        <tr class="total-row">
          <td>Total</td>
          <td>-</td>
          <td>${totals.count}</td>
          <td>${totals.capacity.toFixed(2)}</td>
          <td>${totals.faults}</td>
          <td>${totalNormal}</td>
          <td>${totals.offline}</td>
          <td>${totals.today.toFixed(2)}</td>
          <td>${totals.total.toFixed(2)}</td>
        </tr>
      `;
      tableBody.insertAdjacentHTML("beforeend", totalRow);
    }

    function viewDealer(code) {
      window.location.href = `dealer.php?appuser=${encodeURIComponent(code)}`;
    }

    async function loadDealerDataTable() {
      const dealerCodes = Object.keys(dealerStatsCache);
      const response = await fetch('get_dealer_data.php');
      const result = await response.json();

      const existingData = {};
      result.forEach(entry => {
        existingData[entry.dealer_code] = entry;
      });

      const tbody = document.getElementById("dealerDataBody");
      tbody.innerHTML = "";

      let rowNo = 1;
      dealerCodes.forEach(code => {
        const data = existingData[code] || {};
        const row = `
          <tr>
            <td>${rowNo++}</td>
            <td>${code}</td>
            <td><input type="text" id="phone_${code}" value="${data.phone || ''}"></td>
            <td><input type="text" id="name_${code}" value="${data.name || ''}"></td>
            <td><input type="text" id="password_${code}" value="${data.password || ''}"></td>
            <td><input type="text" id="captcha_${code}" placeholder="Enter 1234"></td>
            <td><button onclick="updateDealer('${code}')">Update</button></td>
          </tr>`;
        tbody.insertAdjacentHTML("beforeend", row);
      });
    }

    async function updateDealer(code) {
      const phone = document.getElementById(`phone_${code}`).value;
      const name = document.getElementById(`name_${code}`).value;
      const password = document.getElementById(`password_${code}`).value;
      const captcha = document.getElementById(`captcha_${code}`).value;

      if (captcha !== '1234') {
        alert("Invalid captcha");
        return;
      }

      const response = await fetch('update_dealer_data.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ dealer_code: code, phone, name, password })
      });

      const result = await response.text();
      alert(result);
    }

    async function exportDealerProfilePDF() {
      const { jsPDF } = window.jspdf;
      const doc = new jsPDF();

      const headers = [["No", "Dealer Code", "Phone", "Name", "Password"]];
      const data = [];

      const rows = document.querySelectorAll("#dealerDataBody tr");
      rows.forEach(row => {
        const cols = row.querySelectorAll("td");
        const rowData = [
          cols[0]?.innerText || '',
          cols[1]?.innerText || '',
          cols[2]?.querySelector("input")?.value || '',
          cols[3]?.querySelector("input")?.value || '',
          cols[4]?.querySelector("input")?.value || ''
        ];
        data.push(rowData);
      });

      doc.text("Dealer Profile List", 14, 15);
      doc.autoTable({
        head: headers,
        body: data,
        startY: 20,
        styles: { fontSize: 10 }
      });

      doc.save("dealer_profile.pdf");
    }

    window.onload = async () => {
      await loadDealerData();
      await loadDealerDataTable();
    }
  </script>
</body>
</html>
