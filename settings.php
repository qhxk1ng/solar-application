<?php
// settings.php — UI-only page to send selected settings to write_toinverter.php
// Same-origin endpoint avoids mixed-content/CORS issues.
$WRITE_ENDPOINT = '/write_toinverter.php';

// Optional: prefill serial from ?serial=INVJSON1
$prefillSerial = isset($_GET['serial']) ? htmlspecialchars($_GET['serial'], ENT_QUOTES, 'UTF-8') : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Inverter Settings</title>
<style>
  :root {
    --bg: #061e34;
    --card: #0c2a46;
    --text: #e8f0ff;
    --muted: #b8c7e1;
    --line: rgba(255,255,255,.25);
    --accent: #6C63FF;
    --ok: #10b981;
    --err: #ef4444;
  }
  * { box-sizing: border-box; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
  body { margin: 0; background: var(--bg); color: var(--text); }
  .wrap { max-width: 880px; margin: 0 auto; padding: 20px; }
  .header { display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
  h1 { margin: 0; font-size: 22px; }
  .card { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px; }
  .grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px; }
  @media (max-width: 820px){ .grid{ grid-template-columns: 1fr; } }
  label { font-weight: 600; font-size: 13px; color: var(--muted); display:block; margin-bottom:6px; }
  input {
    width: 100%; padding: 11px 12px; border-radius: 8px; border: 1px solid var(--line);
    background: #0a233d; color: var(--text);
  }
  input::placeholder { color: rgba(255,255,255,.85); }
  .row { margin-bottom: 10px; }
  .full { grid-column: 1 / -1; }
  .actions { display:flex; gap:10px; flex-wrap:wrap; margin-top: 6px; }
  button {
    padding: 12px 16px; border: 1px solid var(--accent); background: var(--accent);
    color: white; font-weight: 700; border-radius: 8px; cursor: pointer;
  }
  button.disabled { opacity: .55; cursor: not-allowed; background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.35); color: rgba(255,255,255,.75); }
  .muted { color: var(--muted); font-size: 12px; }
  .status { margin-top:10px; min-height: 22px; font-weight: 700; }
  .ok { color: var(--ok); }
  .err { color: var(--err); }
  .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
  .pill { background:#071b2d; border:1px solid var(--line); border-radius: 999px; padding: 6px 10px; }
</style>
</head>
<body>
  <div class="wrap">
    <div class="header">
      <h1>Inverter Settings</h1>
      <div id="serialPill" class="pill mono">Serial: —</div>
    </div>

    <div class="card">
      <div class="grid">
        <!-- hidden endpoint + user-visible serial (auto-filled) -->
        <input id="endpoint" type="hidden" value="<?php echo htmlspecialchars($WRITE_ENDPOINT, ENT_QUOTES, 'UTF-8'); ?>" />
        <div class="row full">
          <label for="serial">Serial (auto)</label>
          <input id="serial" placeholder="e.g. INVJSON1" value="<?php echo $prefillSerial; ?>" />
          <div class="muted">You can open this page as <span class="mono">settings.php?serial=INVJSON1</span>.</div>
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
          <div id="status" class="status"></div>
          <div class="muted">
            Only filled fields are sent. Format: <span class="mono">_k=v__k2=v2_</span>.
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
  // Only the keys you requested (names kept exactly)
  const FIELDS = [
    'mainslowcut','mainshighcut','flowcut','fhighcut','restartdelay',
    'Addrl1','Addrl2','PIN','Phone'
  ];

  // Map key -> input id (same names here)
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

  const $ = (s) => document.querySelector(s);

  function setStatus(msg, ok=false) {
    const el = $('#status');
    el.textContent = msg || '';
    el.className = 'status ' + (ok ? 'ok' : (msg ? 'err' : ''));
  }

  function getSerial() {
    const qs = new URLSearchParams(location.search);
    const fromQs = qs.get('serial');
    if (fromQs) return fromQs.trim();
    const typed = ($('#serial').value || '').trim();
    if (typed) return typed;
    try {
      const last = localStorage.getItem('last_serial');
      if (last) return last;
    } catch {}
    return '';
  }

  function refreshSerialUI() {
    const s = getSerial();
    $('#serial').value = s;
    $('#serialPill').textContent = 'Serial: ' + (s || '—');
    setSendEnabled(s && countFilled() > 0);
  }

  function setSendEnabled(on) {
    const btn = $('#sendBtn');
    if (on) { btn.removeAttribute('disabled'); btn.classList.remove('disabled'); }
    else    { btn.setAttribute('disabled',''); btn.classList.add('disabled'); }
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

  async function sendNow() {
    setStatus('');
    const serial = getSerial();
    const endpoint = ($('#endpoint').value || '').trim();
    if (!endpoint) { setStatus('Endpoint missing'); return; }
    if (!serial)   { setStatus('Serial is required'); return; }

    const toinv = buildToInverterString();
    if (!toinv) { setStatus('Fill at least one field to send'); return; }

    try { localStorage.setItem('last_serial', serial); } catch {}

    const url = `${endpoint}?serial=${encodeURIComponent(serial)}&toinverter=${encodeURIComponent(toinv)}`;

    try {
      const res = await fetch(url, { method: 'GET' });
      const txt = (await res.text()).trim();

      if (res.ok && (txt === 'success' || txt.startsWith('rate_limited') || txt === 'too_many_changes')) {
        const friendly = (txt === 'success') ? 'Success' :
                         txt.startsWith('rate_limited') ? `Rate limited (${txt})` :
                         (txt === 'too_many_changes' ? 'Too many changes' : txt);
        setStatus(friendly, txt === 'success');
      } else {
        setStatus(`Failed (${res.status}) ${txt ? '- ' + txt : ''}`);
      }
    } catch (e) {
      setStatus('Request error: ' + e);
    }
  }

  // Wire up
  $('#sendBtn').addEventListener('click', sendNow);
  document.querySelectorAll('input').forEach(el => {
    el.addEventListener('input', () => {
      $('#serialPill').textContent = 'Serial: ' + (getSerial() || '—');
      setSendEnabled(getSerial() && countFilled() > 0);
      setStatus('');
    });
  });

  // Initialize serial and button state
  refreshSerialUI();
</script>
</body>
</html>
