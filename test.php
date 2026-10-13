<?php
header('Content-Type: application/json');
$log = file_exists('/tmp/debug_json.log') ? file_get_contents('/tmp/debug_json.log') : '';

$vgrids = [];
$freqs = [];

if (preg_match_all('/"vgrid"\s*:\s*"([0-9\.]+)"/i', $log, $vm)) {
    foreach ($vm[1] as $v) {
        $vf = floatval($v);
        if ($vf > 50) $vgrids[] = $vf;
    }
}

if (preg_match_all('/"freq"\s*:\s*"([0-9\.]+)"/i', $log, $fm)) {
    foreach ($fm[1] as $f) {
        $ff = floatval($f);
        if ($ff > 30) $freqs[] = $ff;
    }
}

echo json_encode([
    'vgrid_count' => count($vgrids),
    'vgrid_min' => !empty($vgrids) ? min($vgrids) : null,
    'vgrid_max' => !empty($vgrids) ? max($vgrids) : null,
    'freq_count' => count($freqs),
    'freq_min' => !empty($freqs) ? min($freqs) : null,
    'freq_max' => !empty($freqs) ? max($freqs) : null,
], JSON_PRETTY_PRINT);
