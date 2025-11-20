<?php
// Iniciamos la sesión solo si no está ya iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluimos el archivo de conexión con la base de datos y con logs
include __DIR__ . "/../includes/bbdd.php";
include __DIR__ . "/../includes/log.php";

// Comprobamos que el usuario que accede sea administrador
require __DIR__ . '/../includes/solo_admin.php';

// Activamos todos los errores para que nos los muestre
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Creamos arrays y variables para guardar errores, valores del formulario y mensajes
$errores = [];
$valores = [
    'dni' => '',
    'nombre' => '',
    'apellidos' => '',
    'email' => '',
    'clave' => '',
    'rol' => 'usuario', // Valor por defecto
    'foto' => 'usuarios/img_usuarios/default.jpg' // Foto por defecto
];

$mostrar_formulario = true; // Esta variable decide si se muestra el formulario o no
$mensaje_exito = '';
$mensaje_error = '';

// Si el usuario ha enviado el formulario (método POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Si ha llegado el campo "confirmar" es porque ya envio el formulario y toca insertar
    if (isset($_POST['confirmar'])) {
        // Hasheamos la contraseña antes de guardarla
        $claveHasheada = password_hash($_POST['clave'], PASSWORD_DEFAULT);

        try {
            // Preparamos la consulta para insertar un nuevo usuario
            $stmt = $conn->prepare("INSERT INTO usuarios (dni, nombre, apellidos, email, clave, rol, foto)
                                VALUES (:dni, :nombre, :apellidos, :email, :clave, :rol, :foto)");

            // Ejecutamos la consulta
            $stmt->execute([
                ':dni' => $_POST['dni'],
                ':nombre' => $_POST['nombre'],
                ':apellidos' => $_POST['apellidos'],
                ':email' => $_POST['email'],
                ':clave' => $claveHasheada,
                ':rol' => $_POST['rol'],
                ':foto' => $_POST['foto']
            ]);

            // Registramos el evento
            registrar_log("Usuario creado: " . $_POST['dni']);
            
            //$mensaje_exito = "Usuario creado correctamente.";
            $_SESSION['mensaje'] =  "Usuario creado correctamente.";
            header("Location: index.php?pagina=usuarios&accion=listar");
            $mostrar_formulario = false;
        } catch (PDOException $e) {
            // Si falla mostramos mensaje de error y registramos el fallo
            registrar_log("Error al crear usuario: " . $e->getMessage());
            $mensaje_error = "Error al insertar el usuario en la base de datos.";
            $mostrar_formulario = false;
        }

    } else {
        // Esta parte valida los datos y prepara para la confirmación

        // Guardamos todos los valores del formulario en el array $valores
        foreach ($valores as $campo => &$valor) {
            if ($campo !== 'clave' && isset($_POST[$campo])) {
                $valor = trim($_POST[$campo]);
            }
        }
        unset($valor); // Por buenas prácticas al usar referencias

        // La clave se recoge tal cual, sin trim
        $valores['clave'] = $_POST['clave'] ?? '';

        // Subimos la foto si se ha enviado
        $fotoRuta = $valores['foto'];
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $fotoNombre = basename($_FILES['foto']['name']);
            $fotoRuta = "usuarios/img_usuarios/" . uniqid() . "_" . $fotoNombre;
            move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . "/../" . $fotoRuta);
        }
        $valores['foto'] = $fotoRuta;

        // Validamos los datos con una función externa
        include __DIR__ . "/../usuarios/validar_creacion.php";
        validar_creacion($valores, $errores, $conn);

        if (empty($errores)) {
            // Si no hay errores, mostramos la pantalla de confirmación, es decir, no mostramos el form
            $mostrar_formulario = false;
            //Guardamos los datos en sesión si se quisiera usar
            $_SESSION['usuario_confirmar'] = $valores;
        } else {
            // Si hay errores, mostramos el formulario otra vez
            $mostrar_formulario = true;
        }
    }
} else {
    $mostrar_formulario = true;
}
?>

<!-- HTML que se muestra al usuario -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear usuario</title>
    <link rel="stylesheet" href="css/estilo_usuarios.css">
</head>
<body>

