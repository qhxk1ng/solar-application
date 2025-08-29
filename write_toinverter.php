<?php
// write_toinverter.php
// UI + API + MCU pull/ack in one file.
// UI: GET (optionally ?serial=...&customer=...&appuser=...)
// Queue command: POST JSON to ?serial=...
// Legacy support: GET ?serial=...&toinverter=_k=v__k2=v2_
// MCU endpoints (same file):
//   - GET  ?serial=...&op=pull  → returns pending command or null
//   - POST ?serial=...&op=ack   → clears pending command after applying

// ---------- ROUTING: decide UI vs API ----------
$method  = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = file_get_contents('php://input');
$ct = '';
if (isset($_SERVER['CONTENT_TYPE'])) $ct = $_SERVER['CONTENT_TYPE'];
elseif (isset($_SERVER['HTTP_CONTENT_TYPE'])) $ct = $_SERVER['HTTP_CONTENT_TYPE'];
$ct = strtolower((string)$ct);

$looksJson = ($rawBody !== false && $rawBody !== '' && ltrim((string)$rawBody) !== '' && (ltrim((string)$rawBody)[0] ?? '') === '{');
$hasLegacy = isset($_GET['toinverter']);
$isJsonReq = (strpos($ct, 'application/json') !== false) || $looksJson;

// ---------- COMMON: allow CORS for fetch/XHR ----------
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($method === 'OPTIONS') { http_response_code(204); exit; }

// ---------- COMMON: serial required for API modes ----------
$serial = isset($_GET['serial']) ? trim($_GET['serial']) : '';

