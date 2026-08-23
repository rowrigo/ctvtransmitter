<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$db_file = __DIR__ . '/canales.json';

// Si el archivo no existe, crearlo vacío
if (!file_exists($db_file)) {
    file_put_contents($db_file, json_encode([]));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    echo file_get_contents($db_file);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (isset($input['canales']) && is_array($input['canales'])) {
        file_put_contents($db_file, json_encode(array_values($input['canales']), JSON_PRETTY_PRINT));
        echo json_encode(['status' => 'ok', 'canales' => $input['canales']]);
        exit;
    }
    echo json_encode(['status' => 'error', 'msg' => 'Datos inválidos']);
    exit;
}
