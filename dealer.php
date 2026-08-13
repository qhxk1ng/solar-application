<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dealer Dashboard — Customers & Inverters</title>
  <style>
    :root{
      --primary:#0A1E3D; --accent:#00C2FF; --card:#1A2D4D;
      --text:#FFFFFF; --bg:#0A1E3D; --gray:#2C3F63; --danger:#E53E3E; --success:#38A169;
      --light-gray:#132644; --primaryLight:rgba(0,194,255,.1);
    }
    *{box-sizing:border-box;font-family:'Segoe UI',-apple-system,BlinkMacSystemFont,sans-serif}
    body{
      margin:0;
      background:#0a0e1a;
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
    /* Video Background */
    .video-bg{
      position:fixed;
      top:0;
      left:0;
      width:100%;
      height:100%;
      z-index:0;
      overflow:hidden;
    }
    .video-bg video{
      position:absolute;
      top:50%;
      left:50%;
      min-width:100%;
      min-height:100%;
      width:auto;
      height:auto;
      transform:translate(-50%,-50%);
      object-fit:cover;
      opacity:0.3;
    }
    .wrap{max-width:1200px;margin:0 auto;position:relative;z-index:10}
    .header{
      background:rgba(0,194,255,0.15);
      backdrop-filter:blur(20px);
      -webkit-backdrop-filter:blur(20px);
      border:1px solid rgba(0,194,255,0.3);
      color:var(--text);
      padding:24px;
      border-radius:16px;
      text-align:center;
      margin-bottom:16px;
      box-shadow:0 8px 32px rgba(0,194,255,0.1);
    }
    .header h1{margin:0 0 6px 0;font-size:22px;font-weight:700;color:#00C2FF}
    .dealerinfo{text-align:center;font-weight:500;margin:8px 0 16px;color:var(--text)}
    .cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:16px}
    .card{
      background:rgba(26,45,77,0.4);
      backdrop-filter:blur(20px);
      -webkit-backdrop-filter:blur(20px);
      border:1px solid rgba(255,255,255,0.1);
      border-radius:16px;
      box-shadow:0 8px 32px rgba(0,0,0,0.3);
      padding:16px;
    }
    .metric{font-size:13px;color:rgba(255,255,255,.7)}
    .metric strong{font-size:20px;display:block;color:var(--text)}
    .tabs{display:flex;gap:8px;margin:8px 0 12px}
    .tab{
      padding:8px 12px;
      border-radius:8px;
      background:rgba(19,38,68,0.6);
      backdrop-filter:blur(10px);
      -webkit-backdrop-filter:blur(10px);
      color:var(--text);
      cursor:pointer;
      font-weight:600;
      border:1px solid rgba(255,255,255,0.2);
      transition:all 0.3s ease;
    }
    .tab.active{
      background:rgba(0,194,255,0.2);
      backdrop-filter:blur(10px);
      -webkit-backdrop-filter:blur(10px);
      color:var(--text);
      border-color:rgba(0,194,255,0.4);
    }
    table{width:100%;border-collapse:collapse}
    th{
      background:rgba(0,194,255,0.2);
      backdrop-filter:blur(10px);
      -webkit-backdrop-filter:blur(10px);
      color:var(--text);
      text-align:left;
      padding:10px;
      font-size:14px;
      font-weight:700;
      border-bottom:1px solid rgba(0,194,255,0.3);
    }
    td{
      padding:10px;
      border-bottom:1px solid rgba(255,255,255,0.05);
      font-size:14px;
      color:var(--text);
    }
    tr:hover td{
      background:rgba(0,194,255,0.05);
    }
    tr:last-child td{border-bottom:none}
    .total{background:var(--primaryLight);font-weight:600}
    .btn{
      display:inline-block;
      padding:6px 10px;
      border-radius:8px;
      border:1px solid rgba(0,194,255,0.4);
      background:rgba(0,194,255,0.2);
      backdrop-filter:blur(10px);
      -webkit-backdrop-filter:blur(10px);
      color:var(--text);
      text-decoration:none;
      font-weight:600;
      cursor:pointer;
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
    .status{font-weight:600}
    .status.ok{color:#48bb78;text-shadow:0 0 10px rgba(72,187,120,0.5)}
    .status.bad{color:#fc8181;text-shadow:0 0 10px rgba(252,129,129,0.5)}
    /* dropdown row styling */
    .subrow td{background:#fafbff}
    .inv-list{margin:0;padding:0;list-style:none;display:grid;gap:8px}
    .inv-item{display:flex;flex-wrap:wrap;gap:8px;align-items:center;border:1px solid var(--gray);border-radius:10px;padding:8px}
    .inv-meta{flex:1;min-width:220px}
    .toggle{padding:6px 10px;border-radius:8px;border:1px solid #cbd5e0;background:#fff;cursor:pointer;font-weight:600}
    .toggle.open{background:var(--primary);color:#fff;border-color:var(--primary)}
    @media(max-width:900px){
      body{padding:12px}
      .cards{grid-template-columns:repeat(2,minmax(0,1fr))}
      th,td{padding:8px;font-size:13px}
      .header{padding:16px}
      .header h1{font-size:20px}
    }
    @media(max-width:640px){
      body{padding:8px}
      .cards{grid-template-columns:1fr}
      .header{padding:12px}
      .header h1{font-size:18px}
      .card{padding:12px}
    }
  </style>
</head>
<body>
  <!-- Video Background -->
  <div class="video-bg">
    <video autoplay muted loop playsinline preload="auto" onloadeddata="this.play()" onended="this.play()">
      <source src="1851190-uhd_3840_2160_25fps.mp4" type="video/mp4">
      Your browser does not support the video tag.
    </video>
  </div>
  <div class="wrap">
    <div class="header">
      <h1>Installer Dashboard</h1>
      <div id="dealerInfo" class="dealerinfo">Loading installer…</div>
    </div>

    <div class="cards">
      <div class="card metric"><span>Total Customers</span><strong id="mCustomers">—</strong></div>
      <div class="card metric"><span>Total Inverters</span><strong id="mInverters">—</strong></div>
      <div class="card metric"><span>Online / Offline (last 5 min)</span><strong id="mOnline">—</strong></div>
    </div>

    <div class="tabs">
      <button class="tab active" id="tabCustomers">Customers</button>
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
            <th>Capacity (KW)</th>
            <th>Faulted</th>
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
  if(!dealerCode){ infoEl.textContent = 'Missing installer code.'; return; }

  // helpers
  const parseNum = v => { const n = Number(v); return Number.isFinite(n)? n : 0; };
  const fmt = n => Number(n||0).toFixed(2);
  const keyId = s => 'dd_' + btoa(String(s)).replace(/=+$/,'').replace(/[+/]/g,'_'); // safe id from key
  const bySerial = e => String(e.serial||e.Serial||'');
  const getRawPhone = e => e.phone ?? e.Phone ?? e.mobile ?? e.Mobile ?? e.phoneno ?? e.phoneNo ?? '';
  const normalizePhone = (p) => { const d = String(p||'').replace(/\D/g,''); return d.length>=10 ? d.slice(-10) : d; };
  
  // Robust date parser
  function parseDeviceDate(entry){
    const lu = entry.last_update || entry.lastupdate || entry.Last_Update || entry.updated_at;
    if (lu) {
      const dt = new Date(String(lu).replace(' ', 'T'));
      if (!isNaN(dt.getTime())) return dt;
    }

    const dRaw = entry.date || entry.Date || '';
    let tRaw   = entry.time || entry.Time || '';
    if(!dRaw) return new Date('Invalid');
    let yyyy, mm, dd;
    if(dRaw.includes('/')){ 
      const parts = dRaw.split('/');
      if (parts[0].length === 4) { yyyy = parts[0]; mm = parts[1]; dd = parts[2]; }
      else { dd = parts[0]; mm = parts[1]; yyyy = parts[2]; }
    }else if (dRaw.includes('-')){ 
      const parts = dRaw.split('-');
      if (parts[0].length === 4) { yyyy = parts[0]; mm = parts[1]; dd = parts[2]; }
      else { dd = parts[0]; mm = parts[1]; yyyy = parts[2]; }
    }else{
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


  // dealer name
  (async()=>{
    try{
      const r = await fetch(`get_dealer_name.php?dealer_code=${encodeURIComponent(dealerCode)}`);
      const j = await r.json();
      infoEl.innerHTML = `<strong>Installer Code:</strong> ${dealerCode} | <strong>Name:</strong> ${j.status==='success' ? (j.name||'—') : 'Not Found'}`;
    }catch{
      infoEl.innerHTML = `<strong>Installer Code:</strong> ${dealerCode} | <strong>Name:</strong> Error fetching name`;
    }
  })();

  // load data for this dealer (server filters by appuser)
  (async()=>{
    const mCustomers = document.getElementById('mCustomers');
    const mInverters = document.getElementById('mInverters');
    const mOnline = document.getElementById('mOnline');

    const tbC = document.querySelector('#tblCustomers tbody');

    tbC.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:20px">Loading…</td></tr>`;

    try{
      const r = await fetch(`https://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(dealerCode)}`);
      const j = await r.json();
      if(j.status!=='success' || !Array.isArray(j.data)) throw new Error('No data');

      // group entries by NORMALIZED phone (to collapse 0/+91/space formats)
      const groups = {};
      const uniqueSerials = new Set();
      let onlineCount = 0, offlineCount = 0;

      j.data.forEach(e=>{
        const rawPhone = getRawPhone(e);
        const key = normalizePhone(rawPhone) || '(missing)';
        const serial = bySerial(e);

        if(!groups[key]) groups[key] = {
          key,
          displayPhone: rawPhone,
          apass: '',
          count: 0,
          today: 0,
          total: 0,
          capacity: 0,
          faults: 0,
          entries: [],
          rawPhones: new Set()
        };

        const today = parseNum(e.Today || e.today || 0);
        const total = parseNum(e.Total || e.total || 0);
        const fault = (e.Fault ?? e.fault ?? '').toString();
        const apass = e.Apppass || e.apppass || '';

        const capacity = parseNum(e.model || e.Model || e.capacity || e.Capacity || 0);
        const g = groups[key];
        g.count++;
        g.entries.push(e);
        g.today += today;
        g.total += total;
        g.capacity = (g.capacity || 0) + capacity;
        g.faults += (fault && fault!=='0') ? 1 : 0;
        if(!g.apass) g.apass = apass;
        if(rawPhone) g.rawPhones.add(rawPhone);
        if(!g.displayPhone && rawPhone) g.displayPhone = rawPhone;

        // Count unique serials for accurate inverter count
        if(serial) uniqueSerials.add(serial);
        
        // Online/offline detection using robust date parser
        const ts = parseDeviceDate(e);
        const diffMins = Math.abs((Date.now() - ts.getTime()) / 60000);
        if(!isNaN(ts.getTime()) && diffMins <= 15) {
          onlineCount++;
        } else {
          offlineCount++;
        }
      });

      // metrics
      const customerKeys = Object.keys(groups).filter(k=>groups[k].count>0).sort();
      mCustomers.textContent = customerKeys.length;
      mInverters.textContent = uniqueSerials.size;
      mOnline.textContent = `${onlineCount} / ${offlineCount}`;

      // Update metrics after accurate data fetch
      const updateMetrics = () => {
        let totalInverters = 0;
        let onlineInverters = 0;
        let offlineInverters = 0;
        
        customerKeys.forEach(key => {
          const g = groups[key];
          totalInverters += g.count;
          
          g.entries.forEach(e => {
            const ts = parseDeviceDate(e);
            const diffMins = (Date.now() - ts.getTime()) / 60000;
            // Check if system is online (last update within 15 minutes)
            if(!isNaN(ts.getTime()) && diffMins <= 15) {
              onlineInverters++;
            } else {
              offlineInverters++;
            }
          });
        });
        
        mInverters.textContent = totalInverters;
        mOnline.textContent = `${onlineInverters} / ${offlineInverters}`;
      };

      // Fetch accurate cumulative data from phone API for each customer
      tbC.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:20px;"><div style="font-size:2rem;margin-bottom:10px;">⏳</div>Loading accurate data...</td></tr>';
      
      // Process customers with controlled concurrency
      const processBatch = async (keys, batchSize) => {
        const results = [];
        for(let i = 0; i < keys.length; i += batchSize) {
          const batch = keys.slice(i, i + batchSize);
          const batchResults = await Promise.all(batch.map(async key => {
            const g = groups[key];
            const variants = Array.from(g.rawPhones);
            const resultsMap = new Map();
            
            try {
              await Promise.all(variants.map(async rawPhone => {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 8000); // 8 second timeout
                
                try {
                  const r = await fetch(`https://indexinformatics.in/get_customer_data.php?phone=${encodeURIComponent(rawPhone)}`, {
                    signal: controller.signal
                  });
                  clearTimeout(timeoutId);
                  const j = await r.json();
                  if(j && j.status==='success' && Array.isArray(j.data)) {
                    j.data.forEach(rec => {
                      const serial = bySerial(rec);
                      if(serial && !resultsMap.has(serial)) resultsMap.set(serial, rec);
                    });
                  }
                } catch(err) {
                  clearTimeout(timeoutId);
                  if(err.name !== 'AbortError') console.error('Fetch error:', err);
                }
              }));
          
              // Calculate accurate cumulative data from unique serials
              let sumCapacity = 0, sumToday = 0, sumTotal = 0, sumFaults = 0;
              resultsMap.forEach(e => {
                const capacity = parseNum(e.model || e.capacity || 0);
                const today = parseNum(e.Today || e.today || 0);
                const total = parseNum(e.Total || e.total || 0);
                const fault = (e.Fault ?? e.fault ?? '').toString();
                
                sumCapacity += capacity;
                sumToday += today;
                sumTotal += total;
                if(fault && fault !== '0') sumFaults++;
              });
              
              // Update group with accurate data
              g.count = resultsMap.size;
              g.today = sumToday;
              g.total = sumTotal;
              g.capacity = sumCapacity;
              g.faults = sumFaults;
            } catch(err) {
              console.error('Error fetching phone data for', key, err);
            }
            return key;
          }));
          results.push(...batchResults);
        }
        return results;
      };
      
      await processBatch(customerKeys, 8); // Process 8 customers at a time
      updateMetrics(); // Update metrics with accurate data

      // Render Customers table with accurate data
      tbC.innerHTML = '';
      let cNo = 1;
      customerKeys.forEach(key => {
        const g = groups[key];
        const phoneShown = g.displayPhone || key;
        const moreHref = `phone.php?phone=${encodeURIComponent(phoneShown)}&appuser=${encodeURIComponent(dealerCode)}`;

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${cNo++}</td>
          <td>${phoneShown}</td>
          <td>${g.apass || ''}</td>
          <td>${g.count}</td>
          <td>${fmt(g.today)}</td>
          <td>${fmt(g.total)}</td>
          <td>${fmt(g.capacity)}</td>
          <td>${g.faults}</td>
          <td><a class="btn" href="${moreHref}">Open</a></td>
        `;
        tbC.appendChild(tr);
      });

      // totals row for Customers
      const cTotals = { count:0, today:0, total:0, capacity:0 };
      customerKeys.forEach(k=>{ cTotals.count += groups[k].count; cTotals.today += groups[k].today; cTotals.total += groups[k].total; cTotals.capacity += groups[k].capacity; });
      const trC = document.createElement('tr');
      trC.className = 'total';
      trC.innerHTML = `<td>Total</td><td>-</td><td>-</td><td>${cTotals.count}</td><td>${fmt(cTotals.today)}</td><td>${fmt(cTotals.total)}</td><td>${fmt(cTotals.capacity)}</td><td>-</td><td>-</td>`;
      tbC.appendChild(trC);

    }catch(err){
      tbC.innerHTML = `<tr><td colspan="9" style="color:#E53E3E;text-align:center;padding:24px">Error loading data.</td></tr>`;
      console.error(err);
    }
  })();
})();
</script>
</body>
</html>
