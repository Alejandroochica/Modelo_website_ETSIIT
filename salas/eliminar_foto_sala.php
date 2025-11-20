<?php
require __DIR__ . '/../includes/bbdd.php';
// Comprobamos que el usuario sea administrador mediante este archivo que hace la validación
require __DIR__ . '/../includes/solo_admin.php';

session_start();


//Obtiene las fotos a eliminar y las elimina...
if (!empty($_POST['fotos_a_eliminar']) && is_array($_POST['fotos_a_eliminar'])) {
    // una por una con el bucle
    foreach ($_POST['fotos_a_eliminar'] as $foto_id_a_eliminar) {
        $foto_id_a_eliminar = (int) $foto_id_a_eliminar;

        // Obtener ruta de la foto
        $stmt = $conn->prepare("SELECT foto FROM fotos_salas WHERE id = ?");
        $stmt->execute([$foto_id_a_eliminar]);
        $ruta_foto = $stmt->fetchColumn();

        // Borramos la foto
        if ($ruta_foto) {
            $ruta_fisica = __DIR__ . '/../' . $ruta_foto;
            if (file_exists($ruta_fisica)) {
                unlink($ruta_fisica);
            }
            // Borrar de la BBDD
            $stmt = $conn->prepare("DELETE FROM fotos_salas WHERE id = ?");
            $stmt->execute([$foto_id_a_eliminar]);
        }
    }
}
?>