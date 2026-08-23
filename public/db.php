<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_file = __DIR__ . '/users.json';

function getUsers() {
    global $db_file;
    if (!file_exists($db_file)) return [];
    return json_decode(file_get_contents($db_file), true) ?: [];
}

function saveUsers($users) {
    global $db_file;
    file_put_contents($db_file, json_encode(array_values($users), JSON_PRETTY_PRINT));
}
?>
