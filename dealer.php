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

  // 1) Dealer name
  try{
    const r = await fetch(`get_dealer_name.php?dealer_code=${encodeURIComponent(dealerCode)}`);
    const j = await r.json();
    infoEl.innerHTML = `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> ${j.status==='success' ? (j.name ?? 'Not Found') : 'Not Found'}`;
  }catch{
    infoEl.innerHTML = `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> Error fetching name`;
  }

  // 2) Customer & inverter data
  const tbody = document.querySelector('#tbl tbody');

  try{
    const r = await fetch(`https://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(dealerCode)}`);
    const j = await r.json();
    if(j.status!=='success' || !Array.isArray(j.data)) throw new Error('No data');

    const rows = j.data;

    // --- helpers ---
    const normalizePhone = (s) => String(s ?? '').replace(/\D/g,'').replace(/^0+/, ''); // +91/091/space-safe
    const num = (v) => {
      if (typeof v === 'number' && Number.isFinite(v)) return v;
      const m = String(v ?? '').match(/-?\d+(\.\d+)?/);
      return m ? parseFloat(m[0]) : 0;
    };

    // Customer grouping key: prefer login/password (apppass), then customer_id, then normalized phone
    const getCustomerKey = (e) =>
      (e.apppass ?? e.Apppass ?? e.customer_id ?? '').toString().trim()
      || normalizePhone(e.phone ?? e.Phone ?? '');

    // Phone/password for display
    const getPhone = (e) => (e.phone ?? e.Phone ?? '');
    const getPass  = (e) => (e.apppass ?? e.Apppass ?? '');

    // Serial like phone.php (only these two keys)
    const getSerialForPhoneStyle = (e) =>
      (e.serial ?? e.Serial ?? '').toString().trim();

    // --- build groups ---
    const groups = new Map(); // key -> { entries:[], serials:Set, phone, apass }
    for (const e of rows) {
      const key = getCustomerKey(e);
      if (!groups.has(key)) {
        groups.set(key, { entries: [], serials: new Set(), phone: getPhone(e), apass: getPass(e) });
      }
      const g = groups.get(key);
      const serial = getSerialForPhoneStyle(e);
      if (serial) g.serials.add(serial);       // distinct serials only (ignore blanks)
      g.entries.push(e);

      // keep first known phone/apass for display
      if (!g.phone && getPhone(e)) g.phone = getPhone(e);
      if (!g.apass && getPass(e)) g.apass = getPass(e);
    }

    // --- render ---
    let no = 1;
    const totals = { inverters: 0, capacity: 0, today: 0, total: 0 };

    for (const [, g] of groups) {
      // ▶️ Count like phone.php:
      //    use number of DISTINCT serials; if none present, fall back to row count
      const inverterCount = (g.serials.size > 0 ? g.serials.size : g.entries.length);
      totals.inverters += inverterCount;

      g.entries.forEach((e, i) => {
        const customer = e.customer ?? e.Customer ?? '';
        const capacity = num(e.model);
        const fault    = parseInt(e.Fault ?? 0, 10) || 0;
        const today    = num(e.Today);
        const total    = num(e.Total);

        totals.capacity += capacity;
        totals.today    += today;
        totals.total    += total;

        const moreHref = `phone.php?phone=${encodeURIComponent(g.phone)}&appuser=${encodeURIComponent(dealerCode)}`;

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${no++}</td>
          <td>${i===0 ? g.phone : ''}</td>
          <td>${i===0 ? g.apass : ''}</td>
          <td>${i===0 ? inverterCount : ''}</td>
          <td>${customer}</td>
          <td>${capacity.toFixed(2)}</td>
          <td>${fault}</td>
          <td>${today.toFixed(2)}</td>
          <td>${total.toFixed(2)}</td>
          <td><a class="btn btn-gray" href="${moreHref}">More</a></td>
        `;
        tbody.appendChild(tr);
      });

      // Debug aid if you ever see "1" but expect "2+"
      if (g.entries.length > 1 && g.serials.size <= 1) {
        console.warn('Multiple entries but serials not distinct for customer', {
          phone: g.phone,
          apppass: g.apass,
          uniqueSerials: [...g.serials],
          rows: g.entries.length
        });
      }
    }

    // Total row
    const tr = document.createElement('tr');
    tr.className = 'total';
    tr.innerHTML = `
      <td>Total</td><td>-</td><td>-</td><td>${totals.inverters}</td>
      <td>-</td><td>${totals.capacity.toFixed(2)}</td><td>-</td>
      <td>${totals.today.toFixed(2)}</td><td>${totals.total.toFixed(2)}</td><td>-</td>
    `;
    tbody.appendChild(tr);

  }catch(err){
    console.error(err);
    tbody.innerHTML = `<tr><td colspan="10" style="color:var(--danger);text-align:center;padding:24px">Error loading data.</td></tr>`;
  }
})();
</script>
</body>
</html>
