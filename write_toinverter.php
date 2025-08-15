<?php
// write_toinverter.php
header('Content-Type: text/plain');

// ---- DB credentials (from your prompt) ----
$servername = "database-1.cnq840u8mfa7.us-east-2.rds.amazonaws.com";
$username   = "admin";
$password   = "zeroday3259";
$dbname     = "dbsolar";

// ---- Inputs ----
// Expecting: serial (required), toinverter (required)
$serial     = isset($_POST['serial']) ? trim($_POST['serial']) : '';
$toinverter = isset($_POST['toinverter']) ? trim($_POST['toinverter']) : '';

if ($serial === '' || $toinverter === '') {
    echo 'failed';
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host={$servername};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    // Update only if current toinverter is NULL or empty string
    $stmt = $pdo->prepare(
        'UPDATE inverter_data_now
         SET toinverter = :toinverter
         WHERE serial = :serial AND (toinverter IS NULL OR toinverter = "")'
    );
    $stmt->execute([
        ':toinverter' => $toinverter,
        ':serial'     => $serial,
    ]);

    // If a row was updated, we wrote successfully
    if ($stmt->rowCount() > 0) {
        echo 'success';
    } else {
        // Either row not found or toinverter already had a value
        echo 'failed';
    }
} catch (Throwable $e) {
    // For safety, don't leak errors; just return failed
    http_response_code(500);
    echo 'failed';
}
