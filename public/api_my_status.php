<?php
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');

$stream_id = $_SESSION['user_stream'] ?? '';
if (empty($stream_id)) {
    echo json_encode(['online' => false, 'current' => 0, 'peak' => 0]);
    exit;
}

function fetchMtx($path) {
    $url = "http://mediamtx:9997" . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 1);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res ? json_decode($res, true) : null;
}

$current = 0;
$is_online = false;

// 1. Estado de la señal y lectores directos en Path
$pathsData = fetchMtx('/v3/paths/list');
if (!empty($pathsData['items'])) {
    foreach ($pathsData['items'] as $item) {
        $pName = $item['name'] ?? '';
        if ($pName === $stream_id) {
            $is_online = !empty($item['ready']) || !empty($item['source']);
            $current += count($item['readers'] ?? []);
            break;
        }
    }
}

// 2. Conexiones SRT activas
$srtData = fetchMtx('/v3/srtconns/list');
if (!empty($srtData['items'])) {
    foreach ($srtData['items'] as $c) {
        $path = $c['path'] ?? '';
        $state = $c['state'] ?? '';
        $query = $c['query'] ?? '';
        
        // Si coincide con el canal y es lector (o tiene streamid de lectura)
        if (($path === $stream_id || strpos($query, 'read:' . $stream_id) !== false || strpos($query, $stream_id) !== false) && $state !== 'publish') {
            $current++;
        }
        if (($path === $stream_id || strpos($query, 'publish:' . $stream_id) !== false) && $state === 'publish') {
            $is_online = true;
        }
    }
}

// 3. Conexiones RTMP activas
$rtmpData = fetchMtx('/v3/rtmpconns/list');
if (!empty($rtmpData['items'])) {
    foreach ($rtmpData['items'] as $c) {
        $path = $c['path'] ?? '';
        $state = $c['state'] ?? '';
        if ($path === $stream_id && $state === 'read') {
            $current++;
        }
        if ($path === $stream_id && $state === 'publish') {
            $is_online = true;
        }
    }
}

// 4. Reproductores Web HLS activos
$hlsData = fetchMtx('/v3/hlsmuxers/list');
if (!empty($hlsData['items'])) {
    foreach ($hlsData['items'] as $m) {
        $p = $m['path'] ?? ($m['name'] ?? '');
        if ($p === $stream_id) {
            $hlsReaders = (int)($m['readerCount'] ?? ($m['readers'] ?? 0));
            $current += $hlsReaders;
        }
    }
}

// 5. Gestión del Pico Máximo (Peak)
$peak_file = __DIR__ . '/peaks.json';
$peaks = file_exists($peak_file) ? json_decode(file_get_contents($peak_file), true) : [];

if (!$is_online) {
    $peaks[$stream_id] = 0;
    $current = 0;
} else {
    $current_peak = $peaks[$stream_id] ?? 0;
    if ($current > $current_peak) {
        $peaks[$stream_id] = $current;
    }
}
@file_put_contents($peak_file, json_encode($peaks));

echo json_encode([
    'online' => $is_online,
    'current' => $current,
    'peak' => $peaks[$stream_id] ?? 0
]);
