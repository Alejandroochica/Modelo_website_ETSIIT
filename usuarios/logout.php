<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


//INcluimos el sistema de logs
require_once '../includes/log.php';


// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario'])) {
    // Si no hay sesión activa, redirigir al inicio
    header("Location: ../index.php");
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    //Registrar el cierre de sesión
    registrar_log("Usuario cerró sesión: " . $_SESSION['usuario']['email']);
    
    // Destruir la sesión
    session_unset();
    session_destroy();

    // Redirigir al index u otra página
    $_SESSION['mensaje'] = "Logout de sesión correcto.";
    header("Location: ../index.php");
    exit();
} else {
    // Si se accede directamente sin POST, por seguridad también podemos redirigir
    header("Location: ../index.php");
    exit();
}

?>
