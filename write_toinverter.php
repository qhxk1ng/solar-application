<?php
// Get parameters
$serial = isset($_GET['serial']) ? trim($_GET['serial']) : '';
$raw    = isset($_GET['toinverter']) ? trim($_GET['toinverter']) : '';

if ($serial === '' || $raw === '') {
    echo 'failed';
    exit;
}

// Normalize by removing any number of leading/trailing underscores
$raw = trim($raw, '_');

// Split on one or more underscores, drop empty pieces
$parts = preg_split('/_+/', $raw, -1, PREG_SPLIT_NO_EMPTY);

// Escape each part and wrap in <p>...</p>
$paras = array_map(function ($s) {
    return '<p>' . htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
}, $parts);

// Concatenate final HTML
$toinverter = implode('', $paras);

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
    // Consider logging $e->getMessage() to a file instead of echoing to users
    echo 'failed';
}
