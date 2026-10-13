<?php
header('Content-Type: application/json');

$out = [];
$errorLogs = ['/var/log/nginx/error.log', '/var/log/php-fpm.log', '/var/log/php8.1-fpm.log', '/var/log/php8.2-fpm.log', '/var/log/php8.3-fpm.log'];
foreach ($errorLogs as $el) {
    if (file_exists($el) && is_readable($el)) {
        $lines = file($el);
        $out[basename($el)] = array_slice($lines, -30);
    }
}

echo json_encode($out, JSON_PRETTY_PRINT);
