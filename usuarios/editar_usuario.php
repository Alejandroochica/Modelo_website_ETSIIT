<?php
// Conexión a la base de datos y funciones de log
require __DIR__ . '/../includes/bbdd.php';
require __DIR__ . '/../includes/log.php';

// Verifica que el usuario tenga rol de administrador
require __DIR__ . '/../includes/solo_admin.php';

// Inicia la sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inicialización de variables
$errores = [];
$confirmacion = false;
$usuario = [];

// Determina la fase del formulario: mostrar, validar o confirmar
$fase = $_POST['fase'] ?? 'mostrar';

// Recupera el DNI enviado por POST
$dni = $_POST['dni'] ?? null;

if (!$dni) {
    die("No se indicó el usuario a editar.");
}

// Obtiene los datos actuales del usuario desde la base de datos
$stmt = $conn->prepare("SELECT * FROM usuarios WHERE dni = ?");
$stmt->execute([$dni]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

// Carga valores del formulario o por defecto (de la BBDD)
$nombre = $_POST['nombre'] ?? $usuario['nombre'];
$apellidos = $_POST['apellidos'] ?? $usuario['apellidos'];
$email = $_POST['email'] ?? $usuario['email'];
$rol = $_POST['rol'] ?? $usuario['rol'];
$clave_original = $usuario['clave'];
$foto_ruta = $usuario['foto'];

// Procesamiento del formulario según la fase
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($fase === 'validar') {
        // Validación básica de campos
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores['email'] = "El email no es válido.";
        }

        if (!empty($_POST['clave']) && strlen($_POST['clave']) < 6) {
            $errores['clave'] = "La clave debe tener al menos 6 caracteres.";
        }

        // Si no hay errores, se muestra el formulario de confirmación
        if (empty($errores)) {
            $confirmacion = true;
        }

    } elseif ($fase === 'confirmar') {
        // Si se proporciona una nueva clave, se hashea; si no, se mantiene la original
        $clave = (!empty($_POST['clave'])) ? password_hash($_POST['clave'], PASSWORD_DEFAULT) : $clave_original;

        // Procesamiento de la nueva imagen si se subió
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $nombre_foto = basename($_FILES['foto']['name']);
            $ruta_destino = "usuarios/img_usuarios/" . $nombre_foto;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . "/../" . $ruta_destino)) {
                $foto_ruta = $ruta_destino;
            } else {
                die("Error al guardar la nueva imagen.");
            }
        }

        // Actualización de los datos del usuario en la base de datos
        $sql = "UPDATE usuarios SET nombre = ?, apellidos = ?, email = ?, clave = ?, rol = ?, foto = ? WHERE dni = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$nombre, $apellidos, $email, $clave, $rol, $foto_ruta, $dni]);

        // Registro en el log
        registrar_log("Usuario editado por admin: {$usuario['email']}");

        // Mensaje de éxito y redirección
        $_SESSION['mensaje'] = "Usuario editado correctamente.";
        header("Location: index.php?pagina=usuarios&accion=listar");
        exit;
    }
}
?>



<!DOCTYPE html>
<html>
<head>
    <title>Editar Usuario</title>
    <link rel="stylesheet" href="css/estilo_usuarios.css">
</head>
<body>

    <h1>Editar Usuario</h1>

    <!-- Mostrar errores si existen -->
    <?php if (!empty($errores)): ?>
        <ul class="errores">
            <?php foreach ($errores as $campo => $error): ?>
                <li><?= htmlspecialchars($campo) ?>: <?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- Formulario de edición de usuario -->
    <form action="" method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="dni" value="<?= htmlspecialchars($usuario['dni']) ?>">
        
        <p>Nombre: <input type="text" name="nombre" value="<?= htmlspecialchars($nombre) ?>"></p>
        <p>Apellidos: <input type="text" name="apellidos" value="<?= htmlspecialchars($apellidos) ?>"></p>
        <p>Email: <input type="email" name="email" value="<?= htmlspecialchars($email) ?>"></p>
        <p>Clave: <input type="password" name="clave" placeholder="Dejar en blanco para mantener la actual"></p>
        
        <p>Rol:
            <select name="rol">
                <option value="usuario" <?= $rol === 'usuario' ? 'selected' : '' ?>>usuario</option>
                <option value="cliente" <?= $rol === 'cliente' ? 'selected' : '' ?>>cliente</option>
                <option value="admin" <?= $rol === 'admin' ? 'selected' : '' ?>>administrador</option>
            </select>
        </p>

        <!-- Vista previa de la foto actual -->
        <p>Foto actual:<br>
            <img src="/~alejandrofrancisco2425/ProyectoTW/<?= htmlspecialchars($foto_ruta) ?>" width="150">
        </p>

        <!-- Subida de nueva imagen -->
        <p>Subir nueva foto: <input type="file" name="foto"></p>

        <!-- Botones de confirmación o validación -->
        <?php if ($confirmacion): ?>
            <p><strong>¿Está seguro de que desea guardar los cambios?</strong></p>
            <input type="hidden" name="fase" value="confirmar">
            <button type="submit">Confirmar y Guardar</button>
        <?php else: ?>
            <input type="hidden" name="fase" value="validar">
            <button type="submit">Enviar</button>
        <?php endif; ?>

    </form>
</body>
</html>
