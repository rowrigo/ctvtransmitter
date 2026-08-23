<?php
require_once __DIR__ . '/db.php';

// Cierre de sesión
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: /login.php");
    exit;
}

// Validar inicio de sesión
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

// Función para restringir páginas a solo administradores
function requireAdmin() {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header("Location: /mi_enlace.php");
        exit;
    }
}
?>
