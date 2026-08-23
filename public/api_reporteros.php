<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

$db_file = __DIR__ . '/reporteros.json';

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
    if (isset($input['reporteros']) && is_array($input['reporteros'])) {
        file_put_contents($db_file, json_encode(array_values($input['reporteros']), JSON_PRETTY_PRINT));
        echo json_encode(['status' => 'ok', 'reporteros' => $input['reporteros']]);
        exit;
    }
    echo json_encode(['status' => 'error', 'msg' => 'Datos inválidos']);
    exit;
}
