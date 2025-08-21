<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Customer Inverters</title>
  <style>
    :root{
      --primary:#6C63FF; --primaryLight:rgba(108,99,255,.1);
      --text:#2D3748; --bg:#F7FAFC; --gray:#E2E8F0; --danger:#E53E3E; --success:#38A169;
    }
    *{box-sizing:border-box;font-family:'Segoe UI',-apple-system,BlinkMacSystemFont,sans-serif}
    body{margin:0;background:var(--bg);color:var(--text);padding:20px}
    .wrap{max-width:1100px;margin:0 auto}
    .header{background:var(--primary);color:#fff;padding:24px;border-radius:12px;text-align:center;margin-bottom:24px}
    .header h1{margin:0 0 6px 0;font-size:22px}
    .card{background:#fff;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.05);padding:16px}
    table{width:100%;border-collapse:collapse}
    th{background:var(--primary);color:#fff;text-align:left;padding:12px}
    td{padding:12px;border-bottom:1px solid var(--gray)}
    tr:last-child td{border-bottom:none}
    .btn{display:inline-block;padding:8px 12px;border-radius:8px;border:0;background:var(--primary);color:#fff;text-decoration:none;font-weight:600;cursor:pointer;margin-right:6px}
    .btn-gray{background:#edf2f7;color:#2D3748}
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
(async function(){
  const qs = new URLSearchParams(location.search);
  const phone   = qs.get('phone')   || '';
  const appuser = qs.get('appuser') || '';
  const hdr = document.getElementById('hdr');
  if(!phone){ hdr.textContent = 'Missing phone.'; return; }

  hdr.textContent = `Phone: ${phone}`;

  const tbody = document.querySelector('#tbl tbody');

  try{
    const r = await fetch(`http://indexinformatics.in/get_customer_data.php?phone=${encodeURIComponent(phone)}`);
    const j = await r.json();
    if(j.status!=='success' || !Array.isArray(j.data)) throw new Error('No data');

    let n=1, sumToday=0, sumTotal=0;
    j.data.forEach(e=>{
      const serial   = e.serial || e.Serial || '';
      const customer = e.customer || e.Customer || '';
      const capacity = parseFloat(e.model) || 0;
      const fault    = parseInt(e.Fault || 0,10) || 0;
      const today    = parseFloat(e.Today || 0) || 0;
      const total    = parseFloat(e.Total || 0) || 0;

      // 👇 Use the correct field your API provides (here I assume "status")
      const isOnline = (e.status==1 || e.status==="online");

      sumToday += today; sumTotal += total;

      const graphHref = `dashboard.php?serial=${encodeURIComponent(serial)}`;
      const changeHref = `write_toinverter.php?serial=${encodeURIComponent(serial)}&customer=${encodeURIComponent(customer)}&appuser=${encodeURIComponent(appuser)}`;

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
          <a class="btn btn-gray" href="${graphHref}">Graph</a>
          <a class="btn" href="${changeHref}">Change</a>
        </td>
      `;
      tbody.appendChild(tr);
    });

    // Totals row (no links)
    const tr = document.createElement('tr');
    tr.style.background = 'var(--primaryLight)';
    tr.style.fontWeight = '600';
    tr.innerHTML = `
      <td>Total</td><td>-</td><td>-</td><td>-</td><td>-</td>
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
</script>
</body>
</html>
