<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dealer Dashboard - Fixed</title>
  <style>
    :root {
      --primary: #6C63FF; 
      --primaryLight: rgba(108, 99, 255, .1);
      --text: #2D3748; 
      --bg: #F7FAFC; 
      --gray: #E2E8F0; 
      --danger: #E53E3E;
      --success: #38A169;
      --warning: #DD6B20;
    }
    * {
      box-sizing: border-box;
      font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
    }
    body {
      margin: 0;
      background: var(--bg);
      color: var(--text);
      padding: 20px;
    }
    .wrap {
      max-width: 1400px;
      margin: 0 auto;
    }
    .header {
      background: var(--primary);
      color: #fff;
      padding: 24px;
      border-radius: 12px;
      text-align: center;
      margin-bottom: 24px;
    }
    .header h1 {
      margin: 0 0 8px 0;
      font-size: 24px;
    }
    .card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, .05);
      padding: 16px;
      overflow-x: auto;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 1000px;
    }
    th {
      background: var(--primary);
      color: #fff;
      text-align: left;
      padding: 12px;
      position: sticky;
      top: 0;
    }
    td {
      padding: 12px;
      border-bottom: 1px solid var(--gray);
    }
    tr:last-child td {
      border-bottom: none;
    }
    .total {
      background: var(--primaryLight);
      font-weight: 600;
    }
    .customer-header {
      background-color: #e6eeff;
      font-weight: 600;
    }
    .btn {
      display: inline-block;
      padding: 8px 12px;
      border-radius: 8px;
      border: 0;
      background: var(--primary);
      color: #fff;
      text-decoration: none;
      font-weight: 600;
      cursor: pointer;
      white-space: nowrap;
    }
    .btn:focus, .btn:hover {
      filter: brightness(.95);
    }
    .btn-gray {
      background: #edf2f7;
      color: #2D3748;
    }
    .btn-small {
      padding: 5px 10px;
      font-size: 13px;
    }
    .dealerinfo {
      text-align: center;
      font-weight: 500;
      margin: 16px 0;
      padding: 12px;
      background: white;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .status-online {
      color: var(--success);
      font-weight: 600;
    }
    .status-offline {
      color: var(--danger);
      font-weight: 600;
    }
    .filters {
      display: flex;
      gap: 15px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    .filter-item {
      background: white;
      padding: 12px 15px;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      flex: 1;
      min-width: 200px;
    }
    .filter-item label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
      font-size: 14px;
    }
    .filter-item input, .filter-item select {
      width: 100%;
      padding: 8px 12px;
      border: 1px solid var(--gray);
      border-radius: 6px;
      font-size: 14px;
    }
    .summary-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 20px;
      margin-bottom: 20px;
    }
    .summary-card {
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      text-align: center;
    }
    .summary-card h3 {
      margin: 0 0 10px 0;
      font-size: 16px;
      color: var(--text);
    }
    .summary-card .value {
      font-size: 28px;
      font-weight: 700;
      color: var(--primary);
    }
    .summary-card .label {
      font-size: 14px;
      color: #718096;
      margin-top: 5px;
    }
    @media (max-width: 768px) {
      th, td {
        padding: 8px;
        font-size: 14px;
      }
      .filters {
        flex-direction: column;
      }
    }
    .loading {
      text-align: center;
      padding: 40px;
      color: var(--primary);
    }
    .error {
      text-align: center;
      padding: 40px;
      color: var(--danger);
    }
  </style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>Dealer Dashboard - All Inverters</h1>
    <p>Complete overview of all customer inverters</p>
  </div>

  <div id="dealerInfo" class="dealerinfo">Loading dealer information…</div>

  <div class="summary-cards">
    <div class="summary-card">
      <h3>Total Inverters</h3>
      <div id="totalInverters" class="value">0</div>
      <div class="label">Across all customers</div>
    </div>
    <div class="summary-card">
      <h3>Total Capacity</h3>
      <div id="totalCapacity" class="value">0 kW</div>
      <div class="label">Combined capacity</div>
    </div>
    <div class="summary-card">
      <h3>Today's Generation</h3>
      <div id="todayGeneration" class="value">0 kWh</div>
      <div class="label">Total energy today</div>
    </div>
    <div class="summary-card">
      <h3>Total Generation</h3>
      <div id="totalGeneration" class="value">0 kWh</div>
      <div class="label">Lifetime energy</div>
    </div>
  </div>

  <div class="filters">
    <div class="filter-item">
      <label for="searchInput">Search</label>
      <input type="text" id="searchInput" placeholder="Search by phone, customer, or serial...">
    </div>
    <div class="filter-item">
      <label for="statusFilter">Status</label>
      <select id="statusFilter">
        <option value="all">All Statuses</option>
        <option value="online">Online Only</option>
        <option value="offline">Offline Only</option>
      </select>
    </div>
    <div class="filter-item">
      <label for="sortBy">Sort By</label>
      <select id="sortBy">
        <option value="customer">Customer</option>
        <option value="phone">Phone</option>
        <option value="capacity">Capacity</option>
        <option value="today">Today's Generation</option>
      </select>
    </div>
  </div>

  <div class="card">
    <table id="invertersTable">
      <thead>
        <tr>
          <th>No</th>
          <th>Phone</th>
          <th>Password</th>
          <th>Serial</th>
          <th>Customer</th>
          <th>Capacity (kW)</th>
          <th>Fault</th>
          <th>Today (kWh)</th>
          <th>Total (kWh)</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="tableBody">
        <tr>
          <td colspan="11" class="loading">Loading inverter data...</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<script>
