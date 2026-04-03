<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

if (strpos($user_agent, 'ELB-HealthChecker') !== false) {
    http_response_code(200);
    echo "OK";
    exit();
}

// Handle Google Play Data Safety URL check
if (isset($_GET['page']) && $_GET['page'] === 'delete-account') {
    header("Location: account_deletion.php");
    exit();
}

header("Location: login_new.php");
exit();
