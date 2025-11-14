<?php
// settings.php — UI-only page to send selected settings to write_toinverter.php
// Same-origin endpoint avoids mixed-content/CORS issues.
$WRITE_ENDPOINT = '/write_toinverter.php';

// Optional: prefill serial from ?serial=INVJSON1 (will be shown, but not editable)
$prefillSerial = isset($_GET['serial']) ? htmlspecialchars($_GET['serial'], ENT_QUOTES, 'UTF-8') : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Inverter Parameters</title>
<style>
  :root {
    --bg: #0A1E3D;
    --card: #1A2D4D;
    --text: #FFFFFF;
    --muted: rgba(255,255,255,.58);
    --line: rgba(255,255,255,.25);
    --accent: #00C2FF;
    --ok: #38A169;
    --err: #E53E3E;
  }
  * { box-sizing: border-box; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
  body { 
    margin: 0; 
    background: #0a0e1a; 
    color: var(--text);
    overflow-x: hidden;
    position: relative;
    min-height: 100vh;
  }
  /* Video Background */
  .video-bg{
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 0;
    overflow: hidden;
  }
  .video-bg video{
    position: absolute;
    top: 50%;
    left: 50%;
    min-width: 100%;
    min-height: 100%;
    width: auto;
    height: auto;
    transform: translate(-50%, -50%);
    object-fit: cover;
    opacity: 0.3;
  }
  .wrap { max-width: 880px; margin: 0 auto; padding: 20px; position: relative; z-index: 10; }
  .header { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
  h1 { margin: 0; font-size: 22px; }
  .card { 
    background: rgba(26,45,77,0.4);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 16px;
    padding: 16px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
  }
  .grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px; }
  @media (max-width: 820px){ .grid{ grid-template-columns: 1fr; } }
  label { font-weight: 500; font-size: 13px; color: var(--muted); display:block; margin-bottom:6px; }
  input {
    width: 100%; 
    padding: 11px 12px; 
    border-radius: 8px; 
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(10,35,61,0.6);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    color: var(--text);
    transition: all 0.3s ease;
  }
  input:focus {
    border-color: rgba(0,194,255,0.6);
    box-shadow: 0 0 0 2px rgba(0,194,255,0.2);
    outline: none;
  }
  input::placeholder { color: rgba(255,255,255,.32); }
  .locked {
    background: rgba(9,31,52,0.6) !important;
    backdrop-filter: blur(10px) !important;
    -webkit-backdrop-filter: blur(10px) !important;
    color: rgba(255,255,255,.7) !important;
    border-color: rgba(255,255,255,.25) !important;
    pointer-events: none;
    user-select: none;
  }
  .row { margin-bottom: 10px; }
  .full { grid-column: 1 / -1; }
  .actions { display:flex; gap:10px; flex-wrap:wrap; margin-top: 6px; }
  button {
    padding: 12px 16px;
    border: 1px solid rgba(0,194,255,0.4);
    background: rgba(0,194,255,0.2);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    color: var(--text);
    font-weight: 700;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
  }
  button:hover:not(.disabled) {
    background: rgba(0,194,255,0.3);
    border-color: rgba(0,194,255,0.6);
    transform: translateY(-2px);
  }
  button.disabled {
    opacity: .55; 
    cursor: not-allowed;
    background: rgba(255,255,255,.08);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-color: rgba(255,255,255,.35);
    color: rgba(255,255,255,.85);
    transform: none;
  }
  .status { margin-top:10px; min-height: 22px; font-weight: 700; }
  .ok { color: var(--ok); }
  .err { color: var(--err); }
  .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
  .pill { 
    background: rgba(7,27,45,0.6);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 999px;
    padding: 6px 10px;
  }
  .helper { color: rgba(255,255,255,.7); font-size: 12px; margin-top: 8px; }
  
  @media (max-width: 768px) {
    .wrap { padding: 12px; }
    .grid { grid-template-columns: 1fr; }
    h1 { font-size: 20px; }
    .card { padding: 12px; }
  }
  
  @media (max-width: 480px) {
    .wrap { padding: 8px; }
    h1 { font-size: 18px; }
    .card { padding: 10px; }
    input { padding: 10px; }
    button { padding: 10px 14px; }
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
      <h1>Inverter Parameters</h1>
      <div id="serialPill" class="pill mono">Serial: —</div>
    </div>

    <div class="card">
      <div class="grid">
        <!-- hidden endpoint + serial (serial is auto & locked) -->
        <input id="endpoint" type="hidden" value="<?php echo htmlspecialchars($WRITE_ENDPOINT, ENT_QUOTES, 'UTF-8'); ?>" />
        <div class="row full">
          <label for="serial">Serial</label>
          <input id="serial" class="locked" value="<?php echo $prefillSerial; ?>" readonly disabled />
        </div>

        <!-- VOLTAGE CUTS -->
        <div class="row"><label>Mains Low Cut</label><input id="mainslowcut" placeholder="190" /></div>
        <div class="row"><label>Mains High Cut</label><input id="mainshighcut" placeholder="264" /></div>

        <!-- FREQUENCY CUTS -->
        <div class="row"><label>Under Frequency Cut</label><input id="flowcut" placeholder="49.3" /></div>
        <div class="row"><label>Higher Frequency Cut</label><input id="fhighcut" placeholder="51.3" /></div>

        <!-- BOOTUP -->
        <div class="row"><label>System Bootup (s)</label><input id="restartdelay" placeholder="63" /></div>

        <!-- ADDRESS / CONTACT -->
        <div class="row"><label>Address Line 1</label><input id="Addrl1" placeholder="Street, Area" /></div>
        <div class="row"><label>Address Line 2</label><input id="Addrl2" placeholder="City / Landmark" /></div>
        <div class="row"><label>PIN</label><input id="PIN" placeholder="100111" /></div>
        <div class="row"><label>Phone</label><input id="Phone" placeholder="5555" /></div>

        <div class="full">
          <div class="actions">
            <button id="sendBtn" type="button" class="disabled" disabled>Send to inverter</button>
          </div>
          <div id="cooldown" class="helper" style="display:none;">Next submission in <span id="cd">05:00</span></div>
          <div id="status" class="status"></div>
        </div>
      </div>
    </div>
  </div>

<script>
  // Only the keys we keep (names must match inverter)
  const FIELDS = [
    'mainslowcut','mainshighcut','flowcut','fhighcut','restartdelay',
    'Addrl1','Addrl2','PIN','Phone'
  ];

  const idByKey = {
    mainslowcut:'mainslowcut',
    mainshighcut:'mainshighcut',
    flowcut:'flowcut',
    fhighcut:'fhighcut',
    restartdelay:'restartdelay',
    Addrl1:'Addrl1',
    Addrl2:'Addrl2',
    PIN:'PIN',
    Phone:'Phone'
  };

  const MAX_FIELDS = 3;
  const COOLDOWN_MS = 5 * 60 * 1000; // 5 minutes

  const $ = (s) => document.querySelector(s);

  function setStatus(msg, ok=false) {
    const el = $('#status');
    el.textContent = msg || '';
    el.className = 'status ' + (ok ? 'ok' : (msg ? 'err' : ''));
  }

  function getSerial() {
    // Prefer ?serial= from URL, else last saved (page is locked/non-editable)
    const qs = new URLSearchParams(location.search);
    const fromQs = qs.get('serial');
    if (fromQs) return fromQs.trim();
    try { const last = localStorage.getItem('last_serial'); if (last) return last; } catch {}
    // fallback to input value (even though disabled)
    return ($('#serial').value || '').trim();
  }

  function refreshSerialUI() {
    const s = getSerial();
    $('#serial').value = s;
    $('#serialPill').textContent = 'Serial: ' + (s || '—');
  }

  function countFilled() {
    let n = 0;
    for (const k of FIELDS) {
      const el = document.getElementById(idByKey[k] || k);
      if (el && (el.value || '').trim() !== '') n++;
    }
    return n;
  }

  function buildToInverterString() {
    const pairs = [];
    for (const k of FIELDS) {
      const el = document.getElementById(idByKey[k] || k);
      if (!el) continue;
      const v = (el.value || '').trim();
      if (v !== '') pairs.push(`${k}=${v}`);
    }
    if (pairs.length === 0) return '';
    return '_' + pairs.join('__') + '_';
  }

  // ---- Cooldown handling (persists per-serial)
  function cooldownKey(serial) { return `cd_until_${serial}`; }

  function getCooldownRemaining(serial) {
    try {
      const until = parseInt(localStorage.getItem(cooldownKey(serial)) || '0', 10);
      const left = Math.max(0, until - Date.now());
      return isNaN(left) ? 0 : left;
    } catch { return 0; }
  }

  let cdTimer = null;
  function startCooldown(serial, ms) {
    try { localStorage.setItem(cooldownKey(serial), String(Date.now() + ms)); } catch {}
    renderCooldown(serial);
  }

  function clearCooldown(serial) {
    try { localStorage.removeItem(cooldownKey(serial)); } catch {}
    if (cdTimer) { clearInterval(cdTimer); cdTimer = null; }
    $('#cooldown').style.display = 'none';
    setSendEnabled(true);
  }

  function formatMMSS(ms) {
    const s = Math.floor(Math.max(0, ms) / 1000);
    const m = String(Math.floor(s / 60)).padStart(2,'0');
    const ss = String(s % 60).padStart(2,'0');
    return `${m}:${ss}`;
  }

  function renderCooldown(serial) {
    if (cdTimer) { clearInterval(cdTimer); cdTimer = null; }
    const left = getCooldownRemaining(serial);
    if (left <= 0) { clearCooldown(serial); return; }
    setSendEnabled(false);
    $('#cooldown').style.display = 'block';
    $('#cd').textContent = formatMMSS(left);
    cdTimer = setInterval(() => {
      const rem = getCooldownRemaining(serial);
      if (rem <= 0) { clearCooldown(serial); return; }
      $('#cd').textContent = formatMMSS(rem);
    }, 1000);
  }

  function setSendEnabled(on) {
    const btn = $('#sendBtn');
    if (on) { btn.removeAttribute('disabled'); btn.classList.remove('disabled'); }
    else    { btn.setAttribute('disabled',''); btn.classList.add('disabled'); }
  }

  function reevaluateUI() {
    const serial = getSerial();
    const filled = countFilled();
    refreshSerialUI();

    // show error if > MAX_FIELDS
    if (filled > MAX_FIELDS) {
      setStatus('Maximum 3 inputs allowed at a time.');
      setSendEnabled(false);
      return;
    } else {
      setStatus('');
    }

    // cooldown?
    const left = getCooldownRemaining(serial);
    if (left > 0) {
      renderCooldown(serial);
      return;
    }

    // enable only if serial present and 1..MAX_FIELDS filled
    const can = serial && filled > 0 && filled <= MAX_FIELDS;
    setSendEnabled(!!can);
  }

  // Update on any input
  document.querySelectorAll('input').forEach(el => {
    el.addEventListener('input', () => {
      reevaluateUI();
    });
  });

  async function sendNow() {
    const serial = getSerial();
    if (!serial) { setStatus('Serial is required'); return; }

    const filled = countFilled();
    if (filled === 0) { setStatus('Fill at least one field to send'); return; }
    if (filled > MAX_FIELDS) { setStatus('Maximum 3 inputs allowed at a time.'); return; }

    const endpoint = ($('#endpoint').value || '').trim();
    if (!endpoint) { setStatus('Endpoint missing'); return; }

    const toinv = buildToInverterString();
    const url = `${endpoint}?serial=${encodeURIComponent(serial)}&toinverter=${encodeURIComponent(toinv)}`;

    try {
      const res = await fetch(url, { method: 'GET' });
      const txt = (await res.text()).trim();

      if (res.ok && (txt === 'success' || txt.startsWith('rate_limited') || txt === 'too_many_changes')) {
        // treat any of these as a "send happened", then start cooldown
        const friendly = (txt === 'success') ? 'Success'
                       : txt.startsWith('rate_limited') ? `Rate limited (${txt})`
                       : 'Too many changes';
        setStatus(friendly, txt === 'success');

        try { localStorage.setItem('last_serial', serial); } catch {}
        startCooldown(serial, COOLDOWN_MS); // 5 minutes UI cooldown
      } else {
        setStatus(`Failed (${res.status}) ${txt ? '- ' + txt : ''}`);
      }
    } catch (e) {
      setStatus('Request error: ' + e);
    }
  }

  // Wire up
  $('#sendBtn').addEventListener('click', sendNow);

  // Init: reflect serial, check cooldown, set button state
  refreshSerialUI();
  renderCooldown(getSerial());
  reevaluateUI();
</script>
</body>
</html>
