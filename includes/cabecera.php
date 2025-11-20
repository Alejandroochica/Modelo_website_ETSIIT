<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . "/../includes/bbdd.php";

// Variables para mensajes
$mensaje_config = null;
$error_config = null;

// Mostrar mensajes guardados en sesión (si los hay) y luego borrar
if (isset($_SESSION['mensaje_config'])) {
    $mensaje_config = $_SESSION['mensaje_config'];
    unset($_SESSION['mensaje_config']);
}
if (isset($_SESSION['error_config'])) {
    $error_config = $_SESSION['error_config'];
    unset($_SESSION['error_config']);
}

// Cargar configuración
$stmt = $conn->query("SELECT clave, valor FROM config");
$config = [];
while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $config[$fila['clave']] = $fila['valor'];
}

// Ruta base relativa para recursos
$base_url = dirname($_SERVER['SCRIPT_NAME']);
$base_url = rtrim($base_url, '/') . '/';

// Procesar formulario de edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_config']) && isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'admin') {
    try {
        // Validación básica en servidor
        $nuevo_nombre = trim($_POST['nombreCentro']);
        $horaInicio = $_POST['horaInicio'];
        $horaFin = $_POST['horaFin'];

        if ($nuevo_nombre === '') {
            throw new Exception("El nombre del centro no puede estar vacío.");
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $horaInicio) || !preg_match('/^\d{2}:\d{2}$/', $horaFin)) {
            throw new Exception("Formato de hora incorrecto.");
        }

        $conn->prepare("UPDATE config SET valor = ? WHERE clave = 'nombreCentro'")->execute([$nuevo_nombre]);
        $conn->prepare("UPDATE config SET valor = ? WHERE clave = 'horaInicio'")->execute([$horaInicio]);
        $conn->prepare("UPDATE config SET valor = ? WHERE clave = 'horaFin'")->execute([$horaFin]);

        // Subir nuevo logo si se selecciona uno
        if (isset($_FILES['logoCentro']) && $_FILES['logoCentro']['error'] === UPLOAD_ERR_OK) {
            $nombreArchivo = basename($_FILES['logoCentro']['name']);

            // Ruta absoluta al directorio img
            $rutaDestino = __DIR__ . '/../img/' . $nombreArchivo;

            if (!move_uploaded_file($_FILES['logoCentro']['tmp_name'], $rutaDestino)) {
                throw new Exception("No se pudo mover el archivo a la carpeta img. Comprueba que exista y tenga permisos de escritura.");
            }

            $conn->prepare("UPDATE config SET valor = ? WHERE clave = 'logoCentro'")->execute(['img/' . $nombreArchivo]);
        }

        // Guardar mensaje de éxito en sesión
        $_SESSION['mensaje_config'] = "Configuración actualizada correctamente.";

        // Redirigir para evitar reenvío del formulario
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;

    } catch (Exception $e) {
        $_SESSION['error_config'] = $e->getMessage();
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_config'] = "Error al guardar los cambios: " . $e->getMessage();
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    }
}
?>

<header>
    <section class="logougr">
        <img src="<?= htmlspecialchars($base_url . $config['logoCentro']) ?>" alt="Logotipo del centro" style="max-height: 100px;">
    </section>

    <h1><?= htmlspecialchars($config['nombreCentro']) ?></h1>

    <h2>Horario: <?= htmlspecialchars($config['horaInicio']) ?> - <?= htmlspecialchars($config['horaFin']) ?></h2>
</header>

<?php if ($mensaje_config): ?>
    <p class="mensaje-exito"><?= htmlspecialchars($mensaje_config) ?></p>
<?php endif; ?>

<?php if ($error_config): ?>
    <p class="mensaje-error"><?= htmlspecialchars($error_config) ?></p>
<?php endif; ?>

<?php if (isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'admin'): ?>
    <button id="btnToggleForm" type="button" style="background:#8a1719; color:#fff; border:none; padding:10px 20px; cursor:pointer; border-radius:5px; font-weight:600; margin:20px auto; display:block; max-width: 600px;">
        Editar cabecera
    </button>

    <section class="config-admin" id="formConfigAdmin" style="display:none; max-width:600px; margin: 0 auto 30px; padding: 20px; border: 1px solid #8a1719; border-radius: 8px;">
        <h3>Editar configuración del centro</h3>
        <form method="post" enctype="multipart/form-data" novalidate onsubmit="return confirm('¿Seguro que deseas guardar los cambios?');">
            <label>Nombre del centro:<br>
                <input type="text" name="nombreCentro" value="<?= htmlspecialchars($config['nombreCentro']) ?>" required placeholder="Nombre del centro" style="width: 100%; padding: 8px; margin-top: 5px; margin-bottom: 15px;">
            </label>

            <label>Horario:<br>
                <input type="time" name="horaInicio" value="<?= htmlspecialchars($config['horaInicio']) ?>" required style="padding: 8px; margin-top: 5px;">
                -
                <input type="time" name="horaFin" value="<?= htmlspecialchars($config['horaFin']) ?>" required style="padding: 8px; margin-top: 5px;">
            </label>
            <br><br>

            <label>Logotipo nuevo (opcional):<br>
                <input type="file" name="logoCentro" accept="image/*" style="margin-top: 5px;">
            </label>
            <br><br>

            <button type="submit" name="guardar_config" style="background:#8a1719; color:#fff; border:none; padding:10px 20px; cursor:pointer; border-radius:5px; font-weight:600;">Guardar cambios</button>
        </form>
    </section>

    <script>
    document.getElementById('btnToggleForm').addEventListener('click', function() {
        const form = document.getElementById('formConfigAdmin');
        if (form.style.display === 'none' || form.style.display === '') {
            form.style.display = 'block';
            this.textContent = 'Ocultar formulario';
        } else {
            form.style.display = 'none';
            this.textContent = 'Editar cabecera';
        }
    });
    </script>
<?php endif; ?>
