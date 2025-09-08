<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manufacturer Dashboard — Customers & Inverters</title>
  <style>
    :root{
      --primary:#6C63FF; --primaryLight:rgba(108,99,255,.1);
      --text:#2D3748; --bg:#F7FAFC; --gray:#E2E8F0; --danger:#E53E3E; --success:#38A169;
    }
    *{box-sizing:border-box;font-family:'Segoe UI',-apple-system,BlinkMacSystemFont,sans-serif}
    body{margin:0;background:var(--bg);color:var(--text);padding:20px}
    .wrap{max-width:1200px;margin:0 auto}
    .header{background:var(--primary);color:#fff;padding:24px;border-radius:12px;text-align:center;margin-bottom:16px}
    .header h1{margin:0 0 6px 0;font-size:22px}
    .dealerinfo{text-align:center;font-weight:500;margin:8px 0 16px}
    .cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:16px}
    .card{background:#fff;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.05);padding:16px}
    .metric{font-size:13px;color:#4A5568}
    .metric strong{font-size:20px;display:block;color:#1A202C}
    .tabs{display:flex;gap:8px;margin:8px 0 12px}
    .tab{padding:8px 12px;border-radius:8px;background:#edf2f7;color:#2D3748;cursor:pointer;font-weight:600;border:1px solid #e2e8f0}
    .tab.active{background:var(--primary);color:#fff;border-color:var(--primary)}
    table{width:100%;border-collapse:collapse}
    th{background:var(--primary);color:#fff;text-align:left;padding:10px;font-size:14px}
    td{padding:10px;border-bottom:1px solid var(--gray);font-size:14px}
    tr:last-child td{border-bottom:none}
    .total{background:var(--primaryLight);font-weight:600}
    .btn{display:inline-block;padding:6px 10px;border-radius:8px;background:var(--primary);color:#fff;text-decoration:none;font-weight:600;cursor:pointer;border:0}
    .btn-gray{background:#edf2f7;color:#2D3748}
    .status{font-weight:600}
    .status.ok{color:var(--success)}
    .status.bad{color:var(--danger)}
    /* dropdown row styling */
    .subrow td{background:#fafbff}
    .inv-list{margin:0;padding:0;list-style:none;display:grid;gap:8px}
    .inv-item{display:flex;flex-wrap:wrap;gap:8px;align-items:center;border:1px solid var(--gray);border-radius:10px;padding:8px}
    .inv-meta{flex:1;min-width:220px}
    .toggle{padding:6px 10px;border-radius:8px;border:1px solid #cbd5e0;background:#fff;cursor:pointer;font-weight:600}
    .toggle.open{background:var(--primary);color:#fff;border-color:var(--primary)}
    @media(max-width:900px){
      .cards{grid-template-columns:repeat(2,minmax(0,1fr))}
      th,td{padding:8px;font-size:13px}
    }
    @media(max-width:640px){ .cards{grid-template-columns:1fr} }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="header">
      <h1>Manufacturer Dashboard</h1>
      <div id="dealerInfo" class="dealerinfo">Loading manufacturer…</div>
    </div>

    <div class="cards">
      <div class="card metric"><span>Total Customers</span><strong id="mCustomers">—</strong></div>
      <div class="card metric"><span>Total Inverters</span><strong id="mInverters">—</strong></div>
      <div class="card metric"><span>Online / Offline (last 5 min)</span><strong id="mOnline">—</strong></div>
    </div>

    <div class="tabs">
      <button class="tab active" id="tabCustomers">Customers</button>
      <button class="tab" id="tabInverters">All Inverters</button>
    </div>

    <!-- One row per CUSTOMER, with drop-down to list their inverters -->
    <div id="viewCustomers" class="card">
      <table id="tblCustomers">
        <thead>
          <tr>
            <th>No</th>
            <th>Phone</th>
            <th>Password</th>
            <th># Inverters</th>
            <th>Today (kWh)</th>
            <th>Total (kWh)</th>
            <th>Faulted</th>
            <th>More</th>
            <th>Inverters</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>

    <!-- Detailed list of every inverter -->
    <div id="viewInverters" class="card" style="display:none">
      <table id="tblInverters">
        <thead>
          <tr>
            <th>No</th>
            <th>Phone</th>
            <th>Password</th>
            <th>Serial</th>
            <th>Customer</th>
            <th>Capacity (KW)</th>
            <th>Fault</th>
            <th>Today (kWh)</th>
            <th>Total (kWh)</th>
            <th>Status</th>
            <th>More</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

<script>
(function(){
  // Accept multiple possible query keys for manufacturer code
  const qs = new URLSearchParams(location.search);
  const manufacturerCode =
    qs.get('manufacturer') || qs.get('muser') || qs.get('manuser') || qs.get('appuser') || '';

  const infoEl = document.getElementById('dealerInfo');
  if(!manufacturerCode){ infoEl.textContent = 'Missing manufacturer code.'; return; }

  // helpers
  const parseNum = v => { const n = Number(v); return Number.isFinite(n)? n : 0; };
  const fmt = n => Number(n||0).toFixed(2);
  const keyId = s => 'dd_' + btoa(String(s)).replace(/=+$/,'').replace(/[+/]/g,'_'); // safe id

  // phone normalization + case-insensitive pickers
  const getRawPhone = e =>
    e.phone ?? e.Phone ?? e.mobile ?? e.Mobile ?? e.phoneno ?? e.phoneNo ?? '';

  const normalizePhone = (p) => {
    const d = String(p || '').replace(/\D/g, '');
    return d.length >= 10 ? d.slice(-10) : d;
  };
  const pick = (o, ks) => { for (const k of ks) if (o?.[k]!=null && String(o[k]).trim()!=='') return o[k]; return ''; };

  // tabs
  const tabCustomers = document.getElementById('tabCustomers');
  const tabInverters = document.getElementById('tabInverters');
  const viewCustomers = document.getElementById('viewCustomers');
  const viewInverters = document.getElementById('viewInverters');
  function setTab(name){
    const c = name==='customers';
    tabCustomers.classList.toggle('active', c);
    tabInverters.classList.toggle('active', !c);
    viewCustomers.style.display = c ? '' : 'none';
    viewInverters.style.display = c ? 'none' : '';
  }
  tabCustomers.addEventListener('click', ()=>setTab('customers'));
  tabInverters.addEventListener('click', ()=>setTab('inverters'));

  // manufacturer name (try manufacturer endpoint, then fallback to dealer one)
  (async()=>{
    try{
      const tryUrls = [
        `get_manufacturer_name.php?manufacturer_code=${encodeURIComponent(manufacturerCode)}`,
        `get_dealer_name.php?dealer_code=${encodeURIComponent(manufacturerCode)}`
      ];
      let name = '';
      for (const u of tryUrls){
        try{
          const r = await fetch(u); const j = await r.json();
          if(j?.status==='success' && j?.name){ name = j.name; break; }
        }catch{}
      }
      infoEl.innerHTML = `<strong>Code:</strong> ${manufacturerCode} | <strong>Name:</strong> ${name||'—'}`;
    }catch{
      infoEl.innerHTML = `<strong>Code:</strong> ${manufacturerCode} | <strong>Name:</strong> Error fetching name`;
    }
  })();

  // load data (manufacturer-level). We try manufacturer, then fallback to appuser if needed
  (async()=>{
    const mCustomers = document.getElementById('mCustomers');
    const mInverters = document.getElementById('mInverters');
    const mOnline = document.getElementById('mOnline');

    const tbC = document.querySelector('#tblCustomers tbody');
    const tbI = document.querySelector('#tblInverters tbody');

    tbC.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:20px">Loading…</td></tr>`;
    tbI.innerHTML = `<tr><td colspan="11" style="text-align:center;padding:20px">Loading…</td></tr>`;

    try{
      async function fetchManuData(){
        // try manufacturer param first
        let r = await fetch(`https://indexinformatics.in/get_customer_data.php?manufacturer=${encodeURIComponent(manufacturerCode)}`);
        let j = await r.json();
        if(j?.status==='success' && Array.isArray(j.data) && j.data.length) return j;

        // fallback to appuser if manufacturer param not supported
        r = await fetch(`https://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(manufacturerCode)}`);
        j = await r.json();
        return j;
      }

      const j = await fetchManuData();
      if(j.status!=='success' || !Array.isArray(j.data)) throw new Error('No data');

      // group entries by NORMALIZED phone; also collect raw phone variants per group
      const groups = {};
      const now = Date.now();
      let totalInverters = 0, online = 0, offline = 0;

      j.data.forEach(e=>{
        const rawPhone = getRawPhone(e);
        const key = normalizePhone(rawPhone) || '(missing)';

        if(!groups[key]) groups[key] = {
          key,
          displayPhone: rawPhone,
          apass: '',
          count: 0,
          today: 0,
          total: 0,
          faults: 0,
          entries: [],
          rawPhones: new Set()
        };

        const today = parseNum(pick(e, ['Today','today']));
        const total = parseNum(pick(e, ['Total','total']));
        const fault = String(pick(e, ['Fault','fault']) || '');
        const apass = pick(e, ['Apppass','apppass']);

        const g = groups[key];
        g.count++;
        g.entries.push(e);
        g.today += today;
        g.total += total;
        g.faults += (fault && fault!=='0') ? 1 : 0;
        if(!g.apass) g.apass = apass;
        if(rawPhone) g.rawPhones.add(rawPhone);
        if(!g.displayPhone && rawPhone) g.displayPhone = rawPhone;

        const ds = `${pick(e,['Date','date'])} ${pick(e,['Time','time'])}`;
        const ts = Date.parse(ds.replace(' ', 'T'));
        if(Number.isFinite(ts) && (now - ts) <= 5*60*1000) online++; else offline++;
        totalInverters++;
      });

      // metrics
      const customerKeys = Object.keys(groups).filter(k=>groups[k].count>0).sort();
      mCustomers.textContent = customerKeys.length;
      mInverters.textContent = totalInverters;
      mOnline.textContent = `${online} / ${offline}`;

      // render Customers table; dropdown lazy-loads via phone API (same as phone.php)
      tbC.innerHTML = '';
      let cNo = 1;
      customerKeys.forEach(key=>{
        const g = groups[key];
        const phoneShown = g.displayPhone || key;
        const targetId = keyId(key);
        const moreHref = `phone.php?phone=${encodeURIComponent(phoneShown)}&appuser=${encodeURIComponent(manufacturerCode)}`;

        // main row
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${cNo++}</td>
          <td>${phoneShown}</td>
          <td>${g.apass || ''}</td>
          <td><span class="count" data-key="${key}">${g.count}</span></td>
          <td>${fmt(g.today)}</td>
          <td>${fmt(g.total)}</td>
          <td>${g.faults}</td>
          <td><a class="btn" href="${moreHref}">Open</a></td>
          <td><button class="toggle" data-target="${targetId}" data-key="${key}">Show</button></td>
        `;
        tbC.appendChild(tr);

        // hidden subrow (fills on first open)
        const sub = document.createElement('tr');
        sub.className = 'subrow';
        sub.id = targetId;
        sub.style.display = 'none';
        const td = document.createElement('td');
        td.colSpan = 9;
        td.innerHTML = `<div class="inv-meta">Press "Show" to load inverters…</div>`;
        sub.appendChild(td);
        tbC.appendChild(sub);
      });

      // totals row
      const cTotals = { count:0, today:0, total:0 };
      customerKeys.forEach(k=>{ cTotals.count += groups[k].count; cTotals.today += groups[k].today; cTotals.total += groups[k].total; });
      const trC = document.createElement('tr');
      trC.className = 'total';
      trC.innerHTML = `<td>Total</td><td>-</td><td>-</td><td>${cTotals.count}</td><td>${fmt(cTotals.today)}</td><td>${fmt(cTotals.total)}</td><td>-</td><td>-</td><td>-</td>`;
      tbC.appendChild(trC);

      // Toggle handling: on open, call phone API for each raw phone variant; merge by serial
      const loading = new Set(); // normalized keys loading
      tbC.addEventListener('click', async (ev)=>{
        const btn = ev.target.closest('.toggle');
        if(!btn) return;

        const id  = btn.dataset.target;
        const key = btn.dataset.key;
        const row = document.getElementById(id);
        const isOpen = row && row.style.display !== 'none';

        if(!isOpen){
          const g = groups[key];
          if(g && !g._loaded && !loading.has(key)){
            loading.add(key);
            const container = row.querySelector('td');
            container.innerHTML = `<div class="inv-meta">Loading from API…</div>`;

            const bySerial = new Map(); // serial -> record
            try{
              const variants = Array.from(g.rawPhones);
              await Promise.all(variants.map(async rawPhone=>{
                const url = `https://indexinformatics.in/get_customer_data.php?phone=${encodeURIComponent(rawPhone)}`;
                const r = await fetch(url);
                const jj = await r.json();
                if(jj?.status==='success' && Array.isArray(jj.data)){
                  jj.data.forEach(rec=>{
                    const serial = String(pick(rec,['serial','Serial'])||'');
                    if(serial && !bySerial.has(serial)) bySerial.set(serial, rec);
                  });
                }
              }));

              // Build DOM list (safe)
              const ul = document.createElement('ul'); ul.className='inv-list';
              const list = Array.from(bySerial.values()).sort((a,b)=>{
                const as = String(pick(a,['serial','Serial'])||'');
                const bs = String(pick(b,['serial','Serial'])||'');
                return as.localeCompare(bs);
              });

              list.forEach(e=>{
                const serial   = String(pick(e,['serial','Serial'])||'');
                const customer = String(pick(e,['customer','Customer'])||'');
                const capacity = parseNum(pick(e,['model','Model','capacity','Capacity'])||0);
                const today    = parseNum(pick(e,['today','Today'])||0);
                const total    = parseNum(pick(e,['total','Total'])||0);

                const li = document.createElement('li'); li.className='inv-item';
                const meta = document.createElement('div'); meta.className='inv-meta';
                meta.textContent = `${serial} — ${customer || '—'} — ${capacity.toFixed(2)} kW — Today: ${today.toFixed(2)} kWh — Total: ${total.toFixed(2)} kWh`;

                const actions = document.createElement('div'); actions.className='inv-actions';
                const aDash = document.createElement('a'); aDash.className='btn btn-gray'; aDash.href=`dashboard.php?serial=${encodeURIComponent(serial)}`; aDash.textContent='Dashboard';
                const aSet  = document.createElement('a'); aSet.className='btn'; aSet.href=`settings.php?serial=${encodeURIComponent(serial)}&customer=${encodeURIComponent(customer)}&appuser=${encodeURIComponent(manufacturerCode)}`; aSet.textContent='Settings';
                actions.appendChild(aDash); actions.appendChild(aSet);

                li.appendChild(meta); li.appendChild(actions);
                ul.appendChild(li);
              });

              if(ul.children.length===0){
                const empty = document.createElement('li'); empty.textContent='No inverters.'; ul.appendChild(empty);
              }

              container.innerHTML = '';
              container.appendChild(ul);

              // Update the count cell from API results (unique serials)
              const countEl = tbC.querySelector(`.count[data-key="${key}"]`);
              if(countEl) countEl.textContent = bySerial.size;

              g._loaded = true;
            }catch(err){
              container.innerHTML = `<div class="inv-meta" style="color:#E53E3E">Error loading from phone API.</div>`;
              console.error(err);
            }finally{
              loading.delete(key);
            }
          }
        }

        // toggle visibility
        if(row){
          row.style.display = isOpen ? 'none' : '';
          btn.classList.toggle('open', !isOpen);
          btn.textContent = isOpen ? 'Show' : 'Hide';
        }
      });

      // render All Inverters table (manufacturer dataset)
      tbI.innerHTML = '';
      let iNo = 1;
      j.data.forEach(e=>{
        const phone = String(getRawPhone(e) || '');
        const apass = String(pick(e,['Apppass','apppass']) || '');
        const serial = String(pick(e,['serial','Serial']) || '');
        const customer = String(pick(e,['customer','Customer']) || '');
        const capacity = parseNum(pick(e,['model','Model','capacity','Capacity']) || 0);
        const today = parseNum(pick(e,['Today','today']) || 0);
        const total = parseNum(pick(e,['Total','total']) || 0);
        const ds = `${pick(e,['Date','date'])} ${pick(e,['Time','time'])}`;
        const ts = Date.parse(ds.replace(' ', 'T'));
        const status = Number.isFinite(ts) && (Date.now() - ts) <= 5*60*1000 ? 'Online' : 'Offline';
        const more = `phone.php?phone=${encodeURIComponent(phone)}&appuser=${encodeURIComponent(manufacturerCode)}`;
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${iNo++}</td>
          <td>${phone}</td>
          <td>${apass}</td>
          <td>${serial}</td>
          <td>${customer}</td>
          <td>${capacity.toFixed(2)}</td>
          <td>${String(pick(e,['Fault','fault'])||'')}</td>
          <td>${today.toFixed(2)}</td>
          <td>${total.toFixed(2)}</td>
          <td class="status ${status==='Online'?'ok':'bad'}">${status}</td>
          <td>
            <a class="btn btn-gray" href="dashboard.php?serial=${encodeURIComponent(serial)}">Dashboard</a>
            <a class="btn" href="${more}">Open</a>
          </td>
        `;
        tbI.appendChild(tr);
      });

    }catch(err){
      tbC.innerHTML = `<tr><td colspan="9" style="color:#E53E3E;text-align:center;padding:24px">Error loading data.</td></tr>`;
      tbI.innerHTML = `<tr><td colspan="11" style="color:#E53E3E;text-align:center;padding:24px">Error loading data.</td></tr>`;
      console.error(err);
    }
  })();
})();
</script>
</body>
</html>
