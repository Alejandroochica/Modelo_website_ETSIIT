<?php
require __DIR__ . '/../includes/bbdd.php'; // Conexión a BD PDO
require __DIR__ . '/../includes/log.php';  // Log del sistema
// Comprobamos que el usuario sea administrador mediante este archivo que hace la validación
require __DIR__ . '/../includes/solo_admin.php';


if (isset($_POST['id'])) {
    $id = (int) $_POST['id'];

    // Obtener información de la sala antes de borrarla
    $stmt = $conn->prepare("SELECT nombre FROM salas WHERE id = ?");
    $stmt->execute([$id]);
    $sala = $stmt->fetch(PDO::FETCH_ASSOC);

    // Borrar la sala
    $stmt = $conn->prepare("DELETE FROM salas WHERE id = ?");
    $stmt->execute([$id]);

    // Registrar log si la sala existía
    if ($sala) {
        registrar_log("Sala eliminada por admin: '{$sala['nombre']}'");
    } else {
        registrar_log("Intento de borrar sala inexistente con ID: {$id}");
    }

    //Redirección a salas
    $_SESSION['mensaje'] = "Sala borrada correctamente.";
    header("Location: ../index.php?pagina=salas");
    exit;
} else {    
    header("Location: ../index.php?pagina=salas");
    exit;
}
?>
