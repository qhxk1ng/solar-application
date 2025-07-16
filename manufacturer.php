<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manufacturer Dashboard</title>
  <link rel="stylesheet" href="styles.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>
  <style>
    /* Your existing CSS here */
  </style>
</head>
<body>
  <button class="mobile-menu-btn" id="menuToggle">☰</button>
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header"><h2>Manufacturer</h2></div>
    <ul class="nav-menu">
      <li class="nav-item"><a href="#" class="nav-link active" onclick="showTab('overview')">📊 Dealer Overview</a></li>
      <li class="nav-item"><a href="#" class="nav-link" onclick="showTab('details')">✏️ Dealer Profile Editor</a></li>
      <li class="nav-item"><a href="settings_all.php" class="nav-link">👤 User Profile Editor</a></li>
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
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));

    const dealerStatsCache = {};

    function showTab(tabId) {
      document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
      document.querySelector(`.nav-link[onclick="showTab('${tabId}')"]`).classList.add('active');

      document.querySelectorAll('.table-container').forEach(tab => tab.style.display = 'none');
      document.getElementById(tabId).style.display = 'block';
    }

    async function loadDealerData() {
      try {
        const response = await fetch("get_customer_data.php");
        const result = await response.json();
        if (result.status !== "success") return;

        const now = new Date();
        const dealers = {};
        const totals = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };

        result.data.forEach(entry => {
          const dealer = entry.Appuser || entry.dealercode || "UNKNOWN";
          if (!dealers[dealer]) {
            dealers[dealer] = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };
          }
          const stats = dealers[dealer];

          stats.count++;
          stats.capacity += parseFloat(entry.model || 0);
          stats.today += parseFloat(entry.Today || 0);
          stats.total += parseFloat(entry.Total || 0);

          totals.count++;
          totals.capacity += parseFloat(entry.model || 0);
          totals.today += parseFloat(entry.Today || 0);
          totals.total += parseFloat(entry.Total || 0);

          if (parseInt(entry.Fault || 0) !== 0) {
            stats.faults++;
            totals.faults++;
          }

          const entryDateTime = new Date(`${entry.Date}T${entry.Time}`);
          const diffMins = (now - entryDateTime) / (1000 * 60);
          if (diffMins > 5) {
            stats.offline++;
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
            </tr>`;
          tableBody.insertAdjacentHTML("beforeend", row);
        }

        const totalRow = `
          <tr class="total-row">
            <td>Total</td><td>-</td><td>${totals.count}</td>
            <td>${totals.capacity.toFixed(2)}</td>
            <td>${totals.faults}</td>
            <td>${totals.count - totals.faults}</td>
            <td>${totals.offline}</td>
            <td>${totals.today.toFixed(2)}</td>
            <td>${totals.total.toFixed(2)}</td>
          </tr>`;
        tableBody.insertAdjacentHTML("beforeend", totalRow);
      } catch (err) {
        console.error("Error loading dealer data:", err);
      }
    }

    function viewDealer(code) {
      window.location.href = `dealer.php?appuser=${encodeURIComponent(code)}`;
    }

    async function loadDealerDataTable() {
      try {
        const dealerCodes = Object.keys(dealerStatsCache);
        const response = await fetch("get_dealer_data.php");
        const result = await response.json();
        const existing = {};
        result.forEach(r => existing[r.dealer_code] = r);

        const tbody = document.getElementById("dealerDataBody");
        tbody.innerHTML = "";

        let rowNo = 1;
        dealerCodes.forEach(code => {
          const data = existing[code] || {};
          const row = `
            <tr>
              <td>${rowNo++}</td>
              <td>${code}</td>
              <td><input type="text" id="phone_${code}" value="${data.phone || ''}"></td>
              <td><input type="text" id="name_${code}" value="${data.name || ''}"></td>
              <td><input type="text" id="password_${code}" value="${data.password || ''}"></td>
              <td><input type="text" id="captcha_${code}" placeholder="Enter 1234"></td>
              <td><button class="btn" onclick="updateDealer('${code}')">Update</button></td>
            </tr>`;
          tbody.insertAdjacentHTML("beforeend", row);
        });
      } catch (err) {
        console.error("Error loading dealer data table:", err);
      }
    }

    async function updateDealer(code) {
      const phone = document.getElementById(`phone_${code}`).value;
      const name = document.getElementById(`name_${code}`).value;
      const password = document.getElementById(`password_${code}`).value;
      const captcha = document.getElementById(`captcha_${code}`).value;
      if (captcha !== "1234") return alert("Invalid captcha");

      try {
        const res = await fetch("update_dealer_data.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ dealer_code: code, phone, name, password })
        });
        const text = await res.text();
        alert(text);
      } catch (err) {
        console.error("Error updating dealer:", err);
        alert("Error updating dealer");
      }
    }

    async function exportDealerProfilePDF() {
      try {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        const headers = [["No", "Dealer Code", "Phone", "Name", "Password"]];
        const data = [];

        document.querySelectorAll("#dealerDataBody tr").forEach(row => {
          const cols = row.querySelectorAll("td");
          data.push([
            cols[0].innerText,
            cols[1].innerText,
            cols[2].querySelector("input")?.value || '',
            cols[3].querySelector("input")?.value || '',
            cols[4].querySelector("input")?.value || ''
          ]);
        });

        doc.text("Dealer Profile List", 14, 15);
        doc.autoTable({ head: headers, body: data, startY: 20, styles: { fontSize: 10 } });
        doc.save("dealer_profile.pdf");
      } catch (err) {
        console.error("Error exporting PDF:", err);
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
