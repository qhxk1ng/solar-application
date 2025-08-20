<?php
// write_toinverter.php
// Combined UI + API for inverter writes.
// Visit with GET (optionally ?serial=...&customer=...&appuser=...) to open the HTML UI.
// POST JSON to the same URL (?serial=...) to queue commands.
// Legacy support: GET ?serial=...&toinverter=_k=v__k2=v2_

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

// Serve UI when it's a normal GET without legacy write attempt, regardless of query params like serial/customer.
if ($method === 'GET' && !$hasLegacy && !$isJsonReq) {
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
    @media (max-width: 768px) { form { grid-template-columns: 1fr; } }
    .locked { background: #edf2f7; color: #4a5568; }
    input[readonly] { background: #edf2f7; }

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
        <!-- identifiers -->
        <div class="row">
          <label>Serial</label>
          <input name="serial" id="serial" readonly class="locked" />
        </div>
        <div class="row">
          <label>Customer</label>
          <input name="Customer" id="customer" readonly class="locked" />
        </div>

        <!-- user-editable settings -->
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

      <!-- NEW: visible cooldown timer box -->
      <div id="cooldownBox" style="margin-top:8px; font-weight:600; display:none;">
        Next submission in <span id="cooldownText">05:10</span>
      </div>
    </div>
  </div>

  <script>
    const $ = (s) => document.querySelector(s);
    const qs = new URLSearchParams(location.search);
    const serialFromUrl   = qs.get('serial')   || '';
    const customerFromUrl = qs.get('customer') || '';

    // Prefill header + inputs
    $('#serial').value = serialFromUrl;
    $('#customer').value = customerFromUrl;
    $('#hdr').textContent = (serialFromUrl ? `serial: ${serialFromUrl}` : 'No serial in URL');

    // Settings keys we count for the 2-change rule
    const SETTINGS_KEYS = ['mainslowcut','mainshighcut','flowcut','fhighcut','islanddelay','restartdelay'];

    // ---- Build payload from form
    function buildJsonFromForm() {
      const data = Object.fromEntries(new FormData($('#settingsForm')).entries());
      delete data.serial;   // serial in URL
      delete data.Customer; // display-only
      for (const k of Object.keys(data)) {
        if (data[k] === '') delete data[k];
      }
      return data;
    }

    // ---- Client-side: enforce max 2 fields filled
    function countSelectedSettings() {
      const data = buildJsonFromForm();
      return SETTINGS_KEYS.reduce((n,k) => n + (k in data ? 1 : 0), 0);
    }
    function updateLimitUI() {
      const filled = countSelectedSettings();
      if (filled > 2) {
        $('#status').innerHTML = '<span class="err">Only 2 inputs can be done at a time.</span>';
        $('#sendBtn').classList.add('disabled');
      } else {
        if ($('#sendBtn').classList.contains('disabled')) $('#sendBtn').classList.remove('disabled');
        if ($('#status').textContent.includes('Only 2 inputs')) $('#status').textContent = '';
      }
    }
    SETTINGS_KEYS.forEach(k => {
      const el = document.querySelector(`[name="${k}"]`);
      if (el) el.addEventListener('input', updateLimitUI);
    });

    // ---- Local rate-limit helper (client) — survives reloads via localStorage
    const WINDOW_MS = 5 * 60 * 1000;
    const MAX_WRITES = 2;
    function getKey() { return `wrlogs_${serialFromUrl}`; }
    function getLogs() {
      try { return (JSON.parse(localStorage.getItem(getKey())) || []).filter(t => Date.now() - t < WINDOW_MS); }
      catch { return []; }
    }
    function pushLog(ts) {
      const logs = getLogs(); logs.push(ts);
      localStorage.setItem(getKey(), JSON.stringify(logs));
      return logs;
    }
    function nextAllowedMs() {
      const logs = getLogs();
      if (logs.length < MAX_WRITES) return 0;
      const oldest = logs[0];
      const rem = WINDOW_MS - (Date.now() - oldest);
      return rem > 0 ? rem : 0;
    }

    // ---- NEW: fixed 5:10 cooldown handling (visible timer + persistence)
    const FIXED_COOLDOWN_MS = (5 * 60 + 10) * 1000; // 5 min 10 sec = 310000 ms
    const CD_KEY = `cooldown_until_${serialFromUrl}`;

    function formatMMSS(ms) {
      const s = Math.max(0, Math.floor(ms / 1000));
      const m = Math.floor(s / 60).toString().padStart(2,'0');
      const ss = (s % 60).toString().padStart(2,'0');
      return `${m}:${ss}`;
    }

    let countdownTimerId = null;
    function startCooldown(ms) {
      if (!ms) return stopCooldown();
      const end = Date.now() + ms;
      // persist end time so reloads keep the timer
      try { localStorage.setItem(CD_KEY, String(end)); } catch {}
      $('#sendBtn').classList.add('disabled');
      $('#cooldownBox').style.display = 'block';
      $('#cooldownText').textContent = formatMMSS(ms);

      function tick() {
        const left = end - Date.now();
        if (left <= 0) { stopCooldown(); return; }
        $('#cooldownText').textContent = formatMMSS(left);
        countdownTimerId = setTimeout(tick, 500);
      }
      tick();
    }

    function stopCooldown() {
      $('#sendBtn').classList.remove('disabled');
      $('#cooldownBox').style.display = 'none';
      try { localStorage.removeItem(CD_KEY); } catch {}
      if (countdownTimerId) { clearTimeout(countdownTimerId); countdownTimerId = null; }
    }

    // On load: apply 5:10 fixed cooldown if still active; else fall back to existing local window
    (function initOnLoad(){
      updateLimitUI();
      let endStr = null;
      try { endStr = localStorage.getItem(CD_KEY); } catch {}
      const end = endStr ? parseInt(endStr, 10) : 0;
      const left = end ? (end - Date.now()) : 0;
      if (left > 0) {
        startCooldown(left);
      } else {
        const rem = nextAllowedMs();
        if (rem > 0) startCooldown(rem);
      }
    })();

    // ---- Submit handler
    async function sendToInverter(e) {
      e.preventDefault();
      if ($('#sendBtn').classList.contains('disabled')) return;

      const serial = ($('#serial').value || '').trim();
      if (!serial) { $('#status').innerHTML = '<span class="err">serial is required.</span>'; return; }

      // Block submit if more than 2 settings selected
      if (countSelectedSettings() > 2) {
        $('#status').innerHTML = '<span class="err">Only 2 inputs can be done at a time.</span>';
        return;
      }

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
          $('#status').innerHTML = '<span class="ok">Success: command queued.</span>';
          // Start fixed 5:10 cooldown (overrides local-window logic)
          startCooldown(FIXED_COOLDOWN_MS);
          // still log locally for your existing window logic
          pushLog(Date.now());
        } else if (text === 'too_many_changes') {
          $('#status').innerHTML = '<span class="err">Only 2 inputs can be done at a time.</span>';
        } else if (text.startsWith('rate_limited')) {
          const parts = text.split(':');
          const seconds = parts[1] ? parseInt(parts[1], 10) : 300;
          startCooldown(seconds * 1000);
          $('#status').innerHTML = '<span class="err">Rate limit: please wait before sending more changes.</span>';
        } else {
          $('#status').innerHTML = '<span class="err">Failed (' + text + ')</span>';
        }
      } catch (err) {
        $('#status').innerHTML = '<span class="err">Error: ' + err.message + '</span>';
      }
    }

    $('#settingsForm').addEventListener('submit', sendToInverter);
  </script>
</body>
</html>
  <?php
  exit;
}

