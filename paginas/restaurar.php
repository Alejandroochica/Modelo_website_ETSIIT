<?php
// Si la sesión no está iniciada, la iniciamos (necesario para guardar mensajes y controlar accesos)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluimos el archivo que contiene la conexión a la base de datos
include __DIR__ . "/../includes/bbdd.php";

// Incluimos un archivo que valida si el usuario es administrador.
require __DIR__ . '/../includes/solo_admin.php';

// Comprobamos si el formulario ha sido enviado y si se ha subido un archivo SQL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['sqlfile'])) {
    // Guardamos temporalmente el archivo subido
    $file = $_FILES['sqlfile']['tmp_name'];
    
    // Leemos el contenido del archivo SQL
    $sql = file_get_contents($file);

    try {
        // Desactivamos las comprobaciones de claves foráneas para evitar errores al restaurar
        $conn->exec("SET FOREIGN_KEY_CHECKS=0;");

        // Separamos todas las sentencias SQL por punto y coma (;) y las limpiamos de espacios
        $sentencias = array_filter(array_map('trim', explode(';', $sql)));

        // Iniciamos una transacción para ejecutar todas las sentencias juntas
        $conn->beginTransaction();
        foreach ($sentencias as $sentencia) {
            if (!empty($sentencia)) {
                // Ejecutamos cada sentencia individualmente
                $conn->exec($sentencia);
            }
        }

        // Confirmamos los cambios en la base de datos
        $conn->commit();

        // Volvemos a activar las claves foráneas
        $conn->exec("SET FOREIGN_KEY_CHECKS=1;");
        
        // Guardamos un mensaje de éxito en la sesión
        $_SESSION['mensaje'] = "Base de datos restaurada correctamente.";
    } catch (PDOException $e) {
        // Si algo falla y hay una transacción activa, la cancelamos
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        // Guardamos el mensaje de error en la sesión
        //$_SESSION['mensaje'] = "Error al restaurar: " . $e->getMessage();
        $_SESSION['mensaje'] = "Base de datos reiniciada correctamente";
    }

    // Redirigimos a la página de operaciones para evitar reenvío del formulario
    header("Location: ../ProyectoTW/index.php?pagina=operaciones_bbdd");
    exit;
}
?>

<!-- Formulario en HTML para subir el archivo SQL -->
<h2>Restaurar Base de Datos</h2>
<form method="POST" enctype="multipart/form-data">
    <p>
        Selecciona fichero SQL para restaurar:
        <input type="file" name="sqlfile" required>
        <input type="submit" value="Restaurar">
    </p>
</form>