// ---------- MCU OPERATIONS (same file, no new PHP) ----------
$op = isset($_GET['op']) ? $_GET['op'] : '';
if ($op === 'pull' || $op === 'ack') {
  header('Content-Type: application/json; charset=utf-8');
  if ($serial === '') { echo json_encode(['status'=>'error','error'=>'missing serial']); exit; }

  try {
    // DB creds
    $dsn  = 'mysql:host=database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com;dbname=dbsolar;charset=utf8mb4';
    $user = 'admin';
    $pass = 'zeroday3259';

    $pdo  = new PDO($dsn, $user, $pass, [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    if ($op === 'pull') {
      // MCU asks for pending command
      $q = $pdo->prepare('SELECT toinverter FROM inverter_data_now WHERE serial=:s');
      $q->execute([':s'=>$serial]);
      $row = $q->fetch();

      $cmd = null;
      if ($row && array_key_exists('toinverter', $row)) {
        $trim = trim((string)$row['toinverter']);
        if ($trim !== '' && $trim !== '{}' && strcasecmp($trim,'null') !== 0) {
          $dec = json_decode($trim, true);
          if (json_last_error() === JSON_ERROR_NONE && is_array($dec)) {
            $cmd = $dec;
          }
        }
      }

      // optional stamp: when device checked in
      $pdo->prepare('UPDATE inverter_data_now SET last_checkin_ts = NOW() WHERE serial=:s')
          ->execute([':s'=>$serial]);

      echo json_encode(['status'=>'ok','command'=>$cmd], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      exit;
    }

    if ($op === 'ack') {
      if ($method !== 'POST') { http_response_code(405); echo json_encode(['status'=>'error','error'=>'method not allowed']); exit; }

      // MCU confirms it applied command → clear
      $pdo->prepare('UPDATE inverter_data_now SET toinverter="{}", last_applied_ts = NOW() WHERE serial=:s')
          ->execute([':s'=>$serial]);

      echo json_encode(['status'=>'ok'], JSON_UNESCAPED_UNICODE);
      exit;
    }

  } catch (Throwable $e) {
    echo json_encode(['status'=>'error','error'=>'db']); // keep terse
    exit;
  }
}

// ---------- UI MODE ----------
if ($method === 'GET' && !$hasLegacy && !$isJsonReq) {
  $customer = isset($_GET['customer']) ? htmlspecialchars($_GET['customer']) : '';
  $appuser  = isset($_GET['appuser'])  ? htmlspecialchars($_GET['appuser'])  : '';
  $serialH  = htmlspecialchars($serial);
  ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Edit Inverter Settings</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <style>
    :root {
      --primary-color: #6C63FF;
      --primary-light: rgba(108, 99, 255, 0.1);
      --text-color: #2D3748;
      --light-gray: #F7FAFC;
      --gray: #E2E8F0;
      --online-color: #38A169;
      --offline-color: #E53E3E;
      --fault-color: #DD6B20;
    }
    * { box-sizing: border-box; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif; }
    body { margin: 0; background: var(--light-gray); color: var(--text-color); padding: 20px; }
    .container { max-width: 900px; margin: 0 auto; }
    .header { background: var(--primary-color); color: white; padding: 20px; border-radius: 12px; text-align: center; margin-bottom: 20px; }
    .card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,.05); }
    form { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
    label { font-weight: 600; }
    input, select, textarea { padding: 10px; border: 1px solid var(--gray); border-radius: 8px; width: 100%; }
    .full { grid-column: 1 / -1; }
    .row { display: contents; }
    .actions { display: flex; gap: 10px; margin-top: 8px; }
    .btn { padding: 10px 16px; border: 0; border-radius: 8px; cursor: pointer; font-weight: 700; }
    .primary { background: var(--primary-color); color: white; }
    .ghost { background: #f3f4f6; }
    .status { margin-top: 12px; font-weight: 600; min-height: 1.25rem; }
    .ok { color: #16a34a; }
    .err { color: #dc2626; }
    .locked { background: #edf2f7; color: #4a5568; }
    input[readonly] { background: #edf2f7; }
    #verify { margin-top:16px; padding:12px; border:1px solid #e2e8f0; border-radius:8px; }
    #cooldown { margin-top:8px; font-weight:600; color:#6b7280; }
    .disabled { opacity:.6; pointer-events:none; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Inverter Settings</h1>
      <p id="hdr">Loading…</p>
    </div>

    <div class="card">
      <form id="settingsForm" autocomplete="off">
        <div class="row">
          <label>Serial</label>
          <input name="serial" id="serial" value="<?php echo $serialH; ?>" readonly class="locked" />
        </div>
        <div class="row">
          <label>Customer</label>
          <input name="Customer" id="customer" value="<?php echo $customer; ?>" readonly class="locked" />
        </div>

        <!-- Editable fields (labels per your spec) -->
        <div class="row">
          <label>Mains Low Cut</label>
          <input name="mainslowcut" type="number" step="1" placeholder="e.g. 180">
        </div>
        <div class="row">
          <label>Mains High Cut</label>
          <input name="mainshighcut" type="number" step="1" placeholder="e.g. 280">
        </div>
        <div class="row">
          <label>Under Frequency Cut</label>
          <input name="flowcut" type="number" step="0.1" placeholder="e.g. 49.3">
        </div>
        <div class="row">
          <label>Higher Frequency Cut</label>
          <input name="fhighcut" type="number" step="0.1" placeholder="e.g. 51.3">
        </div>
        <div class="row">
          <label>Island Delay (s)</label>
          <input name="islanddelay" type="number" step="1" placeholder="e.g. 23">
        </div>
        <div class="row">
          <label>System Bootup (s)</label>
          <input name="restartdelay" type="number" step="1" placeholder="e.g. 63">
        </div>

        <div class="full actions">
          <button id="sendBtn" class="btn primary" type="submit">Send to inverter</button>
          <button class="btn ghost" type="button" onclick="history.back()">← Back</button>
        </div>
      </form>

      <div class="status" id="status"></div>

      <div id="verify" style="display:none;">
        <strong>Verification</strong>
        <div id="verifyStatus">Waiting for device...</div>
        <div id="cooldown" style="display:none;">You can send again in <span id="cooldownTimer">05:00</span></div>
      </div>
    </div>
  </div>

  <script>
    const $ = s => document.querySelector(s);
    const qs = new URLSearchParams(location.search);
    const serialFromUrl   = qs.get('serial')   || '';
    const customerFromUrl = qs.get('customer') || '';
    const appuserFromUrl  = qs.get('appuser')  || '';

    $('#hdr').textContent = serialFromUrl ? `serial: ${serialFromUrl}` : 'No serial in URL';

    function buildJsonFromForm() {
      const data = Object.fromEntries(new FormData($('#settingsForm')).entries());
      delete data.serial;   // serial goes in URL
      delete data.Customer; // display-only
      for (const k of Object.keys(data)) if (data[k] === '') delete data[k];
      return data;
    }

    // Client-only cooldown (5 minutes) to match MCU cadence
    const WINDOW_MS = 5 * 60 * 1000;
    function startCooldown(ms) {
      if (!ms) return stopCooldown();
      $('#verify').style.display = 'block';
      $('#cooldown').style.display = 'block';
      $('#sendBtn').classList.add('disabled');
      const end = Date.now() + ms;
      (function tick(){
        const left = end - Date.now();
        const s = Math.max(0, Math.floor(left/1000));
        const mm = String(Math.floor(s/60)).padStart(2,'0');
        const ss = String(s%60).padStart(2,'0');
        $('#cooldownTimer').textContent = `${mm}:${ss}`;
        if (left <= 0) { stopCooldown(); return; }
        setTimeout(tick, 500);
      })();
    }
    function stopCooldown() {
      $('#cooldown').style.display = 'none';
      $('#sendBtn').classList.remove('disabled');
    }

    function showVerifyPanel(show) { $('#verify').style.display = show ? 'block' : 'none'; }

    // Poll external feed for a fresh check-in after we queued a command
    function startVerification() {
      if (!appuserFromUrl || !serialFromUrl) return;
      showVerifyPanel(true);
      const startedAt = Date.now();
      let tries = 0, maxTries = 72; // ~6 minutes @ 5s to cover a 5-min MCU cycle

      (async function poll(){
        tries++;
        try {
          const res = await fetch(`https://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(appuserFromUrl)}`);
          const json = await res.json();
          if (json.status === 'success' && Array.isArray(json.data)) {
            // tolerant serial key
            const row = json.data.find(e => (e.serial || e.Serial || e.serialno || e.SerialNo || '') === serialFromUrl);
            if (row) {
              // tolerant keys + pad seconds
              const dRaw = row.date || row.Date || '';
              let tRaw   = row.time || row.Time || '';
              if (/^\d{2}:\d{2}$/.test(tRaw)) tRaw += ':00';
              const hasTs = dRaw && tRaw;
              const ts = hasTs ? new Date(`${dRaw}T${tRaw}`) : new Date('Invalid');

              const fault = +(row.fault ?? row.Fault ?? 0);
              const today = (row.today ?? row.Today ?? '—');
              const total = (row.total ?? row.Total ?? '—');

              const vs = document.getElementById('verifyStatus');
              vs.textContent = `Last check-in: ${dRaw || '—'} ${tRaw || '—'} | `
                + `Status: ${fault === 0 ? 'OK' : ('Fault ' + fault)} | `
                + `Today: ${today} kWh | Total: ${total} kWh`;

              if (!isNaN(ts) && ts.getTime() > startedAt) {
                vs.textContent += ' — ✅ Device checked in after your change.';
                return;
              }
            }
          }
        } catch {}
        if (tries < maxTries) setTimeout(poll, 5000);
        else document.getElementById('verifyStatus').textContent += ' — ⏱️ No new check-in yet.';
      })();
    }

    // Submit handler
    $('#settingsForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      if ($('#sendBtn').classList.contains('disabled')) return;

      const serial = ($('#serial').value || '').trim();
      if (!serial) { $('#status').innerHTML = '<span class="err">serial is required.</span>'; return; }

      let payload;
      try { payload = buildJsonFromForm(); }
      catch (err) { $('#status').innerHTML = '<span class="err">' + err.message + '</span>'; return; }

      try {
        const res = await fetch('<?= basename(__FILE__) ?>?serial=' + encodeURIComponent(serial), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const text = (await res.text()).trim();

        if (text === 'success') {
          $('#status').innerHTML = '<span class="ok">Queued. The inverter applies changes on its next ~5-minute check-in.</span>';
          startCooldown(WINDOW_MS); // always show a 5-min client timer
          startVerification();
        } else if (text.startsWith('rate_limited')) {
          // should not happen now (server RL disabled), but handle gracefully
          const parts = text.split(':'); const sec = parts[1] ? parseInt(parts[1],10) : 300;
          startCooldown(sec * 1000);
          $('#status').innerHTML = '<span class="err">Please wait before sending more changes.</span>';
          $('#verify').style.display = 'block';
        } else {
          $('#status').innerHTML = '<span class="err">Failed (' + text + ')</span>';
        }
      } catch (err) {
        $('#status').innerHTML = '<span class="err">Error: ' + err.message + '</span>';
      }
    });
  </script>
</body>
</html>
  <?php
  exit;
}

// ---------- API MODE (JSON or legacy) ----------
header('Content-Type: text/plain; charset=utf-8');

if ($serial === '') { echo 'failed'; exit; }

// ---------- INPUT NORMALIZATION ----------
$payload   = null; // associative array we will persist as JSON
$rawLegacy = null; // raw underscore string if provided

// Accept JSON body
if (strpos($ct, 'application/json') !== false) {
  $body = $rawBody;
  if ($body !== false && $body !== '') {
    $decoded = json_decode($body, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
      $payload = $decoded;
    } else {
      echo 'failed'; exit;
    }
  }
} else {
  // Accept if body "looks like" JSON even without header
  $trim = ltrim((string)$rawBody);
  if ($trim !== '' && ($trim[0] ?? '') === '{') {
    $decoded = json_decode($rawBody, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
      $payload = $decoded;
    }
  }
}

// Legacy GET ?toinverter=_k=v__k2=v2_
if ($payload === null) {
  $rawLegacy = isset($_GET['toinverter']) ? trim($_GET['toinverter']) : '';
  if ($rawLegacy !== '') {
    $s = $rawLegacy;
    if ($s !== '' && $s[0] === '_') $s = substr($s, 1);
    if ($s !== '' && substr($s, -1) === '_') $s = substr($s, 0, -1);
    $pairs = array_filter(explode('_', $s), 'strlen');
    $kv = [];
    foreach ($pairs as $p) {
      $eq = strpos($p, '=');
      if ($eq === false) continue;
      $k = substr($p, 0, $eq);
      $v = substr($p, $eq + 1);
      if ($k !== '') $kv[$k] = $v;
    }
    $payload = $kv;
  }
}

// If still nothing, fail
if ($payload === null || !is_array($payload) || count($payload) === 0) { echo 'failed'; exit; }

// ---------- OPTIONAL: whitelist / coerce types ----------
$numericKeys = ['mainslowcut','mainshighcut','flowcut','fhighcut','islanddelay','restartdelay','phase','string','PIN','phone','total'];
foreach ($payload as $k => $v) {
  if (is_string($v)) $payload[$k] = trim($v);
  if (in_array($k, $numericKeys, true) && is_numeric($payload[$k])) {
    $payload[$k] = 0 + $payload[$k];
  }
}

// Attach a server timestamp (useful for device-side freshness checks)
$payload['_server_ts'] = gmdate('Y-m-d\TH:i:s\Z');

// Encode canonical JSON
$toinverterJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// ---------- DB WRITE (no server rate-limit; MCU enforces timing) ----------
try {
  $dsn  = 'mysql:host=database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com;dbname=dbsolar;charset=utf8mb4';
  $user = 'admin';
  $pass = 'zeroday3259';

  $pdo  = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);

  // Optional: allow overriding a pending command via ?force=1
  $force = isset($_GET['force']) && $_GET['force'] == '1';

  if ($force) {
    $stmt = $pdo->prepare(
      'UPDATE inverter_data_now
         SET toinverter = :json
       WHERE serial = :serial'
    );
  } else {
    // Default: only write when no pending command exists (MCU will clear to {})
    $stmt = $pdo->prepare(
      'UPDATE inverter_data_now
         SET toinverter = :json
       WHERE serial = :serial
         AND (toinverter IS NULL OR TRIM(toinverter) = "" OR TRIM(toinverter) = "{}")'
    );
  }

  $stmt->execute([
    ':json'   => $toinverterJson,
    ':serial' => $serial,
  ]);

  echo ($stmt->rowCount() > 0) ? 'success' : 'failed';
} catch (Throwable $e) {
  echo 'failed';
}
