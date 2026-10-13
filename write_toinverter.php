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

require_once __DIR__ . '/db_config.php';

if (!checkRateLimit('write_inv_' . $serial, 30, 60)) {
    echo 'failed';
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // 1. Queue to inverter_data_now for JSON-based inverters
    $stmt = $pdo->prepare(
        'UPDATE inverter_data_now
         SET toinverter = :toinverter
         WHERE serial = :serial'
    );
    $stmt->execute([
        ':toinverter' => $toinverter,
        ':serial'     => $serial,
    ]);

    // 2. Queue to customer_data.echo for HTML/form-based inverters (post_data.php)
    try {
        $stmtEcho = $pdo->prepare(
            'UPDATE customer_data
             SET echo = :echo
             WHERE Serial = :serial'
        );
        $stmtEcho->execute([
            ':echo'   => $toinverter,
            ':serial' => $serial,
        ]);
    } catch (Throwable $e) {}

    // 3. Stage cut parameters and address into customer_data immediately
    $allowedKeys = [
        'mainslowcut', 'mainshighcut', 'flowcut', 'fhighcut', 'restartdelay', 'islanddelay',
        'Addrl1', 'Addrl2', 'PIN'
    ];
    $updates = [];
    $updateParams = [':serial' => $serial];
    foreach ($parts as $idx => $p) {
        if (strpos($p, '=') !== false) {
            list($k, $v) = explode('=', $p, 2);
            $k = trim($k);
            $v = trim($v);
            if (in_array($k, $allowedKeys)) {
                $pName = ':val_' . $idx;
                $updates[] = "`$k` = $pName";
                $updateParams[$pName] = $v;
            }
        }
    }
    if (!empty($updates)) {
        try {
            $cSql = "UPDATE customer_data SET " . implode(', ', $updates) . " WHERE Serial = :serial";
            $cStmt = $pdo->prepare($cSql);
            $cStmt->execute($updateParams);
        } catch (Throwable $ignore) {}
    }

    echo 'success';
} catch (Throwable $e) {
    echo 'failed';
}
