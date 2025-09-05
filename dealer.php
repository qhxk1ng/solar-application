<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dealer Dashboard</title>
  <style>
    :root{
      --primary:#6C63FF; --primaryLight:rgba(108,99,255,.1);
      --text:#2D3748; --bg:#F7FAFC; --gray:#E2E8F0; --danger:#E53E3E;
    }
    *{box-sizing:border-box;font-family:'Segoe UI',-apple-system,BlinkMacSystemFont,sans-serif}
    body{margin:0;background:var(--bg);color:var(--text);padding:20px}
    .wrap{max-width:1200px;margin:0 auto}
    .header{background:var(--primary);color:#fff;padding:24px;border-radius:12px;text-align:center;margin-bottom:24px}
    .header h1{margin:0 0 8px 0;font-size:24px}
    .card{background:#fff;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.05);padding:16px}
    table{width:100%;border-collapse:collapse}
    th{background:var(--primary);color:#fff;text-align:left;padding:12px}
    td{padding:12px;border-bottom:1px solid var(--gray)}
    tr:last-child td{border-bottom:none}
    .total{background:var(--primaryLight);font-weight:600}
    .btn{display:inline-block;padding:8px 12px;border-radius:8px;border:0;background:var(--primary);color:#fff;text-decoration:none;font-weight:600;cursor:pointer}
    .btn:focus,.btn:hover{filter:brightness(.95)}
    .btn-gray{background:#edf2f7;color:#2D3748}
    .dealerinfo{text-align:center;font-weight:500;margin:16px 0}
    .customer-group {background-color: #f0f0f0;}
    @media(max-width:768px){th,td{padding:8px;font-size:14px}}
  </style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>Dealer Dashboard</h1>
    <p>Inverter Overview</p>
  </div>

  <div id="dealerInfo" class="dealerinfo">Loading dealer information…</div>

  <div class="card">
    <table id="tbl">
      <thead>
        <tr>
          <th>No</th>
          <th>Phone</th>
          <th>Password</th>
          <th># Inverters</th>
          <th>Serial</th>
          <th>Customer</th>
          <th>Capacity (KW)</th>
          <th>Fault</th>
          <th>Today (kWh)</th>
          <th>Total (kWh)</th>
          <th>More</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<script>
(async function(){
  const qs = new URLSearchParams(location.search);
  const dealerCode = qs.get('appuser') || '';

  const infoEl = document.getElementById('dealerInfo');
  if(!dealerCode){ infoEl.textContent = 'Missing dealer code.'; return; }

  // dealer name
  try{
    const r = await fetch(`get_dealer_name.php?dealer_code=${encodeURIComponent(dealerCode)}`);
    const j = await r.json();
    infoEl.innerHTML = `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> ${j.status==='success' ? j.name : 'Not Found'}`;
  }catch{
    infoEl.innerHTML = `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> Error fetching name`;
  }

  // data
  const tbody = document.querySelector('#tbl tbody');
  try{
    const r = await fetch(`https://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(dealerCode)}`);
    const j = await r.json();
    if(j.status!=='success' || !Array.isArray(j.data)) throw new Error('No data');

    // group by phone
    const groups = {};
    j.data.forEach(e=>{
      const phone = e.phone || e.Phone || '';
      if(!groups[phone]) groups[phone] = {count:0, entries:[]};
      groups[phone].count++;
      groups[phone].entries.push(e);
    });

    let no=1;
    const totals = {count:0, capacity:0, today:0, total:0};
    
    // Sort phone numbers for consistent ordering
    const sortedPhones = Object.keys(groups).sort();
    
    sortedPhones.forEach(phone=>{
      const group = groups[phone];
      
      // Add a header row for this customer group
      const headerRow = document.createElement('tr');
      headerRow.className = 'customer-group';
      headerRow.innerHTML = `
        <td colspan="11" style="font-weight:bold;background-color:#e6eeff;">
          Customer: ${group.entries[0].customer || group.entries[0].Customer || 'N/A'} | 
          Phone: ${phone} | 
          Inverters: ${group.count}
        </td>
      `;
      tbody.appendChild(headerRow);
      
      // Add each inverter for this customer
      group.entries.forEach((e, i)=>{
        const serial   = e.serial || e.Serial || '';
        const customer = e.customer || e.Customer || '';
        const apass    = e.Apppass || e.apppass || '';
        const capacity = parseFloat(e.model) || 0;
        const fault    = parseInt(e.Fault || 0,10) || 0;
        const today    = parseFloat(e.Today || 0) || 0;
        const total    = parseFloat(e.Total || 0) || 0;

        totals.count++; totals.capacity += capacity; totals.today += today; totals.total += total;

        const moreHref = `phone.php?phone=${encodeURIComponent(phone)}&appuser=${encodeURIComponent(dealerCode)}`;

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${no++}</td>
          <td>${i===0 ? phone : ''}</td>
          <td>${i===0 ? apass : ''}</td>
          <td>${i===0 ? group.count : ''}</td>
          <td>${serial}</td>
          <td>${customer}</td>
          <td>${capacity.toFixed(2)}</td>
          <td>${fault}</td>
          <td>${today.toFixed(2)}</td>
          <td>${total.toFixed(2)}</td>
          <td><a class="btn btn-gray" href="${moreHref}">More</a></td>
        `;
        tbody.appendChild(tr);
      });
    });

    // total row (no links)
    const tr = document.createElement('tr');
    tr.className = 'total';
    tr.innerHTML = `
      <td>Total</td><td>-</td><td>-</td><td>${totals.count}</td>
      <td>-</td><td>-</td><td>${totals.capacity.toFixed(2)}</td><td>-</td>
      <td>${totals.today.toFixed(2)}</td><td>${totals.total.toFixed(2)}</td><td>-</td>
    `;
    tbody.appendChild(tr);
  }catch(err){
    console.error('Error loading data:', err);
    tbody.innerHTML = `<tr><td colspan="11" style="color:${getComputedStyle(document.documentElement).getPropertyValue('--danger')};text-align:center;padding:24px">Error loading data.</td></tr>`;
  }
})();
</script>
</body>
</html>
