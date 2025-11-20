<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/log.php';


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

<form action="logout.php" method="POST" onsubmit="return confirmarLogout();">
    <button type="submit" name="logout">Cerrar sesión</button>
</form>

<script>
function confirmarLogout() {
    return confirm("¿Estás seguro de que deseas cerrar sesión?");
}
</script>
