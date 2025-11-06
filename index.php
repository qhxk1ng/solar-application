<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$user_agent = $_SERVER['HTTP_USER_AGENT'];

if (strpos($user_agent, 'ELB-HealthChecker') !== false) {
    http_response_code(200);
    echo "OK";
    exit();
}

header("Location: /login_new.php");
exit();
