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
    const normalizePhone = (s) => String(s ?? '').replace(/\D/g,'').replace(/^0+/, '');

    // Prefer app/login code as customer key, then customer_id, then normalized phone.
    const getCustomerKey = (e) =>
      (e.apppass ?? e.Apppass ?? e.customer_id ?? '').toString().trim()
      || normalizePhone(e.phone ?? e.Phone ?? '');

    // Try to extract a unique per-inverter id/serial/device id/address/index.
    function getInverterId(e) {
      const preferred = [
        'inverter_id','inverterId','inverter_sn','inverterSN',
        'serial','serial_no','Serial','SN','sn',
        'device_id','deviceId','did','imei',
        'gateway_sn','gw_serial','meter_sn'
      ];
      for (const k of preferred) {
        if (k in e) {
          const v = String(e[k] ?? '').trim();
          if (v && v !== '0' && v.length >= 5) return v;
        }
      }
      // heuristic scan over all keys
      for (const k of Object.keys(e)) {
        if (/(serial|(^|_)sn($|_)|device.*id|inverter.*(id|sn)|did|imei)/i.test(k)) {
          const v = String(e[k] ?? '').trim();
          if (v && v !== '0' && v.length >= 5) return v;
        }
      }
      // last chance: address/index to avoid merging two inverters with blank serials
      for (const k of Object.keys(e)) {
        if (/(addr|address|index)$/i.test(k)) {
          const v = String(e[k] ?? '').trim();
          if (v) return `addr:${v}`;
        }
      }
      return ''; // nothing usable found
    }

    // number parser that tolerates "3.5kW", " 4 ", etc.
    const num = (v, fallback=0) => {
      if (typeof v === 'number' && Number.isFinite(v)) return v;
      const m = String(v ?? '').match(/-?\d+(\.\d+)?/);
      return m ? parseFloat(m[0]) : fallback;
    };

    // --- build groups ---
    const groups = new Map(); // key -> { entries:[], inverters:Set, phone, apass }
    for (const e of rows) {
      const key = getCustomerKey(e);
      if (!groups.has(key)) {
        groups.set(key, {
          entries: [],
          inverters: new Set(),
          phone: (e.phone ?? e.Phone ?? ''),
          apass: (e.apppass ?? e.Apppass ?? '')
        });
      }
      const g = groups.get(key);
      const invId = getInverterId(e);
      if (invId) g.inverters.add(invId);
      g.entries.push(e);
      if (!g.phone && (e.phone || e.Phone)) g.phone = (e.phone ?? e.Phone ?? '');
      if (!g.apass && (e.apppass || e.Apppass)) g.apass = (e.apppass ?? e.Apppass ?? '');
    }

    // --- render ---
    let no = 1;
    const totals = { inverters: 0, capacity: 0, today: 0, total: 0 };

    for (const [, g] of groups) {
      const inverterCount = g.inverters.size || g.entries.length; // fallback if no unique IDs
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

      // Debug aid: tells you why count stayed 1
      if (g.entries.length > 1 && g.inverters.size <= 1) {
        console.warn('Could not distinguish multiple inverters for customer:', {
          phone: g.phone, apppass: g.apass,
          idsFound: [...g.inverters],
          sample: g.entries.slice(0, 3).map(e => ({
            inverter_id: e.inverter_id || e.inverterId || e.inverter_sn,
            serial: e.serial || e.serial_no || e.Serial || e.sn || e.SN,
            device_id: e.device_id || e.deviceId || e.did
          }))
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

    // Optional: quick peek at what IDs are present overall
    console.table(
      [...groups].map(([k,g]) => ({
        customerKey: k,
        phone: g.phone,
        apppass: g.apass,
        uniqueInverters: g.inverters.size
      }))
    );

  }catch(err){
    console.error(err);
    tbody.innerHTML = `<tr><td colspan="10" style="color:var(--danger);text-align:center;padding:24px">Error loading data.</td></tr>`;
  }
})();
</script>
</body>
</html>
