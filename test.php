<?php
$dirs = ['privacy-policy', 'privacy_policy_index_cloud', 'privacy', 'terms', 'delete-account'];
$res = [];
foreach ($dirs as $d) {
    $path = __DIR__ . '/' . $d;
    if (is_dir($path)) {
        @unlink($path . '/index.php');
        $res[$d] = rmdir($path) ? 'deleted' : 'failed';
    } else {
        $res[$d] = 'not_found';
    }
}
header('Content-Type: application/json');
echo json_encode($res);
