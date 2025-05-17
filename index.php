<?php
$user_agent = $_SERVER['HTTP_USER_AGENT'];

if (strpos($user_agent, 'ELB-HealthChecker') !== false) {
    http_response_code(200);
    echo "OK";
    exit();
}

header("Location: login_new.php");
exit();
