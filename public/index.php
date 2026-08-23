<?php
require_once __DIR__ . '/db.php';

// Si no hay sesión, al login
if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

// Si es admin, a su panel
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header("Location: /admin_users.php");
    exit;
}

// Si es cliente, a sus enlaces
header("Location: /mi_enlace.php");
exit;
