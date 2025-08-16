<?php
/**
 * write_toinverter.php — accepts:
 *   1) POST application/json body  → preferred (new)
 *   2) GET  ?toinverter=<underscore-string>  → legacy compatibility
 *
 * Stores the resulting JSON in DB (field `toinverter`) for the given `serial`,
 * but only if the device has not yet pulled a pending command (same logic as before).
 *
 * Response: plain text "success" or "failed"
 */

// ---------- BASIC GUARDS ----------
header('Content-Type: text/plain; charset=utf-8');
// (Optional) allow CORS for your dealer UI
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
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

// Helper: detect JSON content type more robustly
$ct = '';
if (isset($_SERVER['CONTENT_TYPE'])) $ct = $_SERVER['CONTENT_TYPE'];
elseif (isset($_SERVER['HTTP_CONTENT_TYPE'])) $ct = $_SERVER['HTTP_CONTENT_TYPE'];
$ct = strtolower((string)$ct);

// 1) If JSON body present
if (strpos($ct, 'application/json') !== false) {
  $body = file_get_contents('php://input');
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
  $body = file_get_contents('php://input');
  $trim = ltrim((string)$body);
  if ($trim !== '' && ($trim[0] ?? '') === '{') {
    $decoded = json_decode($body, true);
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
