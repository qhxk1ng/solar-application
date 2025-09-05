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

  const tbody = document.querySelector('#tbl tbody');

  // ---------- helpers ----------
  const normalizePhone = (s) => String(s ?? '').replace(/\D/g,'').replace(/^0+/, '');

  // Prefer login/apppass, then customer_id, then normalized phone for grouping
  const getCustomerKey = (e) =>
    (e.apppass ?? e.Apppass ?? e.customer_id ?? '').toString().trim()
    || normalizePhone(e.phone ?? e.Phone ?? '');

  const getPhone = (e) => (e.phone ?? e.Phone ?? '');
  const getPass  = (e) => (e.apppass ?? e.Apppass ?? '');

  const num = (v) => {
    if (typeof v === 'number' && Number.isFinite(v)) return v;
    const m = String(v ?? '').match(/-?\d+(\.\d+)?/);
    return m ? parseFloat(m[0]) : 0;
  };

  // Local unique id (fallback if phone.php can’t be parsed)
  const getLocalInverterId = (e) => {
    const preferred = ['inverter_id','inverterId','inverter_sn','serial','serial_no','Serial','SN','sn','device_id','deviceId','did','imei'];
    for (const k of preferred) {
      if (k in e) {
        const v = String(e[k] ?? '').trim();
        if (v && v !== '0' && v.length >= 5) return v;
      }
    }
    return ''; // nothing good
  };

  // ---------- count from phone.php ----------
  // Tries JSON first (phone.php?format=json or ?json=1). If not JSON, parses HTML to count table rows.
  async function fetchCountFromPhonePHP(rawPhone, dealer) {
    if (!rawPhone) return null;

    const base = `phone.php?phone=${encodeURIComponent(rawPhone)}&appuser=${encodeURIComponent(dealer)}`;

    // Try JSON variants
    const tryJson = async (url) => {
      try{
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const ct = res.headers.get('content-type') || '';
        if (!ct.includes('json')) return null;
        const j = await res.json();
        // Expect an array of rows or an object with .data array
        if (Array.isArray(j)) return j.length;
        if (j && Array.isArray(j.data)) return j.data.length;
        if (typeof j.count === 'number') return j.count;
        return null;
      }catch{ return null; }
    };

    // Try HTML and count rows
    const tryHtml = async (url) => {
      try{
        const res = await fetch(url, { headers: { 'Accept': 'text/html' } });
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');

        // Heuristics: prefer #tbl tbody tr, else any table tbody tr
        let rows = Array.from(doc.querySelectorAll('#tbl tbody tr'));
        if (rows.length === 0) rows = Array.from(doc.querySelectorAll('table tbody tr'));
        // Filter out obvious summary/total rows
        rows = rows.filter(tr => {
          const tds = tr.querySelectorAll('td');
          if (!tds.length) return false;
          const text = tr.textContent?.toLowerCase() || '';
          return !/total/i.test(text);
        });
        return rows.length || null;
      }catch{ return null; }
    };

    // Order: ?format=json -> ?json=1 -> (plain) JSON Accept -> HTML parse
    const candidates = [
      `${base}&format=json`,
      `${base}&json=1`,
      base
    ];

    // JSON attempts
    for (const u of candidates) {
      const c = await tryJson(u);
      if (typeof c === 'number') return c;
    }
    // HTML attempt (last)
    for (const u of candidates) {
      const c = await tryHtml(u);
      if (typeof c === 'number') return c;
    }
    return null;
  }

  // Simple concurrency limiter so we don’t hammer phone.php
  async function mapLimit(items, limit, mapper) {
    const ret = [];
    let i = 0;
    const runners = new Array(Math.min(limit, items.length)).fill(0).map(async () => {
      while (i < items.length) {
        const idx = i++;
        ret[idx] = await mapper(items[idx], idx);
      }
    });
    await Promise.all(runners);
    return ret;
  }

  try{
    const r = await fetch(`https://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(dealerCode)}`);
    const j = await r.json();
    if(j.status!=='success' || !Array.isArray(j.data)) throw new Error('No data');

    const rows = j.data;

    // Build groups
    const groups = new Map(); // key -> { entries:[], phone, apass }
    for (const e of rows) {
      const key = getCustomerKey(e);
      if (!groups.has(key)) groups.set(key, { entries: [], phone: getPhone(e), apass: getPass(e) });
      const g = groups.get(key);
      g.entries.push(e);
      if (!g.phone && getPhone(e)) g.phone = getPhone(e);
      if (!g.apass && getPass(e)) g.apass = getPass(e);
    }

    // For each group, ask phone.php for the count (with limit=4 concurrent)
    const groupList = Array.from(groups.values());
    const phoneCounts = await mapLimit(groupList, 4, async (g) => {
      const c = await fetchCountFromPhonePHP(g.phone, dealerCode);
      return c; // number or null
    });

    // Render
    let no = 1;
    const totals = { inverters: 0, capacity: 0, today: 0, total: 0 };

    groupList.forEach((g, idx) => {
      // Prefer phone.php count; else local unique-id count; else row count
      let count = phoneCounts[idx];
      if (count == null) {
        const ids = new Set(g.entries.map(getLocalInverterId).filter(Boolean));
        count = ids.size || g.entries.length;
      }
      totals.inverters += count;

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
          <td>${i===0 ? count : ''}</td>
          <td>${customer}</td>
          <td>${capacity.toFixed(2)}</td>
          <td>${fault}</td>
          <td>${today.toFixed(2)}</td>
          <td>${total.toFixed(2)}</td>
          <td><a class="btn btn-gray" href="${moreHref}">More</a></td>
        `;
        tbody.appendChild(tr);
      });

      // Debug visibility in console
      if (g.entries.length > 1 && (phoneCounts[idx] ?? 0) <= 1) {
        console.warn('phone.php returned <=1; falling back/local ids:', {
          phone: g.phone,
          phonePhpCount: phoneCounts[idx],
          localIds: Array.from(new Set(g.entries.map(getLocalInverterId).filter(Boolean))),
          rows: g.entries.length
        });
      }
    });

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
