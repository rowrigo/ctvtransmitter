<?php
header('Content-Type: application/json');

// Capturar datos en formato JSON o POST regular
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    $data = $_POST;
}

$action = $data['action'] ?? '';
$path   = trim($data['path'] ?? '');

// 1. Si es consulta de API interna, métricas o no trae path, PERMITIR SIEMPRE
if ($action === 'api' || empty($path)) {
    http_response_code(200);
    echo json_encode(['status' => 'OK']);
    exit;
}

// 2. Cargar base de datos de usuarios
$users_file = __DIR__ . '/users.json';
if (!file_exists($users_file)) {
    http_response_code(200);
    exit;
}

$users = json_decode(file_get_contents($users_file), true) ?: [];
$authorized = false;

// 3. Validar si el canal solicitado pertenece a un cliente activo
foreach ($users as $u) {
    if (isset($u['stream_id']) && $u['stream_id'] === $path) {
        if (($u['status'] ?? 'active') === 'active') {
            $authorized = true;
            break;
        }
    }
}

if ($authorized) {
    http_response_code(200);
    echo json_encode(['status' => 'OK']);
} else {
    // Denegar únicamente si es un stream no registrado o cliente suspendido
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized channel']);
}
