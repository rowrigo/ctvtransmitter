<?php
require_once __DIR__ . '/auth.php';
requireAdmin();

$users = getUsers();
$msg = '';
$host = $_SERVER['HTTP_HOST'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $name = trim($_POST['name']);
        $username = trim(strtolower($_POST['username']));
        $password = trim($_POST['password']);
        $stream_id = trim(strtolower($_POST['stream_id']));
        $cycle = $_POST['cycle'];
        $created_at = date('Y-m-d');
        $renewal_date = date('Y-m-d', strtotime("+$cycle"));

        $exists = false;
        foreach ($users as $u) {
            if ($u['username'] === $username) { $exists = true; break; }
        }

        if (!$exists) {
            $users[] = [
                'id' => 'usr_' . substr(md5(uniqid()), 0, 8),
                'name' => $name,
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'client',
                'status' => 'active',
                'stream_id' => $stream_id,
                'billing' => [
                    'cycle' => $cycle,
                    'created_at' => $created_at,
                    'renewal_date' => $renewal_date
                ]
            ];
            saveUsers($users);
            $msg = 'Cliente creado exitosamente';
        } else {
            $msg = 'El nombre de usuario ya existe';
        }
    }

    if ($_POST['action'] === 'update_dates') {
        $id = $_POST['user_id'];
        $new_renewal = $_POST['renewal_date'];
        $new_status = $_POST['status'];

        foreach ($users as &$u) {
            if ($u['id'] === $id) {
                $u['billing']['renewal_date'] = $new_renewal;
                $u['status'] = $new_status;
                break;
            }
        }
        saveUsers($users);
        $msg = 'Datos actualizados correctamente';
    }

    if ($_POST['action'] === 'change_password') {
        $id = $_POST['user_id'];
        $new_pass = trim($_POST['new_password']);

        if (!empty($new_pass)) {
            foreach ($users as &$u) {
                if ($u['id'] === $id) {
                    $u['password'] = password_hash($new_pass, PASSWORD_DEFAULT);
                    break;
                }
            }
            saveUsers($users);
            $msg = 'Contraseña actualizada correctamente';
        }
    }

    if ($_POST['action'] === 'delete') {
        $id = $_POST['user_id'];
        $users = array_filter($users, fn($u) => $u['id'] !== $id);
        saveUsers($users);
        $msg = 'Cliente eliminado';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard & Métricas | CTV Broadcast</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    body { background:#0a0e17; color:#f8fafc; padding:24px 16px; }
    .container { max-width:1250px; margin:0 auto; }
    header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:16px; }
    h1 { font-size:1.4rem; color:#00f2fe; display:flex; align-items:center; gap:10px; }
    .nav-links a { color:#94a3b8; text-decoration:none; margin-left:14px; font-size:0.9rem; }
    .nav-links a:hover { color:#00f2fe; }

    .metrics-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:24px; }
    .metric-card { background:#111827; border:1px solid rgba(255,255,255,0.08); border-radius:12px; padding:16px; display:flex; align-items:center; gap:14px; box-shadow:0 4px 12px rgba(0,0,0,0.2); }
    .metric-icon { width:46px; height:46px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
    .metric-data h4 { font-size:0.75rem; color:#94a3b8; text-transform:uppercase; margin-bottom:4px; }
    .metric-data div { font-size:1.15rem; font-weight:bold; color:#fff; }
    .progress-bg { width:100%; height:4px; background:#1e293b; border-radius:2px; margin-top:6px; overflow:hidden; }
    .progress-bar { height:100%; width:0%; transition:width 0.3s ease; }

    .card { background:#111827; border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:20px; margin-bottom:24px; }
    .form-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px; }
    label { font-size:0.75rem; color:#94a3b8; text-transform:uppercase; font-weight:600; display:block; margin-bottom:4px; }
    input, select { width:100%; background:#1e293b; border:1px solid #334155; color:#fff; padding:10px; border-radius:8px; outline:none; }
    input:focus, select:focus { border-color:#00f2fe; }
    button.btn-add { background:linear-gradient(135deg, #00f2fe, #4facfe); border:none; color:#000; font-weight:bold; padding:10px 20px; border-radius:8px; cursor:pointer; margin-top:20px; }
    
    table { width:100%; border-collapse:collapse; margin-top:10px; text-align:left; font-size:0.85rem; }
    th { background:#1e293b; color:#94a3b8; padding:12px 10px; text-transform:uppercase; font-size:0.75rem; }
    td { padding:12px 10px; border-bottom:1px solid rgba(255,255,255,0.05); vertical-align:middle; }
    
    .status-badge { padding:4px 8px; border-radius:6px; font-weight:bold; font-size:0.75rem; }
    .status-active { background:rgba(16,185,129,0.2); color:#34d399; }
    .status-suspended { background:rgba(239,68,68,0.2); color:#f87171; }
    
    .stream-tag { display:inline-flex; align-items:center; gap:6px; padding:3px 8px; border-radius:20px; font-size:0.75rem; font-weight:600; }
    .stream-online { background:rgba(239,68,68,0.2); color:#ef4444; border:1px solid rgba(239,68,68,0.3); }
    .stream-offline { background:#1e293b; color:#64748b; }
    .pulse-dot { width:6px; height:6px; background:#ef4444; border-radius:50%; box-shadow:0 0 8px #ef4444; }

    .btn-action { background:#1e293b; border:1px solid #334155; color:#cbd5e1; padding:6px 10px; border-radius:6px; cursor:pointer; font-size:0.8rem; display:inline-flex; align-items:center; gap:5px; }
    .btn-action:hover { background:#334155; color:#fff; }

    .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.75); z-index:100; align-items:center; justify-content:center; }
    .modal.active { display:flex; }
    .modal-content { background:#111827; border:1px solid rgba(255,255,255,0.15); border-radius:14px; width:100%; max-width:600px; padding:24px; box-shadow:0 15px 35px rgba(0,0,0,0.5); }
    .modal-header { display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:12px; margin-bottom:16px; }
    .copy-box { display:flex; background:#0f172a; border-radius:6px; border:1px solid #334155; overflow:hidden; margin-bottom:10px; }
    .copy-box input { background:transparent; border:none; color:#cbd5e1; padding:8px 10px; width:100%; font-family:monospace; font-size:0.8rem; }
    .copy-box button { background:#1e293b; border:none; color:#fff; padding:8px 12px; cursor:pointer; }
    .copy-box button:hover { background:#00f2fe; color:#000; }
  </style>
</head>
<body>
<div class="container">
  <header>
    <h1><i class="fa-solid fa-users-gear"></i> Panel Administrativo de Clientes & Métricas</h1>
    <div class="nav-links">
      <a href="/auth.php?logout=1" style="color:#ef4444;"><i class="fa-solid fa-power-off"></i> Salir</a>
    </div>
  </header>

  <?php if ($msg): ?>
    <div style="background:#064e3b; color:#a7f3d0; padding:10px; border-radius:8px; margin-bottom:16px;"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>

  <!-- 1. TELEMETRÍA VPS -->
  <div class="metrics-grid">
    <div class="metric-card">
      <div class="metric-icon" style="background:rgba(56,189,248,0.15); color:#38bdf8;"><i class="fa-solid fa-microchip"></i></div>
      <div class="metric-data" style="flex:1;">
        <h4>Uso de CPU</h4>
        <div id="statCpu">0%</div>
        <div class="progress-bg"><div class="progress-bar" id="barCpu" style="background:#38bdf8;"></div></div>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-icon" style="background:rgba(168,85,247,0.15); color:#a855f7;"><i class="fa-solid fa-memory"></i></div>
      <div class="metric-data" style="flex:1;">
        <h4>Memoria RAM</h4>
        <div id="statRam">0 MB</div>
        <div class="progress-bg"><div class="progress-bar" id="barRam" style="background:#a855f7;"></div></div>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-icon" style="background:rgba(16,185,129,0.15); color:#10b981;"><i class="fa-solid fa-network-wired"></i></div>
      <div class="metric-data" style="flex:1;">
        <h4>Tráfico Total (TX/RX)</h4>
        <div id="statNet" style="font-size:0.95rem;">0 GB / 0 GB</div>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-icon" style="background:rgba(239,68,68,0.15); color:#ef4444;"><i class="fa-solid fa-tower-broadcast"></i></div>
      <div class="metric-data" style="flex:1;">
        <h4>Oyentes / Conectados</h4>
        <div id="statReaders">0 activos</div>
      </div>
    </div>
  </div>

  <!-- 2. CREAR CLIENTE -->
  <div class="card">
    <h3 style="margin-bottom:16px; font-size:1.1rem; color:#38bdf8;"><i class="fa-solid fa-user-plus"></i> Crear Nuevo Cliente</h3>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="form-grid">
        <div>
          <label>Nombre / Medio</label>
          <input type="text" name="name" required placeholder="Radio Casino 98.3 FM">
        </div>
        <div>
          <label>Usuario</label>
          <input type="text" name="username" required placeholder="casino983">
        </div>
        <div>
          <label>Contraseña</label>
          <input type="password" name="password" required placeholder="••••••••">
        </div>
        <div>
          <label>ID Canal SRT / RTMP</label>
          <input type="text" name="stream_id" required placeholder="casino983fm">
        </div>
        <div>
          <label>Ciclo</label>
          <select name="cycle">
            <option value="1 month">Mensual (1 Mes)</option>
            <option value="6 months">Semestral (6 Meses)</option>
            <option value="1 year">Anual (1 Año)</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn-add"><i class="fa-solid fa-plus"></i> Crear y Asignar Enlace</button>
    </form>
  </div>

  <!-- 3. LISTA DE CLIENTES -->
  <div class="card">
    <h3 style="margin-bottom:16px; font-size:1.1rem; color:#fff;"><i class="fa-solid fa-list-check"></i> Clientes Registrados</h3>
    <table>
      <thead>
        <tr>
          <th>Cliente / Usuario</th>
          <th>Canal Asignado</th>
          <th>Estado Señal</th>
          <th>Conectados (Actual / Pico)</th>
          <th>Renovación / Estado</th>
          <th>Herramientas</th>
          <th>Eliminar</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): if ($u['role'] === 'admin') continue; ?>
        <tr id="row_<?php echo $u['stream_id']; ?>">
          <td>
            <strong><?php echo htmlspecialchars($u['name']); ?></strong><br>
            <span style="color:#64748b;">@<?php echo htmlspecialchars($u['username']); ?></span>
          </td>
          <td><code style="color:#38bdf8;"><?php echo htmlspecialchars($u['stream_id']); ?></code></td>
          <td>
            <span class="stream-tag stream-offline" id="tag_<?php echo $u['stream_id']; ?>">
              <i class="fa-solid fa-circle-xmark"></i> Offline
            </span>
          </td>
          <td>
            <span id="readers_<?php echo $u['stream_id']; ?>" style="font-weight:bold; color:#94a3b8;">0 <small style="color:#64748b;">(Pico: 0)</small></span>
          </td>
          <td>
            <form method="POST" style="display:flex; align-items:center; gap:6px;">
              <input type="hidden" name="action" value="update_dates">
              <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
              <input type="date" name="renewal_date" value="<?php echo $u['billing']['renewal_date']; ?>" style="padding:4px; font-size:0.8rem; width:130px;">
              <select name="status" style="padding:4px; font-size:0.8rem; width:105px;">
                <option value="active" <?php echo $u['status'] === 'active' ? 'selected' : ''; ?>>Activo</option>
                <option value="suspended" <?php echo $u['status'] === 'suspended' ? 'selected' : ''; ?>>Suspendido</option>
              </select>
              <button type="submit" class="btn-action" title="Guardar Fechas y Estado"><i class="fa-solid fa-floppy-disk" style="color:#10b981;"></i></button>
            </form>
          </td>
          <td>
            <div style="display:flex; gap:6px;">
              <button class="btn-action" onclick="showLinks('<?php echo htmlspecialchars($u['name']); ?>', '<?php echo htmlspecialchars($u['stream_id']); ?>')">
                <i class="fa-solid fa-link" style="color:#38bdf8;"></i> Enlaces
              </button>
              <button class="btn-action" onclick="showPassModal('<?php echo $u['id']; ?>', '<?php echo htmlspecialchars($u['username']); ?>')">
                <i class="fa-solid fa-key" style="color:#f59e0b;"></i> Clave
              </button>
            </div>
          </td>
          <td>
            <form method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este cliente?');" style="display:inline;">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
              <button type="submit" class="btn-action" style="color:#ef4444;" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL: ENLACES -->
<div class="modal" id="linksModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 style="color:#00f2fe;" id="modalClientName">Datos del Enlace</h3>
      <button onclick="closeModal('linksModal')" style="background:transparent; border:none; color:#94a3b8; cursor:pointer; font-size:1.2rem;">&times;</button>
    </div>

    <label style="color:#38bdf8;">SRT Emisión (Caller / OBS Emisor):</label>
    <div class="copy-box">
      <input type="text" id="mSrtPub" readonly>
      <button onclick="copyVal('mSrtPub')"><i class="fa-solid fa-copy"></i></button>
    </div>

    <label style="color:#f59e0b;">RTMP Servidor:</label>
    <div class="copy-box">
      <input type="text" id="mRtmpServer" readonly>
      <button onclick="copyVal('mRtmpServer')"><i class="fa-solid fa-copy"></i></button>
    </div>

    <label style="color:#f59e0b;">RTMP Clave de Transmisión (Key):</label>
    <div class="copy-box">
      <input type="text" id="mRtmpKey" readonly>
      <button onclick="copyVal('mRtmpKey')"><i class="fa-solid fa-copy"></i></button>
    </div>

    <label style="color:#10b981;">SRT Recepción (Fuente Multimedia / OBS Receptor):</label>
    <div class="copy-box">
      <input type="text" id="mSrtPlay" readonly>
      <button onclick="copyVal('mSrtPlay')"><i class="fa-solid fa-copy"></i></button>
    </div>

    <label style="color:#a855f7;">HLS Playback (.m3u8):</label>
    <div class="copy-box">
      <input type="text" id="mHls" readonly>
      <button onclick="copyVal('mHls')"><i class="fa-solid fa-copy"></i></button>
    </div>
  </div>
</div>

<!-- MODAL: CONTRASEÑA -->
<div class="modal" id="passModal">
  <div class="modal-content" style="max-width:400px;">
    <div class="modal-header">
      <h3 style="color:#f59e0b;"><i class="fa-solid fa-key"></i> Cambiar Clave</h3>
      <button onclick="closeModal('passModal')" style="background:transparent; border:none; color:#94a3b8; cursor:pointer; font-size:1.2rem;">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="change_password">
      <input type="hidden" name="user_id" id="passUserId">
      <p style="font-size:0.85rem; color:#94a3b8; margin-bottom:12px;">Usuario: <strong id="passUsername" style="color:#fff;"></strong></p>
      <label>Nueva Contraseña</label>
      <input type="password" name="new_password" required placeholder="Escribe la nueva contraseña">
      <button type="submit" class="btn-add" style="width:100%; margin-top:14px;">Guardar Contraseña</button>
    </form>
  </div>
</div>

<script>
  const host = "<?php echo $host; ?>";

  function showLinks(name, streamId) {
    document.getElementById('modalClientName').textContent = 'Enlaces: ' + name;
    document.getElementById('mSrtPub').value = `srt://${host}:8890?streamid=publish:${streamId}&latency=200000`;
    document.getElementById('mRtmpServer').value = `rtmp://${host}:1935`;
    document.getElementById('mRtmpKey').value = streamId;
    document.getElementById('mSrtPlay').value = `srt://${host}:8890?streamid=read:${streamId}&latency=200000`;
    document.getElementById('mHls').value = `https://${host}/${streamId}/index.m3u8`;
    document.getElementById('linksModal').classList.add('active');
  }

  function showPassModal(userId, username) {
    document.getElementById('passUserId').value = userId;
    document.getElementById('passUsername').textContent = '@' + username;
    document.getElementById('passModal').classList.add('active');
  }

  function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
  }

  function copyVal(id) {
    const el = document.getElementById(id);
    navigator.clipboard.writeText(el.value);
    alert('Copiado:\n' + el.value);
  }

  async function fetchStats() {
    try {
      const res = await fetch('/api_stats.php');
      if (!res.ok) return;
      const data = await res.json();

      document.getElementById('statCpu').textContent = data.cpu + '%';
      document.getElementById('barCpu').style.width = Math.min(data.cpu, 100) + '%';

      document.getElementById('statRam').textContent = `${data.ram.used} / ${data.ram.total} MB (${data.ram.pct}%)`;
      document.getElementById('barRam').style.width = Math.min(data.ram.pct, 100) + '%';

      document.getElementById('statNet').textContent = `↓ ${data.network.rx} | ↑ ${data.network.tx}`;
      document.getElementById('statReaders').textContent = `${data.total_readers} activos`;

      document.querySelectorAll('[id^="tag_"]').forEach(tagEl => {
        const streamId = tagEl.id.replace('tag_', '');
        const rEl = document.getElementById('readers_' + streamId);
        
        if (data.streams[streamId] && data.streams[streamId].ready) {
          tagEl.className = 'stream-tag stream-online';
          tagEl.innerHTML = '<span class="pulse-dot"></span> EN VIVO';
          if (rEl) {
            rEl.innerHTML = `<span style="color:#00f2fe;">${data.streams[streamId].readers}</span> <span style="color:#64748b; font-size:0.75rem;">(Pico: ${data.streams[streamId].peak})</span>`;
          }
        } else {
          tagEl.className = 'stream-tag stream-offline';
          tagEl.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> Offline';
          if (rEl) rEl.innerHTML = `0 <small style="color:#64748b;">(Pico: 0)</small>`;
        }
      });
    } catch(e) {
      console.warn('Error obteniendo métricas:', e);
    }
  }

  fetchStats();
  setInterval(fetchStats, 3000);
</script>
</body>
</html>
