<?php
// Incluimos la conexión con la base de datos y el archivo de logs
include __DIR__ . "/../includes/bbdd.php";
include __DIR__ ."/../includes/log.php";

//Validar la autorizacion para esta página
require __DIR__ . '/../includes/solo_admin.php';

// Creamos array para los errores
$errores = [];
$confirmacion = false; // se pone a true si pasamos a la fase de confirmación

// Recogemos los valores del formulario
$nombre = $_POST['nombre'] ?? '';
$ubicacion = $_POST['ubicacion'] ?? '';
$puestos = $_POST['puestos'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';
$reservable = $_POST['reservable'] ?? '0';

// Si se ha enviado el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Comprobamos que los campos estén bien
    if (trim($nombre) === '') $errores[] = "El nombre es obligatorio.";
    if (trim($ubicacion) === '') $errores[] = "La ubicación es obligatoria.";
    if ((int)$puestos <= 0) $errores[] = "El número de puestos debe ser mayor que 0.";
    if (trim($descripcion) === '') $errores[] = "La descripción es obligatoria.";
    if ($reservable !== '0' && $reservable !== '1') $reservable = '0'; // Por si acaso

    //Guardamos la foto antes de confirmar para que a la hora de confirmar se reconozca el archivo
    if (isset($_FILES['Imagen']) && $_FILES['Imagen']['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['Imagen']['tmp_name'];
        $nombre_foto = basename($_FILES['Imagen']['name']);
        $nombre_unico = uniqid() . "_" . $nombre_foto;
        $ruta_temporal = __DIR__ . "/../img/tmp/" . $nombre_unico;
        move_uploaded_file($tmp_name, $ruta_temporal);
    
        // Guardamos la ruta relativa en la sesión
        $_SESSION['foto_temporal'] = "img/tmp/" . $nombre_unico;
    }


    // Si se ha pulsado el botón de confirmar y no hay errores
    if (isset($_POST['confirmar']) && empty($errores)) {
        try {
            // Insertamos la sala en la base de datos
            $stmt = $conn->prepare("INSERT INTO salas (nombre, ubicacion, puestos, descripcion, reservable)
                                    VALUES (:nombre, :ubicacion, :puestos, :descripcion, :reservable)");
            $stmt->execute([
                ':nombre' => $nombre,
                ':ubicacion' => $ubicacion,
                ':puestos' => (int)$puestos,
                ':descripcion' => $descripcion,
                ':reservable' => $reservable
            ]);
            $id_sala = $conn->lastInsertId(); // Guardamos el ID de la nueva sala

            // Si se ha subido una imagen
            if (isset($_SESSION['foto_temporal'])) {
                $foto_tmp = $_SESSION['foto_temporal']; // ej: img/tmp/uniqid_nombre.jpg
                $nombre_final = "sala_" . uniqid() . "_" . basename($foto_tmp);
                $ruta_final = "img/salas/" . $nombre_final;
        
                // Mover archivo
                rename(__DIR__ . "/../" . $foto_tmp, __DIR__ . "/../" . $ruta_final);
        
                // Guardar en la BBDD
                $stmt_foto = $conn->prepare("INSERT INTO fotos_salas (id_sala, foto) VALUES (:id_sala, :foto)");
                $stmt_foto->execute([
                    ':id_sala' => $id_sala,
                    ':foto' => $ruta_final
                ]);
        
                unset($_SESSION['foto_temporal']); // Limpiar
            }

            // Guardamos en el log la creación de la sala
            registrar_log("Sala creada: '{$nombre}' (ID: {$id_sala})");

            // Guardamos mensaje y redirigimos
            $_SESSION['mensaje'] = "Sala creada correctamente";
            header("Location: ../ProyectoTW/index.php?pagina=salas");
            exit;
        } catch (PDOException $e) {
            // Si hay error con la base de datos, lo guardamos en errores
            $errores[] = "Error en la base de datos: " . $e->getMessage();
        }
    } elseif (empty($errores)) {
        // Si no hay errores pero no es confirmación aún, pasamos a la fase de confirmación
        $confirmacion = true;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear sala</title>
</head>
<body>
    <h1>Crear sala</h1>

    <!-- Mostramos errores si hay -->
    <?php if (!empty($errores)): ?>
        <ul style="color: red;">
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- Formulario para crear sala -->
    <form action="" method="POST" enctype="multipart/form-data" novalidate>
        <label>Nombre:</label>
        <input type="text" name="nombre" value="<?= htmlspecialchars($nombre) ?>" <?= $confirmacion ? "readonly" : "" ?>><br>

        <label>Ubicación:</label>
        <input type="text" name="ubicacion" value="<?= htmlspecialchars($ubicacion) ?>" <?= $confirmacion ? "readonly" : "" ?>><br>

        <label>Número de puestos:</label>
        <input type="number" name="puestos" value="<?= htmlspecialchars($puestos) ?>" <?= $confirmacion ? "readonly" : "" ?>><br>

        <label>Descripción:</label>
        <input type="text" name="descripcion" value="<?= htmlspecialchars($descripcion) ?>" <?= $confirmacion ? "readonly" : "" ?>><br>

        <label>Reservable:</label>
        <select name="reservable" <?= $confirmacion ? "disabled" : "" ?>>
            <option value="1" <?= $reservable === '1' ? 'selected' : '' ?>>Sí</option>
            <option value="0" <?= $reservable === '0' ? 'selected' : '' ?>>No</option>
        </select><br>

        <label>Foto:</label>
        <input type="file" name="Imagen" accept="image/*" <?= $confirmacion ? "disabled" : "" ?>><br>
        

        <?php if (isset($_SESSION['foto_temporal'])): ?>
            <p><strong>Imagen subida:</strong></p>
            <img src="../<?= htmlspecialchars($_SESSION['foto_temporal']) ?>" alt="Imagen subida" style="max-width: 300px;"><br>
        <?php endif; ?>


        <?php if ($confirmacion): ?>
            <!-- Mostramos botón de confirmar si estamos en esa fase -->
            <p><strong>Revisa los datos antes de confirmar.</strong></p>
            <button type="submit" name="confirmar">Confirmar e insertar</button>
        <?php else: ?>
            <!-- Botón normal si aún no confirmamos -->
            <button type="submit" name="comprobar">Enviar</button>
        <?php endif; ?>
    </form>
</body>
</html>
