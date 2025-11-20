<?php
// Iniciar la sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir la conexión a la base de datos y funciones de log
require __DIR__ . '/../includes/bbdd.php';
require __DIR__ . '/../includes/log.php';

//Validar la autorizacion para esta página
require __DIR__ . '/../includes/solo_admin.php';

// Inicializar variables
$errores = [];
$confirmacion = false;
$fase = $_POST['fase'] ?? 'validar';

// Comprobar si se ha enviado el formulario con datos válidos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['guardar'])) {
    $id = (int) $_POST['id'];

    // Obtener datos de la sala desde la base de datos
    $stmt = $conn->prepare("SELECT * FROM salas WHERE id = ?");
    $stmt->execute([$id]);
    $sala = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sala) die("Sala no encontrada.");

    // Obtener fotos actuales de la sala
    $stmt = $conn->prepare("SELECT * FROM fotos_salas WHERE id_sala = ?");
    $stmt->execute([$id]);
    $fotos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cargar los datos del formulario o usar los actuales
    $nombre = $_POST['nombre'] !== '' ? trim($_POST['nombre']) : $sala['nombre'];
    $ubicacion = $_POST['ubicacion'] !== '' ? trim($_POST['ubicacion']) : $sala['ubicacion'];
    $puestos = $_POST['puestos'] !== '' ? (int) $_POST['puestos'] : (int) $sala['puestos'];
    $descripcion = $_POST['descripcion'] !== '' ? trim($_POST['descripcion']) : $sala['descripcion'];
    $reservable = isset($_POST['reservable']) ? (int) $_POST['reservable'] : (int) $sala['reservable'];

    if ($fase === 'validar') {
        // Guardar fotos marcadas para eliminar
        if (!empty($_POST['fotos_a_eliminar']) && is_array($_POST['fotos_a_eliminar'])) {
            $_SESSION['fotos_a_eliminar'] = array_map('intval', $_POST['fotos_a_eliminar']);
        } else {
            $_SESSION['fotos_a_eliminar'] = [];
        }

        // Validar nombre
        if (empty($nombre)) {
            $errores['nombre'] = "El nombre debe tener al menos 3 caracteres.";
        }

        // Validar puestos
        if ($puestos <= 0) {
            $errores['puestos'] = "El número de puestos debe ser positivo.";
        }

        // Si no hay errores, se pasa a la fase de confirmación
        if (empty($errores)) {
            $confirmacion = true;
        }

        // Procesar las fotos temporales subidas
        $_SESSION['fotos_temporales'] = [];
        if (!empty($_FILES['nuevas_fotos']['name'][0])) {
            foreach ($_FILES['nuevas_fotos']['tmp_name'] as $index => $tmp_name) {
                if ($_FILES['nuevas_fotos']['error'][$index] === UPLOAD_ERR_OK) {
                    $nombre_archivo = basename($_FILES['nuevas_fotos']['name'][$index]);
                    $ruta_temp = "img/tmp/" . uniqid("tmp_", true) . "_" . $nombre_archivo;
                    $ruta_completa = __DIR__ . "/../" . $ruta_temp;

                    if (move_uploaded_file($tmp_name, $ruta_completa)) {
                        $_SESSION['fotos_temporales'][] = $ruta_temp;
                    }
                }
            }
        }

    } elseif ($fase === 'confirmar') {
        // Eliminar fotos marcadas
        if (!empty($_POST['fotos_a_eliminar']) && is_array($_POST['fotos_a_eliminar'])) {
            foreach ($_POST['fotos_a_eliminar'] as $foto_id_a_eliminar) {
                $foto_id_a_eliminar = (int) $foto_id_a_eliminar;

                // Obtener ruta de la foto
                $stmt = $conn->prepare("SELECT foto FROM fotos_salas WHERE id = ?");
                $stmt->execute([$foto_id_a_eliminar]);
                $ruta_foto = $stmt->fetchColumn();

                // Borrar foto del sistema de archivos y de la base de datos
                if ($ruta_foto) {
                    $ruta_fisica = __DIR__ . '/../' . $ruta_foto;
                    if (file_exists($ruta_fisica)) {
                        unlink($ruta_fisica);
                    }
                    $stmt = $conn->prepare("DELETE FROM fotos_salas WHERE id = ?");
                    $stmt->execute([$foto_id_a_eliminar]);
                }
            }
        }

        // Actualizar los datos de la sala
        $stmt = $conn->prepare("UPDATE salas SET nombre = ?, ubicacion = ?, puestos = ?, descripcion = ?, reservable = ? WHERE id = ?");
        $stmt->execute([$nombre, $ubicacion, $puestos, $descripcion, $reservable, $id]);

        // Registrar en el log quién hizo el cambio
        $quien = $_SESSION['usuario']['email'] ?? 'desconocido';
        registrar_log("Sala ID {$id} editada por {$quien}");

        // Mover fotos temporales a definitivas y guardarlas en la base de datos
        if (!empty($_SESSION['fotos_temporales'])) {
            foreach ($_SESSION['fotos_temporales'] as $ruta_temporal) {
                $nombre_archivo = basename($ruta_temporal);
                $ruta_definitiva = "img/salas/" . uniqid("sala_", true) . "_" . $nombre_archivo;
                $ruta_origen = __DIR__ . "/../" . $ruta_temporal;
                $ruta_destino = __DIR__ . "/../" . $ruta_definitiva;

                if (rename($ruta_origen, $ruta_destino)) {
                    $stmt = $conn->prepare("INSERT INTO fotos_salas (id_sala, foto) VALUES (?, ?)");
                    $stmt->execute([$id, $ruta_definitiva]);
                }
            }
            // Eliminar referencias a las fotos temporales
            unset($_SESSION['fotos_temporales']);
        }

        // Redirigir con mensaje de éxito
        $_SESSION['mensaje'] = "Sala editada correctamente.";
        header("Location: ../ProyectoTW/index.php?pagina=salas");
        exit;
    }
} elseif (isset($_POST['id'])) {
    // Mostrar datos actuales de la sala al acceder por primera vez
    $id = (int) $_POST['id'];
    $stmt = $conn->prepare("SELECT * FROM salas WHERE id = ?");
    $stmt->execute([$id]);
    $sala = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sala) die("Sala no encontrada.");

    $stmt = $conn->prepare("SELECT * FROM fotos_salas WHERE id_sala = ?");
    $stmt->execute([$id]);
    $fotos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $nombre = $sala['nombre'];
    $ubicacion = $sala['ubicacion'];
    $puestos = $sala['puestos'];
    $descripcion = $sala['descripcion'];
    $reservable = $sala['reservable'];
    $confirmacion = false;
    $fase = 'validar';
} else {
    // Si no se ha pasado un ID, se termina la ejecución
    die("No se indicó la sala a editar.");
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Sala</title>
</head>
<body>
    <h1>Editar Sala</h1>

    <!-- Formulario para editar la sala -->
    <form action="" method="POST" enctype="multipart/form-data" novalidate>
        <!-- Campo oculto con el ID de la sala -->
        <input type="hidden" name="id" value="<?= $id ?>">


        <p>
            <label>Nombre:</label><br>
            <input type="text" name="nombre" value="<?= htmlspecialchars($nombre) ?>" <?= $confirmacion ? 'readonly' : '' ?>>
            <!-- Si estamos en confirmación, incluir también el campo oculto -->
            <?php if ($confirmacion): ?>
                <input type="hidden" name="nombre" value="<?= htmlspecialchars($nombre) ?>">
            <?php endif; ?>
            <!-- Mostrar error si hay -->
            <?= isset($errores['nombre']) ? "<br><span style='color:red;'>{$errores['nombre']}</span>" : '' ?>
        </p>

        <p>
            <label>Ubicación:</label><br>
            <input type="text" name="ubicacion" value="<?= htmlspecialchars($ubicacion) ?>" <?= $confirmacion ? 'readonly' : '' ?>>
            <?php if ($confirmacion): ?>
                <input type="hidden" name="ubicacion" value="<?= htmlspecialchars($ubicacion) ?>">
            <?php endif; ?>
        </p>

        <p>
            <label>Número de puestos:</label><br>
            <input type="number" name="puestos" value="<?= $puestos ?>" <?= $confirmacion ? 'readonly' : '' ?>>
            <?php if ($confirmacion): ?>
                <input type="hidden" name="puestos" value="<?= $puestos ?>">
            <?php endif; ?>
            <?= isset($errores['puestos']) ? "<br><span style='color:red;'>{$errores['puestos']}</span>" : '' ?>
        </p>

        <p>
            <label>Descripción:</label><br>
            <input type="text" name="descripcion" value="<?= htmlspecialchars($descripcion) ?>" <?= $confirmacion ? 'readonly' : '' ?>>
            <?php if ($confirmacion): ?>
                <input type="hidden" name="descripcion" value="<?= htmlspecialchars($descripcion) ?>">
            <?php endif; ?>
        </p>

        <p>
            <label>Reservable:</label><br>
            <select name="reservable" <?= $confirmacion ? 'disabled' : '' ?>>
                <option value="1" <?= $reservable ? 'selected' : '' ?>>Sí</option>
                <option value="0" <?= !$reservable ? 'selected' : '' ?>>No</option>
            </select>
            <?php if ($confirmacion): ?>
                <input type="hidden" name="reservable" value="<?= $reservable ?>">
            <?php endif; ?>
        </p>

        <p>
            <label>Fotos actuales:</label><br>
            <?php if ($fotos): ?>
                <?php foreach ($fotos as $foto): ?>
                    <div>
                        <!-- Mostrar foto -->
                        <img src="<?= htmlspecialchars($foto['foto']) ?>" alt="Foto"><br>
                        <!-- Solo permitir eliminar si no estamos en confirmación -->
                        <?php if (!$confirmacion): ?>
                            <label>
                                <input type="checkbox" name="fotos_a_eliminar[]" value="<?= $foto['id'] ?>">
                                Eliminar esta foto
                            </label>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <em>No hay fotos.</em>
            <?php endif; ?>
        </p>

        <?php if (!$confirmacion): ?>
            <!-- Solo mostrar input de nuevas fotos si no estamos confirmando -->
            <p>
                <label>Añadir nuevas fotos:</label><br>
                <input type="file" name="nuevas_fotos[]" multiple accept="image/*">
            </p>
        <?php endif; ?>

        <?php if ($confirmacion): ?>
            <!-- Si estamos confirmando, repetir campos ocultos de fotos a eliminar -->
            <?php if (!empty($_SESSION['fotos_a_eliminar'])): ?>
                <?php foreach ($_SESSION['fotos_a_eliminar'] as $id_foto_eliminar): ?>
                    <input type="hidden" name="fotos_a_eliminar[]" value="<?= $id_foto_eliminar ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            <p><strong>¿Está seguro de que desea guardar los cambios?</strong></p>
            <!-- Cambiar fase y enviar botón de confirmar -->
            <input type="hidden" name="fase" value="confirmar">
            <button class="boton" type="submit" name="guardar">Confirmar y Guardar</button>
        <?php else: ?>
            <!-- Botón de enviar normal -->
            <input type="hidden" name="fase" value="validar">
            <button class="boton" type="submit" name="guardar">Enviar</button>
        <?php endif; ?>
    </form>

</body>
</html>
