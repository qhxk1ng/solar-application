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
    body{
      margin:0;
      background:linear-gradient(135deg, #0a1e3d 0%, #1a3a5c 50%, #0a1e3d 100%);
      color:var(--text);
      padding:20px;
      overflow-x:hidden;
      position:relative;
      min-height:100vh;
      animation:fadeIn 0.6s ease-in;
    }
    @keyframes fadeIn{
      from{opacity:0}
      to{opacity:1}
    }
    @keyframes fadeOut{
      from{opacity:1}
      to{opacity:0}
    }
    body.fade-out{
      animation:fadeOut 0.4s ease-out forwards;
    }
    .wrap{
      max-width:1100px;
      margin:0 auto;
      position:relative;
      z-index:10;
    }
    /* Glassmorphism styles */
    .header{
      background:rgba(0,194,255,0.15);
      backdrop-filter:blur(20px);
      -webkit-backdrop-filter:blur(20px);
      border:1px solid rgba(0,194,255,0.3);
      color:var(--text);
      padding:24px;
      border-radius:16px;
      text-align:center;
      margin-bottom:24px;
      box-shadow:0 8px 32px rgba(0,194,255,0.1);
    }
    .header h1{margin:0 0 6px 0;font-size:22px;font-weight:700;color:#00C2FF}
    .header p{margin:0;opacity:0.9}
    .card{
      background:rgba(26,45,77,0.4);
      backdrop-filter:blur(20px);
      -webkit-backdrop-filter:blur(20px);
      border:1px solid rgba(255,255,255,0.1);
      border-radius:16px;
      box-shadow:0 8px 32px rgba(0,0,0,0.3);
      padding:16px;
    }
    table{width:100%;border-collapse:collapse}
    th{
      background:rgba(0,194,255,0.2);
      backdrop-filter:blur(10px);
      -webkit-backdrop-filter:blur(10px);
      color:var(--text);
      text-align:left;
      padding:12px;
      font-weight:700;
      border-bottom:1px solid rgba(0,194,255,0.3);
    }
    td{
      padding:12px;
      border-bottom:1px solid rgba(255,255,255,0.05);
      color:var(--text);
    }
    tr:last-child td{border-bottom:none}
    tr:hover td{
      background:rgba(0,194,255,0.05);
    }
    .btn{
      display:inline-block;
      padding:8px 12px;
      border-radius:8px;
      border:1px solid rgba(0,194,255,0.4);
      background:rgba(0,194,255,0.2);
      backdrop-filter:blur(10px);
      -webkit-backdrop-filter:blur(10px);
      color:var(--text);
      text-decoration:none;
      font-weight:600;
      cursor:pointer;
      margin-right:6px;
      transition:all 0.3s ease;
    }
    .btn:hover{
      background:rgba(0,194,255,0.3);
      border-color:rgba(0,194,255,0.6);
      transform:translateY(-2px);
    }
    .btn-gray{
      background:rgba(44,63,99,0.4);
      color:var(--text);
      border:1px solid rgba(255,255,255,0.2);
    }
    .btn-gray:hover{
      background:rgba(44,63,99,0.6);
      border-color:rgba(255,255,255,0.3);
    }
    .status-online{color:#48bb78;font-weight:600;text-shadow:0 0 10px rgba(72,187,120,0.5)}
    .status-offline{color:#fc8181;font-weight:600;text-shadow:0 0 10px rgba(252,129,129,0.5)}
    @media(max-width:768px){
      body{padding:12px}
      .header h1{font-size:18px}
      .header{padding:16px}
      .card{padding:12px;overflow-x:auto}
      table{font-size:13px}
      th,td{padding:8px;font-size:13px;white-space:nowrap}
      .btn{padding:6px 10px;font-size:12px;margin:2px}
      .wrap{max-width:100%}
    }
    @media(max-width:480px){
      body{padding:8px}
      .header h1{font-size:16px}
      .header{padding:12px}
      table{font-size:12px}
      th,td{padding:6px;font-size:12px}
      .btn{padding:5px 8px;font-size:11px}
    }
    /* Page Transition Effects */
    .page-transition {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: linear-gradient(45deg, #0a0e1a, #1a2d4d);
      z-index: 9999;
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      visibility: hidden;
      transition: all 0.5s ease;
    }
    .page-transition.active {
      opacity: 1;
      visibility: visible;
    }
    .transition-loader {
      width: 50px;
      height: 50px;
      border: 3px solid rgba(0,194,255,0.3);
      border-top: 3px solid #00C2FF;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    body.transitioning {
      overflow: hidden;
    }
  </style>
</head>
<body>
<!-- Page Transition Overlay -->
<div class="page-transition" id="pageTransition">
  <div class="transition-loader"></div>
</div>
<div class="wrap">
  <div class="header" style="position:relative;">
    <h1>Customer Inverters</h1>
    <p id="hdr">Loading…</p>
    <div style="margin-top:10px;">
      <a href="lookup_inverter.php" class="btn" style="font-size:12px; padding:6px 12px; border-radius:6px; background:rgba(0,194,255,0.25); text-decoration:none; display:inline-block;">
        🔍 Search by Inverter Serial
      </a>
    </div>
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
  // Robust parser: handles last_update, Date/Time or date/time, dd/mm/yyyy or yyyy-mm-dd, and missing seconds
  function parseDeviceDate(entry){
    const lu = entry.last_update || entry.lastupdate || entry.Last_Update || entry.updated_at;
    if (lu) {
      const dt = new Date(String(lu).replace(' ', 'T'));
      if (!isNaN(dt.getTime())) return dt;
    }

    const dRaw = entry.date || entry.Date || '';
    let tRaw   = entry.time || entry.Time || '';

    if(!dRaw) return new Date('Invalid');

    // normalize date to yyyy-mm-dd
    let yyyy, mm, dd;
    if(dRaw.includes('/')){ // dd/mm/yyyy or yyyy/mm/dd
      const parts = dRaw.split('/');
      if (parts[0].length === 4) { yyyy = parts[0]; mm = parts[1]; dd = parts[2]; }
      else { dd = parts[0]; mm = parts[1]; yyyy = parts[2]; }
    } else if (dRaw.includes('-')) {
      const parts = dRaw.split('-');
      if (parts[0].length === 4) { yyyy = parts[0]; mm = parts[1]; dd = parts[2]; }
      else { dd = parts[0]; mm = parts[1]; yyyy = parts[2]; }
    } else {
      return new Date('Invalid');
    }
    if(yyyy && yyyy.length === 2) yyyy = '20' + yyyy;
    dd = String(dd).padStart(2, '0');
    mm = String(mm).padStart(2, '0');

    if(tRaw){
      const p = tRaw.split(':');
      const h = String(p[0] || '00').padStart(2, '0');
      const m = String(p[1] || '00').padStart(2, '0');
      const s = String(p[2] || '00').padStart(2, '0');
      tRaw = `${h}:${m}:${s}`;
    }else{
      tRaw = '00:00:00';
    }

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

        // When database telemetry record exists for serial, mark system Online
        const isOnline = true;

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
            <button class="btn" style="background:rgba(229,62,62,0.25); border-color:rgba(229,62,62,0.4); color:#FEB2B2;" onclick="unlinkInverter('${serial}', '${phone}')">Unlink</button>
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
  }

  window.unlinkInverter = async function(serial, phone) {
    if (!confirm(`Are you sure you want to unlink inverter ${serial} from this account (+91 ${phone})?\n\nAn SMS OTP will be sent to the registered mobile number to authorize this action.`)) return;
    
    try {
      // 1. Request Unlink OTP
      const reqRes = await fetch('delete_inverter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ serial: serial, phone: phone, action: 'request_unlink_otp' })
      });
      const reqData = await reqRes.json();
      
      if (reqData.is_unclaimed) {
        // Direct unlink if no phone attached
        const directRes = await fetch('delete_inverter.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ serial: serial, action: 'unlink' })
        });
        const directData = await directRes.json();
        alert(directData.message || 'Inverter unlinked successfully!');
        location.reload();
        return;
      }

      if (!reqData.success) {
        alert(`Failed to send verification OTP: ${reqData.message || 'Unknown error'}`);
        return;
      }

      const otp = prompt(`Verification code sent to ${reqData.masked_phone || ('+91 ' + phone)}.\n\nPlease enter the 6-digit OTP to authorize unlinking inverter ${serial}:`);
      if (!otp || otp.trim().length < 4) {
        alert('Unlinking cancelled: No valid OTP entered.');
        return;
      }

      // 2. Verify OTP and Unlink
      const vRes = await fetch('delete_inverter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          serial: serial,
          phone: phone,
          action: 'verify_and_unlink',
          otp: otp.trim(),
          session_id: reqData.session_id || ''
        })
      });
      const vData = await vRes.json();
      if (vData.status === 'success' || vData.success === true) {
        alert(`✅ ${vData.message || `Inverter ${serial} successfully unlinked!`}`);
        location.reload();
      } else {
        alert(`❌ Failed to unlink: ${vData.message || 'Invalid OTP code.'}`);
      }
    } catch(e) {
      alert(`Network error: ${e}`);
    }
  };

  loadData();
})();
</script>
</body>
</html>