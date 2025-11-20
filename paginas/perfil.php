<?php

// Iniciamos la sesión si aún no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Redirigimos a index si no es usuario o cliente o admin
if (!isset($_SESSION['usuario']) ) {
    header('Location: ../index.php');
    exit;
}

// Incluimos el archivo que contiene la conexión a la base de datos
include __DIR__ . "/../includes/bbdd.php";

$errores = [];

// Variable que indica si se debe mostrar el formulario de confirmación
$mostrar_confirmacion = false;

// Obtenemos el email y la foto actual del usuario desde la sesión
$email = $_SESSION['usuario']['email'];
$fotoNombre = $_SESSION['usuario']['foto'] ?? 'usuarios/img_usuarios/default.jpg'; // Foto por defecto si no hay ninguna


// SI SE ENVÍA EL FORMULARIO (MÉTODO POST)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Obtenemos el DNI desde la sesión (no se puede cambiar)
    $dni = $_SESSION['usuario']['dni'];

    // Recogemos el nuevo email y clave (si los hay), limpiando espacios
    $email = trim($_POST['email'] ?? '');
    $clave = trim($_POST['Clave_acceso'] ?? '');


    // SI ESTAMOS EN LA ETAPA DE CONFIRMACIÓN

    if (isset($_POST['confirmar'])) {
        // Usamos la foto anterior si no se sube una nueva
        $fotoNombre = $_POST['foto_actual'];

        // Si se ha subido una nueva imagen correctamente
        if (isset($_FILES['Imagen']) && $_FILES['Imagen']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['Imagen']['tmp_name']; // Ruta temporal de la imagen
            $fotoNombre = 'usuarios/img_usuarios/' . basename($_FILES['Imagen']['name']); // Nombre final de la imagen
            $rutaDestino = __DIR__ . '/../' . $fotoNombre; // Ruta completa de destino en el servidor
            move_uploaded_file($tmp_name, $rutaDestino); // Movemos el archivo a la carpeta final
        }

        // Si el usuario ha escrito una nueva clave
        if (!empty($clave)) {
            $clave_final = password_hash($clave, PASSWORD_DEFAULT); // Encriptamos la nueva clave
        } else {
            // Si no escribió nada, obtenemos la clave anterior desde la base de datos
            $sql_clave = "SELECT clave FROM usuarios WHERE dni = ?";
            $stmt = $conn->prepare($sql_clave);
            $stmt->execute([$dni]);
            $clave_final = $stmt->fetchColumn(); // Usamos la clave antigua
        }

        // GUARDAMOS LOS CAMBIOS EN LA BASE DE DATOS
        $sql = "UPDATE usuarios SET email = ?, clave = ?, foto = ? WHERE dni = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$email, $clave_final, $fotoNombre, $dni]);

        // Actualizamos también los datos en la sesión
        $_SESSION['usuario']['email'] = $email;
        $_SESSION['usuario']['clave'] = $clave_final;
        $_SESSION['usuario']['foto'] = $fotoNombre;

        // Redirigimos al usuario al inicio tras confirmar los cambios
        header("Location: index.php?pagina=inicio");
        exit;
    }

    
    // Validación del email: debe tener formato válido
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = "El email no es válido";
    }

    // Validación de la clave: solo si se ha escrito algo
    if (!empty($clave) && !preg_match('/^[a-zA-Z0-9]{4,}$/', $clave)) {
        $errores['clave'] = "La clave debe contener al menos 4 caracteres alfanuméricos.";
    }

    // Si no hay errores, pasamos a mostrar el formulario de confirmación
    if (empty($errores)) {
        $mostrar_confirmacion = true;
        $fotoNombre = $_SESSION['usuario']['foto']; // Mantenemos la foto anterior
    }
}
?>

>

<!-- CONTENEDOR GENERAL -->
<div class="datos_personales">
    <h1>Datos personales</h1>

    <!-- FORMULARIO: usa POST y permite subir archivos (multipart/form-data) -->
    <form action="" method="POST" enctype="multipart/form-data" novalidate>

        <!-- CAMPOS QUE NO SE PUEDEN MODIFICAR -->
        <div class="no_modificable">
            <label>Nombre:</label>
            <input type="text" name="Nombre" value="<?= htmlspecialchars($_SESSION['usuario']['nombre']) ?>" readonly>

            <label>Apellidos:</label>
            <input type="text" name="Apellidos" value="<?= htmlspecialchars($_SESSION['usuario']['apellidos']) ?>" readonly>

            <label>DNI:</label>
            <input type="text" name="DNI" value="<?= htmlspecialchars($_SESSION['usuario']['dni']) ?>" readonly>
        </div>

        <!-- CAMPOS QUE SI SE PUEDEN MODIFICAR -->
        <div class="modificable">

            <!-- CAMPO: EMAIL -->
            <div class="campo">
                <label>Email:</label>
                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($email) ?>"
                    <?= $mostrar_confirmacion ? 'readonly' : '' ?>
                >
                <!-- Mensaje de error si el email es inválido -->
                <?php if (isset($errores['email'])): ?>
                    <span class="error"><?= htmlspecialchars($errores['email']) ?></span>
                <?php endif; ?>
            </div>

            <!-- CAMPO: CLAVE -->
            <div class="campo">
                <label>Clave:</label>
                <?php if ($mostrar_confirmacion): ?>
                    <!-- Si estamos confirmando no mostramos el campo editable -->
                    <input type="hidden" name="Clave_acceso" value="<?= htmlspecialchars($clave) ?>">
                    <input type="password" value="********" disabled>
                <?php else: ?>
                    <!-- Si no estamos confirmando dejamos que escriba nueva clave -->
                    <input type="password" name="Clave_acceso" value="">
                <?php endif; ?>
                <!-- Mensaje de error de clave -->
                <?php if (isset($errores['clave'])): ?>
                    <span class="error"><?= htmlspecialchars($errores['clave']) ?></span>
                <?php endif; ?>
            </div>

            <!-- CAMPO: FOTOGRAFÍA -->
            <div class="foto">
                <label>Fotografía:</label>
                <?php if (!empty($fotoNombre)): ?>
                    <!-- Mostramos la imagen actual -->
                    <div class="foto_actual">
                        <img src="<?= htmlspecialchars($fotoNombre) ?>" alt="Foto actual" style="max-width:150px; max-height:150px;">
                    </div>
                <?php endif; ?>
                <?php if (!$mostrar_confirmacion): ?>
                    <!-- Solo mostramos el input de imagen si no estamos confirmando. -->
                    <input type="file" name="Imagen" accept="image/*">
                <?php endif; ?>
            </div>
        </div>


        <!-- BOTONES -->
        <?php if ($mostrar_confirmacion): ?>
            <!-- Etapa de confirmación -->
            <input type="hidden" name="confirmar" value="1">
            <input type="hidden" name="foto_actual" value="<?= htmlspecialchars($fotoNombre) ?>">
            <button type="submit" class="boton">Confirmar cambios</button>
        <?php else: ?>
            <!-- Etapa de primera ediciónn -->
            <button type="submit" class="boton">Enviar</button>
        <?php endif; ?>
    </form>
</div>
