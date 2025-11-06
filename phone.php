<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Customer Inverters</title>
  <style>
    :root{
      --primary:#0A1E3D; --accent:#00C2FF; --card:#1A2D4D;
      --text:#FFFFFF; --bg:#0A1E3D; --gray:#2C3F63; --danger:#E53E3E; --success:#38A169;
      --light-gray:#132644; --primaryLight:rgba(0,194,255,.1);
    }
    *{box-sizing:border-box;font-family:'Segoe UI',-apple-system,BlinkMacSystemFont,sans-serif}
    body{margin:0;background:var(--bg);color:var(--text);padding:20px}
    .wrap{max-width:1100px;margin:0 auto}
    .header{background:var(--accent);color:var(--primary);padding:24px;border-radius:12px;text-align:center;margin-bottom:24px}
    .header h1{margin:0 0 6px 0;font-size:22px;font-weight:700}
    .header p{margin:0;opacity:0.9}
    .card{background:var(--card);border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.2);padding:16px}
    table{width:100%;border-collapse:collapse}
    th{background:var(--accent);color:var(--primary);text-align:left;padding:12px;font-weight:700}
    td{padding:12px;border-bottom:1px solid var(--gray);color:var(--text)}
    tr:last-child td{border-bottom:none}
    .btn{display:inline-block;padding:8px 12px;border-radius:8px;border:0;background:var(--accent);color:var(--primary);text-decoration:none;font-weight:600;cursor:pointer;margin-right:6px}
    .btn-gray{background:var(--light-gray);color:var(--text);border:1px solid var(--gray)}
    .status-online{color:var(--success);font-weight:600}
    .status-offline{color:var(--danger);font-weight:600}
    @media(max-width:768px){th,td{padding:8px;font-size:14px}}
  </style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>Customer Inverters</h1>
    <p id="hdr">Loading…</p>
  </div>

  <div class="card" style="margin-bottom:16px;padding:20px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;text-align:center">
      <div><div style="color:#718096;font-size:13px;margin-bottom:6px">Total Capacity</div><div style="font-size:20px;font-weight:700" id="cumCapacity">0 KW</div></div>
      <div><div style="color:#718096;font-size:13px;margin-bottom:6px">Total Faults</div><div style="font-size:20px;font-weight:700" id="cumFaults">0</div></div>
      <div><div style="color:#718096;font-size:13px;margin-bottom:6px">Today Total</div><div style="font-size:20px;font-weight:700" id="cumToday">0 kWh</div></div>
      <div><div style="color:#718096;font-size:13px;margin-bottom:6px">Lifetime Total</div><div style="font-size:20px;font-weight:700" id="cumTotal">0 kWh</div></div>
    </div>
  </div>

  <div class="card">
    <table id="tbl">
      <thead>
        <tr>
          <th>No</th>
          <th>Serial</th>
          <th>Customer</th>
          <th>Capacity (KW)</th>
          <th>Fault</th>
          <th>Today (kWh)</th>
          <th>Total (kWh)</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<script>
