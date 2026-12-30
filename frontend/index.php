<?php
require_once __DIR__ . '/../backend/src/Auth.php';
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    // Si el usuario no está logueado, redirige al formulario de login
    header("Location: login.php");
    exit();
} else {
    // Si el usuario está logueado, redirige al dashboard (o a la primera página permitida)
    header("Location: dashboard.php");
    exit();
}
?>