<?php if ($mostrar_formulario): ?>

    <!-- Formulario de creación -->
    <h2 class="subtitulo-form">Crear usuario</h2>

    <form class="formulario" action="" method="post" enctype="multipart/form-data" novalidate>

        <!-- Campo nombre -->
        <label>Nombre:
            <input type="text" name="nombre" placeholder="Ej. Juan" 
                value="<?= htmlspecialchars($valores['nombre']) ?>" 
                class="<?= isset($errores['nombre']) ? 'input-error' : '' ?>" required>
        </label>
        <?php if (isset($errores['nombre'])): ?>
            <span class="error"><?= $errores['nombre'] ?></span>
        <?php endif; ?>
        <br>

        <!-- Campo apellidos -->
        <label>Apellidos:
            <input type="text" name="apellidos" placeholder="Ej. García Pérez" 
                value="<?= htmlspecialchars($valores['apellidos']) ?>" 
                class="<?= isset($errores['apellidos']) ? 'input-error' : '' ?>" required>
        </label>
        <?php if (isset($errores['apellidos'])): ?>
            <span class="error"><?= $errores['apellidos'] ?></span>
        <?php endif; ?>
        <br>

        <!-- Campo DNI -->
        <label>DNI:
            <input type="text" name="dni" placeholder="Ej. 12345678A" 
                value="<?= htmlspecialchars($valores['dni']) ?>" 
                class="<?= isset($errores['dni']) ? 'input-error' : '' ?>" required>
        </label>
        <?php if (isset($errores['dni'])): ?>
            <span class="error"><?= $errores['dni'] ?></span>
        <?php endif; ?>
        <br>

        <!-- Campo email -->
        <label>Email:
            <input type="email" name="email" placeholder="usuario@ejemplo.com" 
                value="<?= htmlspecialchars($valores['email']) ?>" 
                class="<?= isset($errores['email']) ? 'input-error' : '' ?>" required>
        </label>
        <?php if (isset($errores['email'])): ?>
            <span class="error"><?= $errores['email'] ?></span>
        <?php endif; ?>
        <br>

        <!-- Campo clave -->
        <label>Clave:
            <input type="password" name="clave" placeholder="1234"
                class="<?= isset($errores['clave']) ? 'input-error' : '' ?>" required>
        </label>
        <?php if (isset($errores['clave'])): ?>
            <span class="error"><?= $errores['clave'] ?></span>
        <?php endif; ?>
        <br>

        <!-- Campo rol -->
        <label>Rol:
            <select name="rol" class="<?= isset($errores['rol']) ? 'input-error' : '' ?>" required>
                <option value="usuario" <?= $valores['rol'] == 'usuario' ? 'selected' : '' ?>>usuario</option>
                <option value="cliente" <?= $valores['rol'] == 'cliente' ? 'selected' : '' ?>>cliente</option>
                <option value="admin" <?= $valores['rol'] == 'admin' ? 'selected' : '' ?>>admin</option>
            </select>
        </label>
        <?php if (isset($errores['rol'])): ?>
            <span class="error"><?= $errores['rol'] ?></span>
        <?php endif; ?>
        <br>

        <!-- Campo foto -->
        <label>Foto:
            <input type="file" name="foto" accept="image/*">
        </label>
        <br>

        <!-- Botón para continuar -->
        <button type="submit">Siguiente</button>
    </form>

<?php elseif (!empty($_POST) && !isset($_POST['confirmar'])): ?>

    <!-- Pantalla de confirmación -->
    <h2 class="subtitulo-form">Confirmar datos del usuario</h2>

    <form action="" method="post">
        <p><strong>Nombre:</strong> <?= htmlspecialchars($valores['nombre']) ?></p>
        <p><strong>Apellidos:</strong> <?= htmlspecialchars($valores['apellidos']) ?></p>
        <p><strong>DNI:</strong> <?= htmlspecialchars($valores['dni']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($valores['email']) ?></p>
        <p><strong>Rol:</strong> <?= htmlspecialchars($valores['rol']) ?></p>
        <p><strong>Foto:</strong><br>
            <img src="../<?= htmlspecialchars($valores['foto']) ?>" alt="Foto usuario" style="max-width:150px;">
        </p>

        <!-- Pasamos los valores por inputs ocultos -->
        <input type="hidden" name="nombre" value="<?= htmlspecialchars($valores['nombre']) ?>">
        <input type="hidden" name="apellidos" value="<?= htmlspecialchars($valores['apellidos']) ?>">
        <input type="hidden" name="dni" value="<?= htmlspecialchars($valores['dni']) ?>">
        <input type="hidden" name="email" value="<?= htmlspecialchars($valores['email']) ?>">
        <input type="hidden" name="clave" value="<?= htmlspecialchars($valores['clave']) ?>">
        <input type="hidden" name="rol" value="<?= htmlspecialchars($valores['rol']) ?>">
        <input type="hidden" name="foto" value="<?= htmlspecialchars($valores['foto']) ?>">

        <!-- Botones para confirmar o volver atrás -->
        <button type="submit" name="confirmar">Confirmar</button>
        <button type="submit" name="editar">Volver y editar</button>
    </form>

<?php else: ?>

    <!-- Finalmente mensaje de error o exito -->
    <h2 class="subtitulo-form">Resultado</h2>
    <?php if ($mensaje_exito): ?>
        <p class="exito"><?= $mensaje_exito ?></p>
    <?php else: ?>
        <p class="error"><?= $mensaje_error ?></p>
    <?php endif; ?>

<?php endif; ?>

</body>
</html>
