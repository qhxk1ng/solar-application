<?php
header('Content-Type: text/plain');
if (file_exists('/tmp/debug_json.log')) {
    $lines = file('/tmp/debug_json.log');
    echo implode('', array_slice($lines, -100));
} else {
    echo 'debug_json.log not found';
}