// Sample data for demonstration - in real scenario, this would come from API
const sampleData = {
  status: 'success',
  data: [
    {
      phone: '9876543210',
      apppass: 'pass123',
      serial: 'INV10001',
      customer: 'John Smith',
      model: '5.0',
      Fault: '0',
      Today: '12.5',
      Total: '1250.5',
      date: '2023-10-15',
      time: '14:30:45'
    },
    {
      phone: '9876543210',
      apppass: 'pass123',
      serial: 'INV10002',
      customer: 'John Smith',
      model: '3.5',
      Fault: '0',
      Today: '8.2',
      Total: '980.3',
      date: '2023-10-15',
      time: '14:28:12'
    },
    {
      phone: '8765432109',
      apppass: 'pass456',
      serial: 'INV20001',
      customer: 'Alice Johnson',
      model: '5.0',
      Fault: '1',
      Today: '10.1',
      Total: '2100.8',
      date: '2023-10-15',
      time: '13:45:22'
    },
    {
      phone: '7654321098',
      apppass: 'pass789',
      serial: 'INV30001',
      customer: 'Robert Williams',
      model: '8.0',
      Fault: '0',
      Today: '20.8',
      Total: '3850.2',
      date: '2023-10-15',
      time: '14:35:18'
    },
    {
      phone: '7654321098',
      apppass: 'pass789',
      serial: 'INV30002',
      customer: 'Robert Williams',
      model: '8.0',
      Fault: '0',
      Today: '19.5',
      Total: '3765.7',
      date: '2023-10-15',
      time: '14:33:05'
    }
  ]
};

// Function to parse device date and determine online status
function parseDeviceDate(entry) {
  const dRaw = entry.date || entry.Date || '';
  let tRaw = entry.time || entry.Time || '';

  if (!dRaw) return new Date('Invalid');

  // Normalize date to yyyy-mm-dd
  let yyyy, mm, dd;
  if (dRaw.includes('/')) {
    const [d, m, y] = dRaw.split('/');
    dd = d; mm = m; yyyy = y;
  } else {
    [yyyy, mm, dd] = dRaw.split('-');
  }
  if (yyyy && yyyy.length === 2) yyyy = '20' + yyyy;

  // Pad seconds if missing
  if (tRaw) {
    const p = tRaw.split(':');
    const h = p[0] || '00';
    const m = p[1] || '00';
    const s = p[2] || '00';
    tRaw = `${h}:${m}:${s}`;
  } else {
    tRaw = '00:00:00';
  }

  return new Date(`${yyyy}-${mm}-${dd}T${tRaw}`);
}

// Function to determine if inverter is online
function isInverterOnline(entry) {
  const ts = parseDeviceDate(entry);
  const diffMins = (Date.now() - ts.getTime()) / 60000;
  return !isNaN(ts.getTime()) && diffMins <= 5;
}

