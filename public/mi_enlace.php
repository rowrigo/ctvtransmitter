<?php
require_once __DIR__ . '/auth.php';

$users = getUsers();
$currentUser = null;

foreach ($users as $u) {
    if ($u['id'] === $_SESSION['user_id']) {
        $currentUser = $u;
        break;
    }
}

if (!$currentUser) {
    header("Location: /auth.php?logout=1");
    exit;
}

$host = $_SERVER['HTTP_HOST'];
$stream_id = $currentUser['stream_id'];
$created = $currentUser['billing']['created_at'];
$renewal = $currentUser['billing']['renewal_date'];
$cycle = $currentUser['billing']['cycle'];

$daysLeft = (int)((strtotime($renewal) - time()) / (60 * 60 * 24));
$hlsUrl = "https://{$host}/{$stream_id}/index.m3u8";
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel de Transmisión | CTV Master</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    body { background:#0a0e17; color:#f8fafc; padding:24px 16px; display:flex; justify-content:center; }
    .container { width:100%; max-width:850px; }
    header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:16px; }
    .welcome h1 { font-size:1.4rem; color:#fff; }
    .welcome p { color:#94a3b8; font-size:0.85rem; }
    
    .status-grid { display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:24px; }
    @media(max-width:640px) { .status-grid { grid-template-columns: 1fr; } }

    .info-card {
      background:linear-gradient(135deg, #111827, #1e293b); border:1px solid rgba(255,255,255,0.08);
      border-radius:12px; padding:16px 20px; display:flex; justify-content:space-between; align-items:center;
    }
    .badge { background:rgba(16,185,129,0.15); color:#34d399; padding:4px 10px; border-radius:20px; font-weight:bold; font-size:0.8rem; }

    .stream-tag { display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:20px; font-size:0.8rem; font-weight:bold; }
    .stream-online { background:rgba(239,68,68,0.2); color:#ef4444; border:1px solid rgba(239,68,68,0.4); }
    .stream-offline { background:#1e293b; color:#64748b; border:1px solid #334155; }
    .pulse-dot { width:7px; height:7px; background:#ef4444; border-radius:50%; box-shadow:0 0 8px #ef4444; }
    
    .card { background:#111827; border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:20px; margin-bottom:20px; }
    .card-title { font-size:1.1rem; color:#00f2fe; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
    
    .field-label { font-size:0.75rem; color:#94a3b8; text-transform:uppercase; font-weight:600; margin-bottom:4px; display:block; }
    .copy-box { display:flex; background:#0f172a; border-radius:6px; border:1px solid #334155; overflow:hidden; margin-bottom:14px; }
    .copy-box input { background:transparent; border:none; color:#cbd5e1; padding:10px 12px; width:100%; font-family:monospace; font-size:0.85rem; outline:none; }
    .copy-box button { background:#1e293b; border:none; color:#fff; padding:10px 16px; cursor:pointer; }
    .copy-box button:hover { background:#00f2fe; color:#000; }
    
    .grid-2 { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
    @media(max-width:600px) { .grid-2 { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
<div class="container">
  <header>
    <div class="welcome">
      <h1>Bienvenido, <?php echo htmlspecialchars($currentUser['name']); ?></h1>
      <p>Panel de Transmisión y Credenciales</p>
    </div>
    <a href="/auth.php?logout=1" style="color:#ef4444; text-decoration:none; font-size:0.9rem;"><i class="fa-solid fa-right-from-bracket"></i> Salir</a>
  </header>

  <!-- TARJETAS DE ESTADO Y VIGENCIA -->
  <div class="status-grid">
    <!-- Estado en Tiempo Real -->
    <div class="info-card">
      <div>
        <div style="font-size:0.75rem; color:#94a3b8; text-transform:uppercase; font-weight:600;">ESTADO DE TU SEÑAL</div>
        <div style="font-weight:bold; font-size:1.15rem; color:#fff; margin-top:2px;">
          Actual: <span id="clientCurrent" style="color:#00f2fe;">0</span> &nbsp;|&nbsp; Pico: <span id="clientPeak" style="color:#f59e0b;">0</span>
        </div>
        <div style="font-size:0.75rem; color:#64748b; margin-top:2px;">Conexiones en Vivo / Récord</div>
      </div>
      <div>
        <span class="stream-tag stream-offline" id="clientStatusTag">
          <i class="fa-solid fa-circle-xmark"></i> Offline
        </span>
      </div>
    </div>

    <!-- Facturación y Vigencia -->
    <div class="info-card">
      <div>
        <div style="font-size:0.75rem; color:#94a3b8; text-transform:uppercase; font-weight:600;">VIGENCIA DEL SERVICIO</div>
        <div style="font-weight:bold; font-size:1rem; color:#fff; margin-top:2px;">Ciclo <?php echo ucfirst($cycle); ?></div>
        <div style="font-size:0.75rem; color:#64748b; margin-top:2px;">Renovación: <?php echo $renewal; ?></div>
      </div>
      <div class="badge">
        <?php echo $daysLeft >= 0 ? "$daysLeft días restantes" : "Vencido"; ?>
      </div>
    </div>
  </div>

  <!-- 1. EMISIÓN OBS / VMIX -->
  <div class="card">
    <div class="card-title"><i class="fa-solid fa-tower-broadcast"></i> 1. Datos para Emitir (OBS / vMix Emisor)</div>
    
    <span class="field-label" style="color:#00f2fe;">Opción A: Transmisión SRT (Ultra baja latencia recomendada)</span>
    <div class="copy-box">
      <input type="text" id="srtPub" value="srt://<?php echo $host; ?>:8890?streamid=publish:<?php echo $stream_id; ?>&latency=200000" readonly>
      <button onclick="copy('srtPub')"><i class="fa-solid fa-copy"></i></button>
    </div>

    <span class="field-label" style="color:#f59e0b; margin-top:8px;">Opción B: Transmisión RTMP Estándar (Campos Separados)</span>
    <div class="grid-2">
      <div>
        <span class="field-label">Servidor / URL:</span>
        <div class="copy-box">
          <input type="text" id="rtmpServer" value="rtmp://<?php echo $host; ?>:1935" readonly>
          <button onclick="copy('rtmpServer')"><i class="fa-solid fa-copy"></i></button>
        </div>
      </div>
      <div>
        <span class="field-label">Clave de Retransmisión (Stream Key):</span>
        <div class="copy-box">
          <input type="text" id="rtmpKey" value="<?php echo $stream_id; ?>" readonly>
          <button onclick="copy('rtmpKey')"><i class="fa-solid fa-copy"></i></button>
        </div>
      </div>
    </div>
  </div>

  <!-- 2. RECEPCIÓN EN OTRO OBS / VMIX -->
  <div class="card">
    <div class="card-title"><i class="fa-solid fa-tv"></i> 2. Datos para Recibir (OBS / vMix Receptor)</div>
    
    <span class="field-label">URL de Entrada Multimedia (SRT Caller):</span>
    <div class="copy-box">
      <input type="text" id="srtPlay" value="srt://<?php echo $host; ?>:8890?streamid=read:<?php echo $stream_id; ?>&latency=200000" readonly>
      <button onclick="copy('srtPlay')"><i class="fa-solid fa-copy"></i></button>
    </div>
  </div>

  <!-- 3. REPRODUCCIÓN WEB / IPTV / HLS -->
  <div class="card">
    <div class="card-title"><i class="fa-solid fa-circle-play"></i> 3. Reproductor Web / App Móvil (HLS M3U8)</div>
    
    <span class="field-label">URL de Reproducción HLS (.m3u8):</span>
    <div class="copy-box">
      <input type="text" id="hlsUrl" value="<?php echo $hlsUrl; ?>" readonly>
      <button onclick="copy('hlsUrl')"><i class="fa-solid fa-copy"></i></button>
    </div>
  </div>
</div>

<script>
  function copy(id) {
    const input = document.getElementById(id);
    navigator.clipboard.writeText(input.value);
    alert('Copiado al portapapeles:\n' + input.value);
  }

  async function checkMyStatus() {
    try {
      const res = await fetch('/api_my_status.php');
      if (!res.ok) return;
      const data = await res.json();

      const tagEl = document.getElementById('clientStatusTag');
      document.getElementById('clientCurrent').textContent = data.current;
      document.getElementById('clientPeak').textContent = data.peak;

      if (data.online) {
        tagEl.className = 'stream-tag stream-online';
        tagEl.innerHTML = '<span class="pulse-dot"></span> EN VIVO';
      } else {
        tagEl.className = 'stream-tag stream-offline';
        tagEl.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> Offline';
      }
    } catch (e) {
      console.warn('Error al verificar estado:', e);
    }
  }

  checkMyStatus();
  setInterval(checkMyStatus, 3000);
</script>
</body>
</html>
