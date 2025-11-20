<?php
require __DIR__ . '/../includes/bbdd.php'; // Conexión a BD PDO
require __DIR__ . '/../includes/log.php';  // Sistema de registro de logs
// Comprobamos que el usuario sea administrador mediante este archivo que hace la validación
require __DIR__ . '/../includes/solo_admin.php';

if (isset($_POST['dni'])) {
    $dni = $_POST['dni'];

    // Obtener el email antes de borrar para log
    $stmt = $conn->prepare("SELECT email FROM usuarios WHERE dni = ?");
    $stmt->execute([$dni]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    // Borrar el usuario
    $stmt = $conn->prepare("DELETE FROM usuarios WHERE dni = ?");
    $stmt->execute([$dni]);

    // Registrar el log solo si el usuario existía y redirección con mensaje de exito o error
    if ($usuario) {
        registrar_log("Usuario borrado por admin: {$usuario['email']}");
        header("Location: ../index.php?pagina=usuarios&mensaje=ok");
        exit;
    } else {
        registrar_log("Intento de borrar usuario no existente con DNI: {$dni}");
        header("Location: ../index.php?pagina=usuarios&mensaje=error");
        exit;
    }

} else {
    header("Location: ../index.php?pagina=usuarios");
    exit;
}

?>