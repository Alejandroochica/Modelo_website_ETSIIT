<?php
// Inicia sesión si no lo estuviese
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Si el usuario no es admin sale de la página redirigiendo a index
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
?>