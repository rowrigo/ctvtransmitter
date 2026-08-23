<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

header('Content-Type: application/json');

// 1. CPU Real Instantáneo
function getCpuUsageInstant() {
    $stat1 = @file('/proc/stat');
    if (!$stat1) return 0;
    $info1 = preg_split('/\s+/', trim($stat1[0]));
    usleep(100000);
    $stat2 = @file('/proc/stat');
    if (!$stat2) return 0;
    $info2 = preg_split('/\s+/', trim($stat2[0]));

    $user = ($info2[1] + $info2[2]) - ($info1[1] + $info1[2]);
    $sys  = $info2[3] - $info1[3];
    $idle = $info2[4] - $info1[4];
    $total = $user + $sys + $idle;

    if ($total <= 0) return 0;
    return round((($user + $sys) / $total) * 100, 1);
}
$cpu_usage = getCpuUsageInstant();

// 2. RAM
$ram_total = 1; $ram_used = 0;
$meminfo = @file('/proc/meminfo');
if ($meminfo) {
    $data = [];
    foreach ($meminfo as $line) {
        if (strpos($line, ':') !== false) {
            list($key, $val) = explode(':', $line);
            $data[trim($key)] = (int)preg_replace('/[^0-9]/', '', $val);
        }
    }
    $total_kb = $data['MemTotal'] ?? 1;
    $avail_kb = $data['MemAvailable'] ?? $data['MemFree'] ?? 1;
    $ram_total = round($total_kb / 1024);
    $ram_used = round(($total_kb - $avail_kb) / 1024);
}
$ram_pct = round(($ram_used / max(1, $ram_total)) * 100, 1);

// 3. Tráfico Red
$rx_bytes = 0; $tx_bytes = 0;
if (file_exists('/proc/net/dev')) {
    $net = file_get_contents('/proc/net/dev');
    $lines = explode("\n", $net);
    foreach ($lines as $line) {
        if (strpos($line, ':') !== false && !strpos($line, 'lo:')) {
            $parts = preg_split('/\s+/', trim($line));
            $rx_bytes += (float)($parts[1] ?? 0);
            $tx_bytes += (float)($parts[9] ?? 0);
        }
    }
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

function fetchMtx($path) {
    $url = "http://mediamtx:9997" . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res ? json_decode($res, true) : null;
}

$streams = [];
$total_readers = 0;
$readersByPath = [];
$onlineStatus = [];

// Lectores y Publicadores SRT
$srtData = fetchMtx('/v3/srtconns/list');
if (!empty($srtData['items'])) {
    foreach ($srtData['items'] as $c) {
        $path = $c['path'] ?? '';
        $state = $c['state'] ?? '';
        $query = $c['query'] ?? '';
        
        // Extraer streamid de query si path está vacío
        if (!$path && preg_match('/(?:publish|read):([a-zA-Z0-9_\-]+)/', $query, $m)) {
            $path = $m[1];
        }

        if ($path) {
            if ($state === 'publish' || strpos($query, 'publish:') !== false) {
                $onlineStatus[$path] = true;
            } elseif ($state === 'read' || strpos($query, 'read:') !== false) {
                $readersByPath[$path] = ($readersByPath[$path] ?? 0) + 1;
                $total_readers++;
            }
        }
    }
}

// Lectores RTMP
$rtmpData = fetchMtx('/v3/rtmpconns/list');
if (!empty($rtmpData['items'])) {
    foreach ($rtmpData['items'] as $c) {
        $path = $c['path'] ?? '';
        $state = $c['state'] ?? '';
        if ($path) {
            if ($state === 'publish') {
                $onlineStatus[$path] = true;
            } elseif ($state === 'read') {
                $readersByPath[$path] = ($readersByPath[$path] ?? 0) + 1;
                $total_readers++;
            }
        }
    }
}

// Reproductores HLS
$hlsData = fetchMtx('/v3/hlsmuxers/list');
if (!empty($hlsData['items'])) {
    foreach ($hlsData['items'] as $m) {
        $path = $m['path'] ?? ($m['name'] ?? '');
        $rc = (int)($m['readerCount'] ?? ($m['readers'] ?? 0));
        if ($path && $rc > 0) {
            $readersByPath[$path] = ($readersByPath[$path] ?? 0) + $rc;
            $total_readers += $rc;
        }
    }
}

// Picos
$peak_file = __DIR__ . '/peaks.json';
$peaks = file_exists($peak_file) ? json_decode(file_get_contents($peak_file), true) : [];

// Paths activos
$pathsData = fetchMtx('/v3/paths/list');
if (!empty($pathsData['items'])) {
    foreach ($pathsData['items'] as $item) {
        $name = $item['name'] ?? '';
        if ($name) {
            $isReady = !empty($item['ready']) || !empty($item['source']) || !empty($onlineStatus[$name]);
            $directReaders = count($item['readers'] ?? []);
            $current = ($readersByPath[$name] ?? 0) + $directReaders;

            if (!$isReady) {
                $peaks[$name] = 0;
                $current = 0;
            } else {
                $pPeak = $peaks[$name] ?? 0;
                if ($current > $pPeak) {
                    $peaks[$name] = $current;
                }
            }

            $streams[$name] = [
                'ready' => $isReady,
                'readers' => $current,
                'peak' => $peaks[$name] ?? 0
            ];
        }
    }
}
@file_put_contents($peak_file, json_encode($peaks));

echo json_encode([
    'cpu' => $cpu_usage,
    'ram' => [
        'used' => $ram_used,
        'total' => $ram_total,
        'pct' => $ram_pct
    ],
    'network' => [
        'rx' => formatBytes($rx_bytes),
        'tx' => formatBytes($tx_bytes)
    ],
    'total_readers' => $total_readers,
    'streams' => $streams
]);
