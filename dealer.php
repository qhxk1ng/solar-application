<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dealer Dashboard — Customers & Inverters</title>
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
      <h1>Dealer Dashboard</h1>
      <div id="dealerInfo" class="dealerinfo">Loading dealer…</div>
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
  const qs = new URLSearchParams(location.search);
  const dealerCode = qs.get('appuser') || '';

  const infoEl = document.getElementById('dealerInfo');
  if(!dealerCode){ infoEl.textContent = 'Missing dealer code.'; return; }

  // helpers
  const parseNum = v => { const n = Number(v); return Number.isFinite(n)? n : 0; };
  const fmt = n => Number(n||0).toFixed(2);
  const keyId = s => 'dd_' + btoa(String(s)).replace(/=+$/,'').replace(/[+/]/g,'_'); // safe id from key
  const bySerial = e => String(e.serial||e.Serial||'');
  const getRawPhone = e => e.phone ?? e.Phone ?? e.mobile ?? e.Mobile ?? e.phoneno ?? e.phoneNo ?? '';
  const normalizePhone = (p) => { const d = String(p||'').replace(/\D/g,''); return d.length>=10 ? d.slice(-10) : d; };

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

  // dealer name
  (async()=>{
    try{
      const r = await fetch(`get_dealer_name.php?dealer_code=${encodeURIComponent(dealerCode)}`);
      const j = await r.json();
      infoEl.innerHTML = `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> ${j.status==='success' ? (j.name||'—') : 'Not Found'}`;
    }catch{
      infoEl.innerHTML = `<strong>Dealer Code:</strong> ${dealerCode} | <strong>Name:</strong> Error fetching name`;
    }
  })();

  // load data for this dealer (server filters by appuser)
  (async()=>{
    const mCustomers = document.getElementById('mCustomers');
    const mInverters = document.getElementById('mInverters');
    const mOnline = document.getElementById('mOnline');

    const tbC = document.querySelector('#tblCustomers tbody');
    const tbI = document.querySelector('#tblInverters tbody');

    tbC.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:20px">Loading…</td></tr>`;
    tbI.innerHTML = `<tr><td colspan="11" style="text-align:center;padding:20px">Loading…</td></tr>`;

    try{
      const r = await fetch(`https://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(dealerCode)}`);
      const j = await r.json();
      if(j.status!=='success' || !Array.isArray(j.data)) throw new Error('No data');

      // group entries by NORMALIZED phone (to collapse 0/+91/space formats)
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

        const today = parseNum(e.Today || e.today || 0);
        const total = parseNum(e.Total || e.total || 0);
        const fault = (e.Fault ?? e.fault ?? '').toString();
        const apass = e.Apppass || e.apppass || '';

        const g = groups[key];
        g.count++;
        g.entries.push(e);
        g.today += today;
        g.total += total;
        g.faults += (fault && fault!=='0') ? 1 : 0;
        if(!g.apass) g.apass = apass;
        if(rawPhone) g.rawPhones.add(rawPhone);
        if(!g.displayPhone && rawPhone) g.displayPhone = rawPhone;

        const ds = (e.Date||e.date||'') + ' ' + (e.Time||e.time||'');
        const ts = Date.parse(ds.replace(' ', 'T'));
        if(Number.isFinite(ts) && (now - ts) <= 5*60*1000) online++; else offline++;
        totalInverters++;
      });

      // metrics
      const customerKeys = Object.keys(groups).filter(k=>groups[k].count>0).sort();
      mCustomers.textContent = customerKeys.length;
      mInverters.textContent = totalInverters;
      mOnline.textContent = `${online} / ${offline}`;

      // render Customers table (main rows + lazy dropdown per customer using PHONE API)
      tbC.innerHTML = '';
      let cNo = 1;
      customerKeys.forEach(key=>{
        const g = groups[key];
        const phoneShown = g.displayPhone || key;
        const targetId = keyId(key);
        const moreHref = `phone.php?phone=${encodeURIComponent(phoneShown)}&appuser=${encodeURIComponent(dealerCode)}`;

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

        // hidden subrow (to be filled when user clicks Show)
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

      // totals row for Customers
      const cTotals = { count:0, today:0, total:0 };
      customerKeys.forEach(k=>{ cTotals.count += groups[k].count; cTotals.today += groups[k].today; cTotals.total += groups[k].total; });
      const trC = document.createElement('tr');
      trC.className = 'total';
      trC.innerHTML = `<td>Total</td><td>-</td><td>-</td><td>${cTotals.count}</td><td>${fmt(cTotals.today)}</td><td>${fmt(cTotals.total)}</td><td>-</td><td>-</td><td>-</td>`;
      tbC.appendChild(trC);

      // Toggle handling: when opening, fetch via PHONE API and render
      tbC.addEventListener('click', async (ev)=>{
        const btn = ev.target.closest('.toggle');
        if(!btn) return;

        const id  = btn.dataset.target;
        const key = btn.dataset.key;
        const row = document.getElementById(id);
        const isOpen = row && row.style.display !== 'none';

        if(!isOpen){
          // first open → lazy load using phone API
          const g = groups[key];
          if(g && !g._loaded){
            const container = row.querySelector('td');
            container.innerHTML = `<div class="inv-meta">Loading from API…</div>`;

            // Call phone API for *each raw phone variant* seen under this normalized key, then merge by serial
            const variants = Array.from(g.rawPhones);
            const resultsMap = new Map(); // serial -> record

            try{
              await Promise.all(variants.map(async rawPhone=>{
                const r = await fetch(`https://indexinformatics.in/get_customer_data.php?phone=${encodeURIComponent(rawPhone)}`);
                const j = await r.json();
                if(j && j.status==='success' && Array.isArray(j.data)){
                  j.data.forEach(rec=>{
                    const serial = bySerial(rec);
                    if(serial && !resultsMap.has(serial)) resultsMap.set(serial, rec);
                  });
                }
              }));

              // Build DOM list (safe)
              const ul = document.createElement('ul'); ul.className='inv-list';
              const list = Array.from(resultsMap.values()).sort((a,b)=>bySerial(a).localeCompare(bySerial(b)));

              list.forEach(e=>{
                const serial   = e.serial || e.Serial || '';
                const customer = e.customer || e.Customer || '';
                const capacity = parseNum(e.model || e.capacity || 0);
                const today    = parseNum(e.Today || e.today || 0);
                const total    = parseNum(e.Total || e.total || 0);

                const li = document.createElement('li'); li.className='inv-item';
                const meta = document.createElement('div'); meta.className='inv-meta';
                meta.textContent = `${serial} — ${customer || '—'} — ${capacity.toFixed(2)} kW — Today: ${today.toFixed(2)} kWh — Total: ${total.toFixed(2)} kWh`;

                const actions = document.createElement('div'); actions.className='inv-actions';
                const aDash = document.createElement('a'); aDash.className='btn btn-gray'; aDash.href=`dashboard.php?serial=${encodeURIComponent(serial)}`; aDash.textContent='Dashboard';
                const aSet  = document.createElement('a'); aSet.className='btn'; aSet.href=`settings.php?serial=${encodeURIComponent(serial)}&customer=${encodeURIComponent(customer)}&appuser=${encodeURIComponent(dealerCode)}`; aSet.textContent='Settings';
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
              if(countEl) countEl.textContent = resultsMap.size;

              g._loaded = true;
            }catch(err){
              container.innerHTML = `<div class="inv-meta" style="color:#E53E3E">Error loading from phone API.</div>`;
              console.error(err);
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

      // render All Inverters table (dealer dataset)
      tbI.innerHTML = '';
      let iNo = 1;
      j.data.forEach(e=>{
        const phone = e.phone || e.Phone || '';
        const apass = e.Apppass || e.apppass || '';
        const serial = e.serial || e.Serial || '';
        const customer = e.customer || e.Customer || '';
        const capacity = parseNum(e.model || e.capacity || 0);
        const today = parseNum(e.Today || e.today || 0);
        const total = parseNum(e.Total || e.total || 0);
        const fault = (e.Fault ?? e.fault ?? '').toString();
        const ds = (e.Date||e.date||'') + ' ' + (e.Time||e.time||'');
        const ts = Date.parse(ds.replace(' ', 'T'));
        const status = Number.isFinite(ts) && (Date.now() - ts) <= 5*60*1000 ? 'Online' : 'Offline';
        const more = `phone.php?phone=${encodeURIComponent(phone)}&appuser=${encodeURIComponent(dealerCode)}`;
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${iNo++}</td>
          <td>${phone}</td>
          <td>${apass}</td>
          <td>${serial}</td>
          <td>${customer}</td>
          <td>${capacity.toFixed(2)}</td>
          <td>${fault}</td>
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
