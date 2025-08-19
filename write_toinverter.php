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
    .hint { font-size: 12px; color: #718096; }
    @media (max-width: 768px) { form { grid-template-columns: 1fr; } }
    .examples { margin-top: 14px; font-size: 12px; color: #4a5568; }
    .examples code { background: #edf2f7; padding: 2px 6px; border-radius: 4px; display: inline-block; }
    .locked { background: #edf2f7; color: #4a5568; }
    input[readonly] { background: #edf2f7; }

    /* Verification panel */
    #verify { margin-top:16px; padding:12px; border:1px solid #e2e8f0; border-radius:8px; }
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

        <!-- typical numeric settings (add/remove as needed) -->
        <div class="row">
          <label>mainslowcut</label>
          <input name="mainslowcut" type="number" step="1" placeholder="e.g. 180">
        </div>
        <div class="row">
          <label>mainshighcut</label>
          <input name="mainshighcut" type="number" step="1" placeholder="e.g. 280">
        </div>
        <div class="row">
          <label>flowcut</label>
          <input name="flowcut" type="number" step="0.1" placeholder="e.g. 49.3">
        </div>
        <div class="row">
          <label>fhighcut</label>
          <input name="fhighcut" type="number" step="0.1" placeholder="e.g. 51.3">
        </div>
        <div class="row">
          <label>islanddelay (s)</label>
          <input name="islanddelay" type="number" step="1" placeholder="e.g. 23">
        </div>
        <div class="row">
          <label>restartdelay (s)</label>
          <input name="restartdelay" type="number" step="1" placeholder="e.g. 63">
        </div>
      </div>

      <div class="full actions">
        <button class="btn primary" type="submit">Send to inverter</button>
        <button class="btn ghost" type="button" onclick="history.back()">← Back</button>
      </div>
      </form>

      <div class="status" id="status"></div>

      <!-- Verification panel (uses existing telemetry feed; no new PHP) -->
      <div id="verify" style="display:none;">
        <strong>Verification</strong>
        <div id="verifyStatus">Waiting for device...</div>
      </div>
    </div>
  </div>

  <script>
    const $ = (s) => document.querySelector(s);
    const qs = new URLSearchParams(location.search);
    const serialFromUrl   = qs.get('serial')   || '';
    const customerFromUrl = qs.get('customer') || '';
    const appuserFromUrl  = qs.get('appuser')  || '';

    // Prefill header + inputs
    $('#serial').value = serialFromUrl;
    $('#customer').value = customerFromUrl;
    $('#hdr').textContent = (serialFromUrl ? `serial: ${serialFromUrl}` : 'No serial in URL');

    function buildJsonFromForm() {
      const data = Object.fromEntries(new FormData($('#settingsForm')).entries());
      // do not send serial/customer in the payload; serial goes in the URL,
      // customer is informational and read-only
      delete data.serial;
      delete data.Customer;
      for (const k of Object.keys(data)) {
        if (data[k] === '') delete data[k];
      }
      return data;
    }

    // --- Verification logic (no new PHP) ---
    // Polls the existing endpoint get_customer_data.php?appuser=... and looks for our serial.
    // If the device checks in AFTER we sent the command, we show a ✅ note.
    function showVerifyPanel(show) {
      const panel = document.getElementById('verify');
      panel.style.display = show ? 'block' : 'none';
    }

    function startVerification() {
      if (!appuserFromUrl || !serialFromUrl) return; // need both to verify
      showVerifyPanel(true);

      const startedAt = Date.now();
      let tries = 0;
      const maxTries = 12; // ~1 min if interval is 5s

      async function poll() {
        tries++;
        try {
          const res = await fetch(`http://indexinformatics.in/get_customer_data.php?appuser=${encodeURIComponent(appuserFromUrl)}`);
          const json = await res.json();
          if (json.status === 'success' && Array.isArray(json.data)) {
            const row = json.data.find(e => (e.Serial || e.serial) === serialFromUrl);
            if (row) {
              const ts = new Date(`${row.Date}T${row.Time}`);
              const vs = document.getElementById('verifyStatus');
              const faultText = (row.Fault === "0" || row.Fault === 0) ? "OK" : ("Fault " + row.Fault);
              vs.textContent = `Last check-in: ${row.Date} ${row.Time} | Status: ${faultText} | Today: ${row.Today} kWh | Total: ${row.Total} kWh`;
              if (!isNaN(ts) && ts.getTime() > startedAt) {
                vs.textContent += " — ✅ Device has checked in after your change.";
                return; // stop polling
              }
            }
          }
        } catch (e) {
          // ignore and continue
        }
        if (tries < maxTries) setTimeout(poll, 5000);
        else document.getElementById('verifyStatus').textContent += " — ⏱️ No new check-in yet.";
      }
      poll();
    }
    // --- end verification logic ---

    async function sendToInverter(e) {
      e.preventDefault();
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
          $('#status').innerHTML = '<span class="ok">Success: command queued.</span>';
          // kick off verification (only works if ?appuser=... is in the page URL)
          startVerification();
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

// Attach a server timestamp (useful for device-side freshness checks)
$payload['_server_ts'] = gmdate('Y-m-d\TH:i:s\Z');

// Encode canonical JSON
$toinverterJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// ---------- DB WRITE ----------
try {
  // DB credentials
  $dsn  = 'mysql:host=database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com;dbname=dbsolar;charset=utf8mb4';
  $user = 'admin';
  $pass = 'zeroday3259';

  $pdo  = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);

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

  echo ($stmt->rowCount() > 0) ? 'success' : 'failed';
} catch (Throwable $e) {
  echo 'failed';
}
