<?php
header('Content-Type: application/json; charset=utf-8');
$log = '';
if (file_exists('/tmp/debug_json.log')) {
    $log = substr(file_get_contents('/tmp/debug_json.log'), -4000);
}
echo json_encode([
    'debug_log' => $log
], JSON_PRETTY_PRINT);