// ---------- API MODE (JSON or legacy) ----------
header('Content-Type: text/plain; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($method === 'OPTIONS') { http_response_code(204); exit; }

$serial = isset($_GET['serial']) ? trim($_GET['serial']) : '';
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

// ---------- NEW: enforce at most 2 setting changes per request ----------
$settingKeysLimit = ['mainslowcut','mainshighcut','flowcut','fhighcut','islanddelay','restartdelay'];
$changedCount = 0;
foreach ($settingKeysLimit as $k) {
  if (array_key_exists($k, $payload)) $changedCount++;
}
if ($changedCount > 2) {
  echo 'too_many_changes';
  exit;
}

// Attach a server timestamp (useful for device-side freshness checks)
$payload['_server_ts'] = gmdate('Y-m-d\TH:i:s\Z');

// Encode canonical JSON
$toinverterJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// ---------- DB WRITE + RATE LIMIT (2 writes per 5 minutes per serial) ----------
try {
  // DB credentials
  $dsn  = 'mysql:host=database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com;dbname=dbsolar;charset=utf8mb4';
  $user = 'admin';
  $pass = 'zeroday3259';

  $pdo  = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);

  // Ensure a tiny write-log table exists
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS inverter_write_log (
      id INT AUTO_INCREMENT PRIMARY KEY,
      serial VARCHAR(128) NOT NULL,
      ts TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_serial_ts (serial, ts)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
  ");

  // Clean old rows occasionally (older than 2 days)
  $pdo->exec("DELETE FROM inverter_write_log WHERE ts < (NOW() - INTERVAL 2 DAY)");

  // Count writes in the last 5 minutes for this serial
  $stmtC = $pdo->prepare("
    SELECT COUNT(*) AS c
      FROM inverter_write_log
     WHERE serial = :serial
       AND ts >= (NOW() - INTERVAL 5 MINUTE)
  ");
  $stmtC->execute([':serial' => $serial]);
  $count = (int)($stmtC->fetch()['c'] ?? 0);

  if ($count >= 2) {
    // Find the oldest ts in the current 5-min window to compute remaining
    $stmtT = $pdo->prepare("
      SELECT ts
        FROM inverter_write_log
       WHERE serial = :serial
         AND ts >= (NOW() - INTERVAL 5 MINUTE)
       ORDER BY ts ASC
       LIMIT 1
    ");
    $stmtT->execute([':serial' => $serial]);
    $row = $stmtT->fetch();
    $remain = 300; // default
    if ($row && isset($row['ts'])) {
      $old = strtotime($row['ts']);
      $remain = max(0, 300 - (time() - $old));
    }
    echo 'rate_limited:' . $remain;
    exit;
  }

  // Optional: support overriding pending command via ?force=1
  $force = isset($_GET['force']) && $_GET['force'] == '1';

  if ($force) {
    $stmt = $pdo->prepare(
      'UPDATE inverter_data_now
         SET toinverter = :json
       WHERE serial = :serial'
    );
  } else {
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

  if ($stmt->rowCount() > 0) {
    // Log this successful write for rate limiting
    $ins = $pdo->prepare("INSERT INTO inverter_write_log (serial) VALUES (:serial)");
    $ins->execute([':serial' => $serial]);
    echo 'success';
  } else {
    echo 'failed';
  }
} catch (Throwable $e) {
  echo 'failed';
}
