
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Phone Inverter Details</title>
  <style>
    :root {
      --primary-color: #6C63FF;
      --primary-light: rgba(108, 99, 255, 0.1);
      --text-color: #2D3748;
      --light-gray: #F7FAFC;
      --gray: #E2E8F0;
      --dark-gray: #718096;
      --offline-color: #E53E3E;
      --online-color: #38A169;
      --fault-color: #DD6B20;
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
      min-height: 100vh;
      display: flex;
    }

    .sidebar {
      width: var(--sidebar-width);
      background: white;
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
      padding: 40px 20px;
      display: none;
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
      margin-bottom: 32px;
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
      background-color: var(--primary-light);
      font-weight: 600;
    }

    .btn {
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

    .btn:hover {
      background-color: #5a52e0;
    }

    .btn-container {
      text-align: center;
      margin-top: 24px;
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

    @media (min-width: 992px) {
      .sidebar {
        display: block;
      }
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

    @media (max-width: 768px) {
      th, td {
        padding: 8px 12px;
        font-size: 14px;
      }
    }
  </style>
</head>
<body>
  <button class="mobile-menu-btn" id="menuToggle">☰</button>
  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <h2>SolarApp</h2>
    </div>
    <ul class="nav-menu">
      <li class="nav-item"><a href="#" class="nav-link active"><i>📊</i> Dashboard</a></li>
      <li class="nav-item"><a href="#" class="nav-link"><i>➕</i> Create New Plant</a></li>
      <li class="nav-item"><a href="#" class="nav-link"><i>👤</i> View Account Info</a></li>
      <li class="nav-item"><a href="#" class="nav-link"><i>⚙️</i> Settings</a></li>
      <li class="nav-item"><a href="#" class="nav-link"><i>📈</i> Reports</a></li>
      <li class="nav-item"><a href="#" class="nav-link"><i>🔔</i> Notifications</a></li>
    </ul>
  </div>
  <div class="main-content">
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
    <div class="btn-container">
      <button class="btn" onclick="history.back()">Back</button>
    </div>
  </div>
  <script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    menuToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });

    async function loadPhoneData() {
    const urlParams = new URLSearchParams(window.location.search);
    const phone = urlParams.get('phone');
    if (!phone) return;

    document.getElementById('phoneHeading').innerText = `Phone: ${phone}`;
    const response = await fetch(`http://indexinformatics.in/get_customer_data.php?phone=${phone}`);
    const result = await response.json();

    const tbody = document.querySelector('#phoneTable tbody');
    tbody.innerHTML = '';

    if (result.status !== 'success' || !result.data.length) {
        document.getElementById('phoneHeading').innerText += ' - No inverters found';
        return;
    }

    const now = new Date();
    let totalCapacity = 0, totalToday = 0, totalTotal = 0;
    let rowNum = 1;

    result.data.forEach(entry => {
        const cap = parseFloat(entry.model) || 0;
        const today = parseFloat(entry.today) || 0;
        const total = parseFloat(entry.total) || 0;
        const fault = parseInt(entry.fault);

        // Improved date parsing that matches the dashboard
        let status = "Offline";
        let statusClass = "status-offline";
        
        if (entry.date && entry.time) {
            try {
                // Handle different date formats (dd/mm/yyyy or yyyy-mm-dd)
                let [dd, mm, yyyy] = entry.date.includes('/') ? 
                    entry.date.split('/') : 
                    entry.date.split('-').reverse();
                
                // Handle 2-digit years
                if (yyyy.length === 2) yyyy = '20' + yyyy;
                
                // Parse time (handle cases where seconds might be missing)
                const timeParts = entry.time.split(':');
                const hour = timeParts[0];
                const minute = timeParts[1] || '00';
                const second = timeParts[2] || '00';
                
                // Create Date object (months are 0-indexed)
                const dataDate = new Date(`${yyyy}-${mm}-${dd}T${hour}:${minute}:${second}`);
                
                // Debug log to verify parsing
                console.log("Parsed date:", dataDate);
                
                if (!isNaN(dataDate.getTime())) {
                    const diffMinutes = (now - dataDate) / 1000 / 60;
                    
                    // Same 5-minute threshold as dashboard
                    if (diffMinutes <= 5) {
                        status = "Online";
                        statusClass = "status-online";
                    }
                    
                    // If there's a fault, override status
                    if (fault !== 0) {
                        status = "Fault";
                        statusClass = "status-fault";
                    }
                }
            } catch (e) {
                console.error("Date parsing error:", e);
            }
        }

        totalCapacity += cap;
        totalToday += today;
        totalTotal += total;

        const row = `
          <tr>
            <td>${rowNum++}</td>
            <td><a href='set_session.php?serial=${entry.serial}&username=${encodeURIComponent(entry.customer)}'>${entry.serial}</a></td>
            <td>${entry.customer}</td>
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
