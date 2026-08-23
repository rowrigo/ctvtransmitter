<?php
require_once __DIR__ . '/db.php';

$error = '';

// Si ya tiene sesión iniciada, enviar directo a su panel
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header("Location: /admin_users.php");
    } else {
        header("Location: /mi_enlace.php");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['user'] ?? '');
    $p = trim($_POST['pass'] ?? '');

    $users = getUsers();
    $found = null;

    foreach ($users as $user) {
        if ($user['username'] === $u) {
            $found = $user;
            break;
        }
    }

    if ($found && password_verify($p, $found['password'])) {
        if ($found['status'] === 'suspended') {
            $error = 'Tu cuenta ha sido suspendida. Contacta a soporte.';
        } else {
            $_SESSION['user_id'] = $found['id'];
            $_SESSION['user_name'] = $found['name'];
            $_SESSION['user_username'] = $found['username'];
            $_SESSION['user_role'] = $found['role'];
            $_SESSION['user_stream'] = $found['stream_id'];

            if ($found['role'] === 'admin') {
                header("Location: /admin_users.php");
            } else {
                header("Location: /mi_enlace.php");
            }
            exit;
        }
    } else {
        $error = 'Usuario o contraseña incorrectos';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Acceso al Sistema | CTV SRT Matrix</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    body { background:#0a0e17; color:#fff; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px; }
    .login-card { background:#111827; border:1px solid rgba(255,255,255,0.08); border-radius:18px; padding:36px 28px; width:100%; max-width:400px; box-shadow:0 15px 35px rgba(0,0,0,0.5); text-align:center; }
    .icon { font-size:2.5rem; color:#00f2fe; margin-bottom:12px; }
    h2 { margin-bottom:6px; font-size:1.4rem; }
    p { color:#94a3b8; font-size:0.85rem; margin-bottom:24px; }
    .form-group { margin-bottom:16px; text-align:left; }
    label { display:block; font-size:0.75rem; color:#94a3b8; margin-bottom:6px; text-transform:uppercase; font-weight:600; }
    input { width:100%; background:#1e293b; border:1px solid #334155; color:#fff; padding:12px 14px; border-radius:8px; outline:none; font-size:0.95rem; }
    input:focus { border-color:#00f2fe; }
    button { width:100%; background:linear-gradient(135deg, #00f2fe, #4facfe); border:none; color:#000; font-weight:bold; padding:12px; border-radius:8px; font-size:1rem; cursor:pointer; margin-top:8px; }
    .error { background:rgba(239,68,68,0.15); border:1px solid #ef4444; color:#fca5a5; padding:10px; border-radius:8px; font-size:0.8rem; margin-bottom:16px; }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="icon"><i class="fa-solid fa-network-wired"></i></div>
    <h2>CTV Matrix Portal</h2>
    <p>Ingresa tus credenciales para acceder a tus enlaces de transmisión.</p>

    <?php if ($error): ?>
      <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Usuario</label>
        <input type="text" name="user" required autofocus placeholder="Usuario">
      </div>
      <div class="form-group">
        <label>Contraseña</label>
        <input type="password" name="pass" required placeholder="••••••••">
      </div>
      <button type="submit">Iniciar Sesión</button>
    </form>
  </div>
</body>
</html>
