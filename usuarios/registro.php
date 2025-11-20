<?php
// Iniciamos la sesión si no está ya activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluimos el archivo de log para registrar eventos importantes
require_once '../includes/log.php';

// Inicializamos variables
$errores = [];
$mensaje = 'Los datos se han recibido correctamente';
$lectura = '';           // si los campos se muestran como solo lectura
$comprobacion = '';      // si los datos se han validado correctamente
$no_basedatos = false;   // si hubo un error al guardar en la base de datos

// Función para comprobar si hay errores en el formulario
function formulario_relleno($errores) {
    return empty($errores) ? true : false;
}

// Solo procesamos si el formulario fue enviado por POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST)) {

    // Incluimos el archivo que valida los campos del formulario
    include __DIR__ . "/validar_campos.php";

    // Si el usuario ha confirmado los datos
    if (isset($_POST['confirmar'])) {
        require_once '../includes/bbdd.php'; // Conectamos con la base de datos

        // Valor por defecto si no se sube imagen
        $foto_ruta = 'usuarios/img_usuarios/default.jpg';

        // Si se subió una imagen sin errores, la movemos a la carpeta de usuarios
        if (isset($_FILES['Imagen']) && $_FILES['Imagen']['error'] === UPLOAD_ERR_OK) {
            $foto_nombre = $_FILES['Imagen']['name'];
            $foto_tmp = $_FILES['Imagen']['tmp_name'];
            $foto_ruta = 'usuarios/img_usuarios/' . basename($foto_nombre);

            move_uploaded_file($foto_tmp, $foto_ruta);
        }

        try {
            // Insertamos el nuevo usuario en la base de datos
            $stmt = $conn->prepare("INSERT INTO usuarios 
                (nombre, apellidos, dni, email, clave, foto) 
                VALUES (:nombre, :apellidos, :dni, :email, :clave, :foto)");

            $stmt->execute([
                ':nombre' => htmlspecialchars($_POST['nombre']),
                ':apellidos' => htmlspecialchars($_POST['apellidos']),
                ':dni' => htmlspecialchars($_POST['dni']),
                ':email' => htmlspecialchars($_POST['email']),
                ':clave' => password_hash($_POST['clave'], PASSWORD_DEFAULT), // Ciframos la clave
                ':foto' => htmlspecialchars($foto_ruta)
            ]);

            // Registramos en el log que se creó un nuevo usuario
            registrar_log("Nuevo usuario registrado: " . htmlspecialchars($_POST['email']));

            // Guardamos los datos del usuario en la sesión
            $_SESSION['usuario'] = [
                'nombre' => $_POST['nombre'] ?? '',
                'apellidos' => $_POST['apellidos'] ?? '',
                'dni' => $_POST['dni'] ?? '',
                'foto' => $foto_ruta,
                'email' => $_POST['email'] ?? '',
                'clave' => $_POST['clave'] ?? '',
                'rol' => 'Cliente'
            ];

            // Indicamos que se puede continuar a la siguiente fase
            $comprobacion = false;
            $lectura = false;

            // Redirigimos al inicio tras el registro
            header("Location: ../index.php");
            exit();

        } catch (PDOException $e) {
            // En caso de error con la base de datos, lo guardamos
            $errores['bd'] = "Error al guardar en la base de datos: " . $e->getMessage();
            $no_basedatos = true;
        }

    } else {
        // Si aún no se ha confirmado, validamos los campos
        if (formulario_relleno($errores)) {
            $lectura = true;
            $comprobacion = true;
        } else {
            $lectura = false;
        }
    }
}
?>



<!DOCTYPE html>
<html lang="es">
<head>
    <!-- Configuración básica del documento -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de usuarios</title>
    <!-- Enlace a los estilos personalizados -->
    <link rel="stylesheet" href="../css/estilo_usuarios.css">
