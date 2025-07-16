<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manufacturer Dashboard</title>
  <!-- jsPDF + autoTable -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>
  <style>
    :root {
      --primary-color: #6C63FF;
      --primary-light: rgba(108, 99, 255, 0.1);
      --text-color: #2D3748;
      --light-gray: #F7FAFC;
      --gray: #E2E8F0;
      --dark-gray: #718096;
      --sidebar-width: 250px;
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
      display: flex;
      min-height: 100vh;
    }
    
    .sidebar {
      width: var(--sidebar-width);
      background: white;
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
      padding: 40px 20px;
    }
    
    .sidebar-header {
      margin-bottom: 40px;
      text-align: center;
    }
    
    .sidebar-header h2 {
      color: var(--primary-color);
      font-size: 20px;
    }
    
    .nav-menu {
      list-style: none;
    }
    
    .nav-item {
      margin-bottom: 8px;
    }
    
    .nav-link {
      display: flex;
      align-items: center;
      padding: 12px 16px;
      border-radius: 8px;
      color: var(--text-color);
      text-decoration: none;
      transition: all 0.2s;
    }
    
    .nav-link:hover, .nav-link.active {
      background-color: var(--primary-light);
      color: var(--primary-color);
    }
    
    .nav-link i {
      margin-right: 12px;
      width: 20px;
      text-align: center;
    }
    
    .main-content {
      flex: 1;
      padding: 40px;
    }
    
    .header {
      background: var(--primary-color);
      color: white;
      padding: 24px;
      border-radius: 12px;
      margin-bottom: 24px;
      text-align: center;
    }
    
    .header h1 {
      font-size: 24px;
      font-weight: 700;
      margin-bottom: 8px;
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
    }
    
    tr:last-child td {
      border-bottom: none;
    }
    
    .total-row {
      background-color: var(--primary-light);
      font-weight: 600;
    }
    
    .dealer-code {
      color: var(--primary-color);
      cursor: pointer;
      text-decoration: none;
      font-weight: 500;
    }
    
    .dealer-code:hover {
      text-decoration: underline;
    }
    
    .btn {
      display: inline-block;
      padding: 8px 16px;
      background-color: var(--primary-color);
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 14px;
      cursor: pointer;
      transition: background-color 0.2s;
    }
    
    .btn:hover {
      background-color: #5a52e0;
    }
    
    .btn-export {
      background-color: #38A169;
    }
    
    .btn-export:hover {
      background-color: #2F855A;
    }
    
    .btn-back {
      background-color: var(--dark-gray);
    }
    
    .btn-back:hover {
      background-color: #5A6C7D;
    }
    
    input[type="text"] {
      padding: 8px 12px;
      border: 1px solid var(--gray);
      border-radius: 6px;
      width: 100%;
    }
    
    .action-buttons {
      display: flex;
      justify-content: flex-end;
      gap: 12px;
      margin-bottom: 24px;
    }
    
    .mobile-menu-btn {
      display: none;
      position: fixed;
      top: 20px;
      left: 20px;
      background: var(--primary-color);
      color: white;
      border: none;
      border-radius: 8px;
      padding: 10px;
      z-index: 1000;
    }
    
    @media (max-width: 991px) {
      .mobile-menu-btn {
        display: block;
      }
      
      .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        z-index: 999;
        transform: translateX(-100%);
        transition: transform 0.3s ease;
      }
      
      .sidebar.open {
        transform: translateX(0);
      }
      
      .main-content {
        padding: 80px 24px 24px;
      }
    }
  </style>