(function(){
  // Robust parser: handles Date/Time or date/time, dd/mm/yyyy or yyyy-mm-dd, and missing seconds
  function parseDeviceDate(entry){
    const dRaw = entry.date || entry.Date || '';
    let tRaw   = entry.time || entry.Time || '';

    if(!dRaw) return new Date('Invalid');

    // normalize date to yyyy-mm-dd
    let yyyy, mm, dd;
    if(dRaw.includes('/')){ // dd/mm/yyyy
      const [d,m,y] = dRaw.split('/');
      dd = d; mm = m; yyyy = y;
    }else{ // assume yyyy-mm-dd
      [yyyy, mm, dd] = dRaw.split('-');
    }
    if(yyyy && yyyy.length === 2) yyyy = '20' + yyyy;

    // pad seconds if missing
    if(tRaw){
      const p = tRaw.split(':');
      const h = p[0] || '00';
      const m = p[1] || '00';
      const s = p[2] || '00';
      tRaw = `${h}:${m}:${s}`;
    }else{
      tRaw = '00:00:00';
    }

    // Treat as local time; if your API is UTC, append 'Z' instead.
    return new Date(`${yyyy}-${mm}-${dd}T${tRaw}`);
  }

  (async function(){
    const qs = new URLSearchParams(location.search);
    const phone   = qs.get('phone')   || '';
    const appuser = qs.get('appuser') || '';
    const hdr = document.getElementById('hdr');
    if(!phone){ hdr.textContent = 'Missing phone.'; return; }
    hdr.textContent = `Phone: ${phone}`;

    const tbody = document.querySelector('#tbl tbody');

    try{
      const r = await fetch(`https://indexinformatics.in/get_customer_data.php?phone=${encodeURIComponent(phone)}`);
      const j = await r.json();
      if(j.status!=='success' || !Array.isArray(j.data)) throw new Error('No data');

      // Get unique inverters by serial to avoid duplicates
      const bySerial = new Map();
      j.data.forEach(e => {
        const serial = e.serial || e.Serial || '';
        if(serial && !bySerial.has(serial)) {
          bySerial.set(serial, e);
        }
      });

      // Calculate cumulative data from unique serials
      let n=1, sumCapacity=0, sumFaults=0, sumToday=0, sumTotal=0;
      bySerial.forEach(e => {
        const serial   = e.serial || e.Serial || '';
        const customer = e.customer || e.Customer || '';
        const capacity = parseFloat(e.model || e.Model || e.capacity || e.Capacity || 0) || 0;
        const fault    = parseInt(e.Fault || e.fault || 0, 10) || 0;
        const today    = parseFloat(e.Today || e.today || 0) || 0;
        const total    = parseFloat(e.Total || e.total || 0) || 0;

        sumCapacity += capacity;
        if(fault > 0) sumFaults++;
        sumToday += today;
        sumTotal += total;

        // Compute online/offline from timestamp (≤ 5 minutes = Online)
        const ts = parseDeviceDate(e);
        const diffMins = (Date.now() - ts.getTime()) / 60000;
        const isOnline = !isNaN(ts.getTime()) && diffMins <= 5;

        const dashboardHref = `dashboard.php?serial=${encodeURIComponent(serial)}`;
        const paramsHref = `settings.php?serial=${encodeURIComponent(serial)}&customer=${encodeURIComponent(customer)}&appuser=${encodeURIComponent(appuser)}`;

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${n++}</td>
          <td>${serial}</td>
          <td>${customer}</td>
          <td>${capacity.toFixed(2)}</td>
          <td>${fault}</td>
          <td>${today.toFixed(2)}</td>
          <td>${total.toFixed(2)}</td>
          <td class="${isOnline ? 'status-online' : 'status-offline'}">
            ${isOnline ? 'Online' : 'Offline'}
          </td>
          <td>
            <a class="btn btn-gray" href="${dashboardHref}">Dashboard</a>
            <a class="btn" href="${paramsHref}">Parameters</a>
          </td>
        `;
        tbody.appendChild(tr);
      });

      // Update cumulative display
      document.getElementById('cumCapacity').textContent = sumCapacity.toFixed(2) + ' KW';
      document.getElementById('cumFaults').textContent = sumFaults;
      document.getElementById('cumToday').textContent = sumToday.toFixed(2) + ' kWh';
      document.getElementById('cumTotal').textContent = sumTotal.toFixed(2) + ' kWh';

      // Totals row (no links)
      const tr = document.createElement('tr');
      tr.style.background = 'var(--primaryLight)';
      tr.style.fontWeight = '600';
      tr.innerHTML = `
        <td>Total</td><td>-</td><td>-</td><td>${sumCapacity.toFixed(2)}</td><td>${sumFaults}</td>
        <td>${sumToday.toFixed(2)}</td>
        <td>${sumTotal.toFixed(2)}</td>
        <td>-</td>
        <td>-</td>
      `;
      tbody.appendChild(tr);

    }catch(err){
      tbody.innerHTML = `<tr><td colspan="9" style="color:var(--danger);text-align:center;padding:24px">Error loading data.</td></tr>`;
    }
  })();
})();
</script>
</body>
</html>