<?php
// Get parameters
$serial = isset($_GET['serial']) ? trim($_GET['serial']) : '';
$raw = isset($_GET['toinverter']) ? trim($_GET['toinverter']) : '';

if ($serial === '' || $raw === '') {
    echo 'failed';
    exit;
}

// Process underscores:
// Remove leading/trailing underscores for parsing
if ($raw[0] === '_') {
    $raw = substr($raw, 1);
}
if (substr($raw, -1) === '_') {
    $raw = substr($raw, 0, -1);
}

// Replace double underscores with a unique marker
$raw = str_replace('__', '</p><p>', $raw);

// Replace remaining single underscores with </p><p>
$raw = str_replace('_', '</p><p>', $raw);

// Wrap the final string in <p>...</p>
$toinverter = '<p>' . $raw . '</p>';

// ---- DB connection ----
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username   = "admin";
$password   = "zeroday3259";
$dbname     = "dbsolar";

try {
    $pdo = new PDO(
        "mysql:host={$servername};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->prepare(
        'UPDATE inverter_data_now
         SET toinverter = :toinverter
         WHERE serial = :serial AND (toinverter IS NULL OR toinverter = "")'
    );
    $stmt->execute([
        ':toinverter' => $toinverter,
        ':serial'     => $serial,
    ]);

    echo ($stmt->rowCount() > 0) ? 'success' : 'failed';
} catch (Throwable $e) {
    echo 'failed';
}
