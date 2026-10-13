<?php
header('Content-Type: application/json');
$gitLog = shell_exec('git log -n 3 --oneline 2>&1');
$gitStatus = shell_exec('git status 2>&1');
echo json_encode([
    'log' => $gitLog,
    'status' => $gitStatus
], JSON_PRETTY_PRINT);