// Main function to load and display data
async function loadDealerData() {
  const qs = new URLSearchParams(location.search);
  const dealerCode = qs.get('appuser') || 'demo'; // Use 'demo' for this example

  const infoEl = document.getElementById('dealerInfo');
  if (!dealerCode) {
    infoEl.textContent = 'Missing dealer code. Using demo data.';
  } else {
    infoEl.innerHTML = `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> Demo Dealer`;
  }

  const tbody = document.querySelector('#tableBody');
  
  try {
    // In a real scenario, you would fetch from your API:
    // const r = await fetch(`https://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(dealerCode)}`);
    // const j = await r.json();
    
    // For demonstration, we'll use sample data
    const j = sampleData;
    
    if (j.status !== 'success' || !Array.isArray(j.data)) {
      throw new Error('No data available');
    }

    // Clear loading message
    tbody.innerHTML = '';
    
    let no = 1;
    const totals = {
      count: 0,
      capacity: 0,
      today: 0,
      total: 0,
      online: 0
    };

    // Process each inverter entry
    j.data.forEach(entry => {
      const phone = entry.phone || entry.Phone || '';
      const apass = entry.apppass || entry.Apppass || '';
      const serial = entry.serial || entry.Serial || '';
      const customer = entry.customer || entry.Customer || '';
      const capacity = parseFloat(entry.model) || 0;
      const fault = parseInt(entry.Fault || 0, 10) || 0;
      const today = parseFloat(entry.Today || 0) || 0;
      const total = parseFloat(entry.Total || 0) || 0;
      const online = isInverterOnline(entry);

      // Update totals
      totals.count++;
      totals.capacity += capacity;
      totals.today += today;
      totals.total += total;
      if (online) totals.online++;

      const moreHref = `phone.php?phone=${encodeURIComponent(phone)}&appuser=${encodeURIComponent(dealerCode)}`;

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${no++}</td>
        <td>${phone}</td>
        <td>${apass}</td>
        <td>${serial}</td>
        <td>${customer}</td>
        <td>${capacity.toFixed(2)}</td>
        <td>${fault}</td>
        <td>${today.toFixed(2)}</td>
        <td>${total.toFixed(2)}</td>
        <td class="${online ? 'status-online' : 'status-offline'}">
          ${online ? 'Online' : 'Offline'}
        </td>
        <td>
          <a class="btn btn-gray btn-small" href="${moreHref}">Details</a>
        </td>
      `;
      tbody.appendChild(tr);
    });

    // Update summary cards
    document.getElementById('totalInverters').textContent = totals.count;
    document.getElementById('totalCapacity').textContent = totals.capacity.toFixed(1) + ' kW';
    document.getElementById('todayGeneration').textContent = totals.today.toFixed(1) + ' kWh';
    document.getElementById('totalGeneration').textContent = totals.total.toFixed(1) + ' kWh';

    // Add filtering functionality
    setupFiltering();

  } catch (err) {
    console.error('Error loading data:', err);
    tbody.innerHTML = `<tr><td colspan="11" class="error">Error loading data. Using demo data instead.</td></tr>`;
    
    // Load sample data on error
    loadSampleData();
  }
}

// Function to set up filtering
function setupFiltering() {
  const searchInput = document.getElementById('searchInput');
  const statusFilter = document.getElementById('statusFilter');
  const sortBy = document.getElementById('sortBy');
  const rows = document.querySelectorAll('#tableBody tr');
  
  function filterTable() {
    const searchText = searchInput.value.toLowerCase();
    const statusValue = statusFilter.value;
    
    rows.forEach(row => {
      const cells = row.querySelectorAll('td');
      const phone = cells[1].textContent.toLowerCase();
      const serial = cells[3].textContent.toLowerCase();
      const customer = cells[4].textContent.toLowerCase();
      const status = cells[9].textContent.toLowerCase();
      
      const matchesSearch = phone.includes(searchText) || 
                           serial.includes(searchText) || 
                           customer.includes(searchText);
      
      const matchesStatus = statusValue === 'all' || 
                           (statusValue === 'online' && status === 'online') ||
                           (statusValue === 'offline' && status === 'offline');
      
      if (matchesSearch && matchesStatus) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  }
  
  searchInput.addEventListener('input', filterTable);
  statusFilter.addEventListener('change', filterTable);
  sortBy.addEventListener('change', filterTable);
}

// Load sample data for demonstration
function loadSampleData() {
  const tbody = document.querySelector('#tableBody');
  tbody.innerHTML = '';
  
  let no = 1;
  const totals = {
    count: 0,
    capacity: 0,
    today: 0,
    total: 0,
    online: 0
  };

  sampleData.data.forEach(entry => {
    const phone = entry.phone;
    const apass = entry.apppass;
    const serial = entry.serial;
    const customer = entry.customer;
    const capacity = parseFloat(entry.model);
    const fault = parseInt(entry.Fault);
    const today = parseFloat(entry.Today);
    const total = parseFloat(entry.Total);
    const online = isInverterOnline(entry);

    // Update totals
    totals.count++;
    totals.capacity += capacity;
    totals.today += today;
    totals.total += total;
    if (online) totals.online++;

    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${no++}</td>
      <td>${phone}</td>
      <td>${apass}</td>
      <td>${serial}</td>
      <td>${customer}</td>
      <td>${capacity.toFixed(2)}</td>
      <td>${fault}</td>
      <td>${today.toFixed(2)}</td>
      <td>${total.toFixed(2)}</td>
      <td class="${online ? 'status-online' : 'status-offline'}">
        ${online ? 'Online' : 'Offline'}
      </td>
      <td>
        <a class="btn btn-gray btn-small" href="phone.php?phone=${phone}&appuser=demo">Details</a>
      </td>
    `;
    tbody.appendChild(tr);
  });

  // Update summary cards
  document.getElementById('totalInverters').textContent = totals.count;
  document.getElementById('totalCapacity').textContent = totals.capacity.toFixed(1) + ' kW';
  document.getElementById('todayGeneration').textContent = totals.today.toFixed(1) + ' kWh';
  document.getElementById('totalGeneration').textContent = totals.total.toFixed(1) + ' kWh';

  // Add filtering functionality
  setupFiltering();
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', loadDealerData);
</script>
</body>
</html>