</head>
<body>
  <button class="mobile-menu-btn" id="menuToggle">
    ☰
  </button>
  
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <h2>Manufacturer</h2>
    </div>
    <ul class="nav-menu">
      <li class="nav-item">
        <a href="#" class="nav-link active" onclick="showTab('overview')">
          <i>📊</i> Dealer Overview
        </a>
      </li>
      <li class="nav-item">
        <a href="#" class="nav-link" onclick="showTab('details')">
          <i>✏️</i> Dealer Profile Editor
        </a>
      </li>
      <li class="nav-item">
        <a href="settings_all.php" class="nav-link">
          <i>👤</i> User Profile Editor
        </a>
      </li>
    </ul>
  </div>
  
  <div class="main-content">
    <div class="header">
      <h1>Manufacturer Dashboard</h1>
      <p>Index Informatics</p>
    </div>
    
    <!-- Dealer Overview -->
    <div id="overview" class="table-container">
      <table id="dealerTable">
        <thead>
          <tr>
            <th>No</th>
            <th>Dealer Code</th>
            <th># Inverters</th>
            <th>Capacity (KW)</th>
            <th>Faulty</th>
            <th>Normal</th>
            <th>Offline</th>
            <th>Today (kWh)</th>
            <th>Total (kWh)</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
      <div style="text-align: center; margin-top: 24px;">
        <button class="btn btn-back" onclick="window.location.href='login_new.php'">Back</button>
      </div>
    </div>
    
    <!-- Dealer Profile Editor -->
    <div id="details" class="table-container" style="display: none;">
      <div class="action-buttons">
        <button class="btn btn-export" onclick="exportDealerProfilePDF()">Export PDF</button>
      </div>
      <table id="dealerDataTable">
        <thead>
          <tr>
            <th>No</th>
            <th>Dealer Code</th>
            <th>Phone</th>
            <th>Name</th>
            <th>Password</th>
            <th>Captcha</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="dealerDataBody"></tbody>
      </table>
    </div>
  </div>

  <script>
    // Mobile menu toggle
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    menuToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });

    const dealerStatsCache = {};

    function showTab(tabId) {
      document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
      });
      document.querySelector(`.nav-link[onclick="showTab('${tabId}')"]`).classList.add('active');
      
      document.querySelectorAll('.table-container').forEach(tab => {
        tab.style.display = 'none';
      });
      document.getElementById(tabId).style.display = 'block';
    }

    async function loadDealerData() {
      try {
        const response = await fetch("http://indexinformatics.in/get_customer_data.php");
        const result = await response.json();
        if (result.status !== "success") return;

        const now = new Date();
        const dealers = {};
        const totals = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };

        result.data.forEach(entry => {
         const dealer = entry.Appuser || entry.dealercode || 'UNKNOWN';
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
      } catch (error) {
        console.error("Error loading dealer data:", error);
      }
    }

    function viewDealer(code) {
      window.location.href = `dealer.php?appuser=${encodeURIComponent(code)}`;
    }

async function loadDealerData() {
  try {
    const dealerRes = await fetch('get_dealer_data.php');
    const dealerList = await dealerRes.json();

    const now = new Date();
    const dealers = {};
    const totals = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };

    for (const dealer of dealerList) {
      const code = dealer.dealer_code;
      const stats = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };
      dealers[code] = stats;

      const res = await fetch(`get_customer_data.php?appuser=${code}`);
      const result = await res.json();

      if (result.status === "success" && result.data.length > 0) {
        for (const entry of result.data) {
          stats.count++;
          stats.capacity += parseFloat(entry.model) || 0;
          stats.today += parseFloat(entry.Today) || 0;
          stats.total += parseFloat(entry.Total) || 0;

          totals.count++;
          totals.capacity += parseFloat(entry.model) || 0;
          totals.today += parseFloat(entry.Today) || 0;
          totals.total += parseFloat(entry.Total) || 0;

          if (parseInt(entry.Fault) !== 0) {
            stats.faults++;
            totals.faults++;
          }

          if (entry.Date && entry.Time) {
            const dataDate = new Date(entry.Date + 'T' + entry.Time);
            const diffMins = (now - dataDate) / 1000 / 60;
            if (diffMins > 5) {
              stats.offline++;
              totals.offline++;
            }
          } else {
            stats.offline++;
            totals.offline++;
          }
        }
      }
    }

    // Render to table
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
  } catch (error) {
    console.error("Error loading dealer data:", error);
  }
}



    async function updateDealer(code) {
      try {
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
      } catch (error) {
        console.error("Error updating dealer:", error);
        alert("Error updating dealer");
      }
    }

    async function exportDealerProfilePDF() {
      try {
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
      } catch (error) {
        console.error("Error exporting PDF:", error);
        alert("Error exporting PDF");
      }
    }

    window.onload = async () => {
      await loadDealerData();
      await loadDealerDataTable();
    }
  </script>
</body>
</html>