</head>
<body class="body-registro">
 
    <!-- Si el formulario está bien rellenado y se está en modo comprobación, mostramos el mensaje -->
    <?php if(formulario_relleno($errores) && $comprobacion): ?>
        <h1 class="Datos_correctos"><?php echo $mensaje ?></h1>
    <?php endif; ?>

    <h1>Registro de usuarios</h1>

    <!-- Formulario de registro. Soporta subida de archivos (foto) -->
    <form action="" method="POST" enctype="multipart/form-data" novalidate>
        
        <!-- Sección de datos personales -->
        <div class="bloque" id="datos-personales">
            <h2>Datos personales</h2>
            <div class="contenedor-personales">
                <div class="Nom"> 
                    <!-- Campo nombre -->
                    <label>Nombre:</label>
                    <input type="text" id="nombre" name="nombre" 
                           value="<?= $_POST['nombre'] ?? '' ?>"
                           <?= $lectura ? 'readonly' : '' ?> >
                    <!-- Mostrar error si hay -->
                    <?php if (isset($errores['nombre'])): ?>
                        <span class="error"><?= ($errores['nombre']) ?></span>
                    <?php endif; ?>

                    <!-- Campo apellidos -->
                    <label>Apellidos:</label>
                    <input type="text" id="apellidos" name="apellidos" 
                           value="<?= $_POST['apellidos'] ?? '' ?>"
                           <?= $lectura ? 'readonly' : '' ?>><br>
                </div>

                <div class="DNI">
                    <!-- Campo DNI -->
                    <label>DNI:</label>
                    <input type="text" id="dni" name="dni" 
                           value="<?= $_POST['dni'] ?? '' ?>"
                           <?= $lectura ? 'readonly' : '' ?>>
                    <?php if (isset($errores['dni'])): ?>
                        <span class="error"><?= ($errores['dni']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="foto">
                    <!-- Subida de foto -->
                    <label>Fotografía:</label>
                    <input type="file" id="foto" name="foto" accept="image/*" <?= $lectura ? 'readonly' : '' ?>><br>
                    <?php if (isset($errores['foto'])): ?>
                        <span class="error"><?= ($errores['foto']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <p class="info">Rellena tus datos personales.</p>
        </div>

        <!-- Sección de datos de acceso -->
        <div class="bloque" id="datos-acceso">
            <h2>Datos de acceso</h2>

            <!-- Campo email -->
            <label>Email:</label>
            <input type="email" id="email" name="email" 
                   value="<?= $_POST['email'] ?? '' ?>"
                   <?= $lectura ? 'readonly' : '' ?>>
            <?php if (isset($errores['email'])): ?>
                <span class="error"><?= ($errores['email']) ?></span>
            <?php endif; ?>
            <br>

            <!-- Campo clave -->
            <label>Clave:</label>
            <input type="password" id="clave" name="clave" 
                   value="<?php echo ($_POST['clave'] ?? ''); ?>"
                   <?= $lectura ? 'readonly' : '' ?>>
            <?php if (isset($errores['clave'])): ?>
                <span class="error"><?= ($errores['clave']) ?></span>
            <?php endif; ?>
            <br>

            <!-- Campo repetir clave -->
            <label>(repítala)</label>
            <input type="password" id="clave2" name="clave2" 
                   value="<?php echo ($_POST['clave2'] ?? ''); ?>"
                   <?= $lectura ? 'readonly' : '' ?>>
            <?php if (isset($errores['clave2'])): ?>
                <span class="error"><?= ($errores['clave2']) ?></span>
            <?php endif; ?>
            <br>

            <p class="info">Introduce tu email y clave de acceso.</p>
        </div>
        
        <!-- Mostramos botón según si ya se confirmaron los datos o no -->
        <?php if(formulario_relleno($errores)&& $comprobacion): ?>
            <button type="submit" name="confirmar">Confirmar datos</button>
        <?php else: ?>
            <button type="submit">Enviar</button>
        <?php endif; ?>

        <!-- Si hubo error de base de datos, lo mostramos -->
        <?php if($no_basedatos): ?>
            <span class="error"><?php echo $errores['bd'] ?></span>
        <?php endif; ?>
            
    </form>
</body>
</html>
