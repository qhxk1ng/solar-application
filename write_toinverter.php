<?php
// Combined UI + API for inverter writes.
// Visit with GET (optionally ?serial=...&customer=...) to open the HTML UI.
// POST JSON to the same URL (write_toinverter.php?serial=...) to queue commands.
// Legacy support: GET ?serial=...&toinverter=_k=v__k2=v2_

// ---------- ROUTING: decide UI vs API ----------
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = file_get_contents('php://input');
$ct = '';
if (isset($_SERVER['CONTENT_TYPE'])) $ct = $_SERVER['CONTENT_TYPE'];
elseif (isset($_SERVER['HTTP_CONTENT_TYPE'])) $ct = $_SERVER['HTTP_CONTENT_TYPE'];
$ct = strtolower((string)$ct);

$looksJson = ($rawBody !== false && $rawBody !== '' && ltrim((string)$rawBody) !== '' && (ltrim((string)$rawBody)[0] ?? '') === '{');
$hasLegacy  = isset($_GET['toinverter']);
$isJsonReq  = (strpos($ct, 'application/json') !== false) || $looksJson;

// Serve UI when it's a normal GET without legacy write attempt, regardless of query params like serial/customer.
if ($method === 'GET' && !$hasLegacy && !$isJsonReq) {
  // --------- HTML UI (the exact page you provided) ---------
  ?>
<?php
// write_toinverter.php — UI to edit settings and send JSON to write_toinverter.php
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
    .status { margin-top: 12px; font-weight: 600; }
    .ok { color: #16a34a; }
    .err { color: #dc2626; }
    .hint { font-size: 12px; color: #718096; }
    @media (max-width: 768px) { form { grid-template-columns: 1fr; } }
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
          <input name="serial" id="serial" required />
        </div>
        <div class="row">
          <label>Customer</label>
          <input name="Customer" id="customer" />
        </div>

        <!-- typical numeric settings (add/remove as needed) -->
        <div class="row">
          <label>mainslowcut</label>
          <input name="mainslowcut" type="number" step="1" placeholder="e.g. 190">
        </div>
        <div class="row">
          <label>mainshighcut</label>
          <input name="mainshighcut" type="number" step="1" placeholder="e.g. 264">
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

        <!-- optional meta -->
        <div class="row">
          <label>City</label>
          <input name="City" placeholder="e.g. Bangalore">
        </div>
        <div class="row">
          <label>Name</label>
          <input name="Name" placeholder="e.g. Ram">
        </div>

        <!-- raw JSON editor (optional power-user area) -->
        <div class="full">
          <label>Advanced: Send raw JSON (overrides form)</label>
          <textarea id="rawJson" rows="6" placeholder='{"mainslowcut":190,"mainshighcut":264}'></textarea>
          <div class="hint">If provided, this JSON body will be sent as-is.</div>
        </div>

        <div class="full actions">
          <button class="btn primary" type="submit">Send to inverter</button>
          <button class="btn ghost" type="button" onclick="history.back()">← Back</button>
        </div>
      </form>

      <div class="status" id="status"></div>
    </div>
  </div>

  <script>
    const $ = (s) => document.querySelector(s);
    const qs = new URLSearchParams(location.search);
    const serialFromUrl = qs.get('serial') || '';
    const customerFromUrl = qs.get('customer') || '';

    // Prefill header + inputs
    $('#serial').value = serialFromUrl;
    $('#customer').value = customerFromUrl;
    $('#hdr').textContent = (serialFromUrl ? `Serial: ${serialFromUrl}` : 'No serial in URL');

    function buildJsonFromForm() {
      // If raw JSON is provided, prefer it
      const raw = $('#rawJson').value.trim();
      if (raw) {
        try {
          return JSON.parse(raw);
        } catch (e) {
          throw new Error('Invalid JSON in Advanced box: ' + e.message);
        }
      }

      // Else build from fields (excluding serial)
      const data = Object.fromEntries(new FormData($('#settingsForm')).entries());
      delete data.serial;
      // remove empty values
      for (const k of Object.keys(data)) {
        if (data[k] === '') delete data[k];
      }
      return data;
    }

    async function sendToInverter(e) {
      e.preventDefault();
      const serial = ($('#serial').value || '').trim();
      if (!serial) {
        $('#status').innerHTML = '<span class="err">Serial is required.</span>';
        return;
      }

      let payload;
      try {
        payload = buildJsonFromForm();
      } catch (err) {
        $('#status').innerHTML = '<span class="err">' + err.message + '</span>';
        return;
      }

      try {
        const res = await fetch('<?= basename(__FILE__) ?>?serial=' + encodeURIComponent(serial), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const text = (await res.text()).trim();
        if (text === 'success') {
          $('#status').innerHTML = '<span class="ok">Success: command queued.</span>';
          // optionally clear the advanced box
          // $('#rawJson').value = '';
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
// (Optional) allow CORS for your dealer UI
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($method === 'OPTIONS') {
  http_response_code(204);
  exit;
}

$serial = isset($_GET['serial']) ? trim($_GET['serial']) : '';
if ($serial === '') {
  echo 'failed';
  exit;
}

// ---------- INPUT NORMALIZATION ----------
$payload = null;       // associative array we will persist as JSON
$rawLegacy = null;     // raw underscore string if provided

// 1) If JSON body present
if (strpos($ct, 'application/json') !== false) {
  $body = $rawBody;
  if ($body !== false && $body !== '') {
    $decoded = json_decode($body, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
      $payload = $decoded;
    } else {
      echo 'failed'; // bad JSON
      exit;
    }
  }
} else {
  // Some clients forget the header; accept if body "looks like" JSON
  $trim = ltrim((string)$rawBody);
  if ($trim !== '' && ($trim[0] ?? '') === '{') {
    $decoded = json_decode($rawBody, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
      $payload = $decoded;
    }
  }
}

// 2) Else, try legacy GET ?toinverter=_k=v__k2=v2_
if ($payload === null) {
  $rawLegacy = isset($_GET['toinverter']) ? trim($_GET['toinverter']) : '';
  if ($rawLegacy !== '') {
    // normalize leading/trailing underscores
    // example: _mainslowcut=180__mainshighcut=280_
    $s = $rawLegacy;
    // ensure non-empty before indexing
    if ($s !== '' && $s[0] === '_') $s = substr($s, 1);
    if ($s !== '' && substr($s, -1) === '_') $s = substr($s, 0, -1);

    $pairs = array_filter(explode('_', $s), 'strlen'); // ["mainslowcut=180", "mainshighcut=280"]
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
if ($payload === null || !is_array($payload) || count($payload) === 0) {
  echo 'failed';
  exit;
}

// ---------- OPTIONAL: whitelist / coerce types ----------
$numericKeys = ['mainslowcut','mainshighcut','flowcut','fhighcut','islanddelay','restartdelay','phase','string','PIN','Phone','total'];
foreach ($payload as $k => $v) {
  // trim strings
  if (is_string($v)) $payload[$k] = trim($v);
  // coerce common numerics when they are numeric strings
  if (in_array($k, $numericKeys, true) && is_numeric($payload[$k])) {
    // keep as string if your device expects string; otherwise cast:
    $payload[$k] = 0 + $payload[$k];
  }
}

// Attach a server timestamp so devices can compare freshness (optional)
$payload['_server_ts'] = gmdate('Y-m-d\TH:i:s\Z');

// Encode canonical JSON (no unicode escaping, compact)
$toinverterJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// ---------- DB WRITE ----------
try {
  // Replace with your actual DB creds
  $dsn  = 'mysql:host=YOUR_HOST;dbname=YOUR_DB;charset=utf8mb4';
  $user = 'YOUR_USER';
  $pass = 'YOUR_PASSWORD';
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
    // Only set a new command if there isn’t one pending already (same semantics as before)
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
  // Optionally log $e->getMessage()
  echo 'failed';
}
