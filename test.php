<?php
header('Content-Type: application/json');
$info = [
    'software' => $_SERVER['SERVER_SOFTWARE'] ?? '',
    'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? '',
    'nginx_conf' => glob('/etc/nginx/sites-enabled/*') ?: glob('/etc/nginx/conf.d/*'),
];
if (!empty($info['nginx_conf'])) {
    $first = $info['nginx_conf'][0];
    if (is_readable($first)) {
        $info['conf_content'] = file_get_contents($first);
    }
}
echo json_encode($info, JSON_PRETTY_PRINT);
