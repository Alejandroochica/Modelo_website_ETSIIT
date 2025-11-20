<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/bbdd.php';
require_once __DIR__ . '/../includes/log.php';

$errores = [];
$valores = [
    'email' => '',
    'clave' => '',
];

$mensaje = 'Los datos se han recibido correctamente';
$lectura = false;
$comprobacion = false;

function inicializar() {
    global $errores, $valores;
    $errores = [];
    $valores = [
        'email' => '',
        'clave' => '',
    ];
}

function formulario_relleno($errores) {
    return empty($errores);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST)) {

    $valores = [
        'email' => $_POST['email'] ?? '',
        'clave' => $_POST['Clave_acceso'] ?? ''
    ];

    if (empty($valores['email'])) {
        $errores['email'] = "El email es obligatorio";
    } elseif (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = "El email no es válido";
    }

    if (empty($valores['clave'])) {
        $errores['clave'] = "La clave es obligatoria";
    }

    if (formulario_relleno($errores)) {
        try {
            $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = :email");
            $stmt->execute([':email' => $valores['email']]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario) {
                $clave_introducida = $valores['clave'];
                $clave_guardada = $usuario['clave'];

                // Comparar con SHA256 y password_verify
                $sha256_valida = hash('sha256', $clave_introducida) === $clave_guardada;
                $hash_valido = password_verify($clave_introducida, $clave_guardada);

                if ($sha256_valida || $hash_valido) {
                    $lectura = true;
                    $comprobacion = true;
                    $_SESSION['usuario'] = $usuario;

                    // Migrar clave antigua (SHA256) a nueva (hash segura)
                    if ($sha256_valida) {
                        $nuevo_hash = password_hash($clave_introducida, PASSWORD_DEFAULT);
                        $stmt_actualiza = $conn->prepare("UPDATE usuarios SET clave = :nueva WHERE email = :email");
                        $stmt_actualiza->execute([
                            ':nueva' => $nuevo_hash,
                            ':email' => $valores['email']
                        ]);
                    }

                    $pagina = $_GET['pagina'] ?? 'inicio';
                    $_SESSION['mensaje'] = "Inicio de sesión correcto.";
                    registrar_log("Inicio de sesión correcto: " . $valores['email']);
                    header("Location: index.php?pagina=" . urlencode($pagina));
                    exit();
                } else {
                    $errores['no_basedatos'] = 'El email o contraseña es incorrecto o no se encuentra en la base de datos';
                    registrar_log("Intento fallido de inicio de sesión con email: " . $valores['email']);
                    $valores['email'] = '';
                    $valores['clave'] = '';
                }
            } else {
                $errores['no_basedatos'] = 'El email o contraseña es incorrecto o no se encuentra en la base de datos';
                registrar_log("Intento fallido de inicio de sesión con email: " . $valores['email']);
            }

        } catch (PDOException $e) {
            $mensaje = "Error al acceder a la base de datos: " . $e->getMessage();
            $comprobacion = false;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="css/estilo_usuarios.css">
</head>
<body>

    <?php if (formulario_relleno($errores) && $comprobacion): ?>
        <h1 class="Datos_correctos"><?php echo $mensaje ?></h1>
    <?php endif; ?>

    <h1 class="registro_login">Login</h1>

    <form action="" method="POST" enctype="multipart/form-data" novalidate>

        <div class="bloque" id="datos-acceso">
            <label>Email:</label>
            <input type="email" id="email" name="email" 
                   value="<?= htmlspecialchars($valores['email']) ?>"
                   <?= $lectura ? 'readonly' : '' ?>>
            <?php if (isset($errores['email'])): ?>
                <span class="error"><?= $errores['email'] ?></span>
            <?php endif; ?>
            <br>

            <label>Clave:</label>
            <input type="password" id="clave" name="Clave_acceso" value="<?= htmlspecialchars($valores['clave']) ?>"
                   <?= $lectura ? 'readonly' : '' ?>>
            <?php if (isset($errores['clave'])): ?>
                <span class="error"><?= $errores['clave'] ?></span>
            <?php endif; ?>
            <br>

            <p class="info">Introduce tu email y clave de acceso.</p>
        </div>

        <?php if (isset($errores['no_basedatos'])): ?>
            <p class="error"><?= $errores['no_basedatos'] ?></p>
        <?php endif; ?>

        <?php if (formulario_relleno($errores) && $comprobacion): ?>
            <button type="submit" class="boton" name="confirmar">Confirmar datos</button>
        <?php else: ?>
            <button type="submit" class="boton">Enviar</button>
        <?php endif; ?>

        <a href="usuarios/registro.php">Registrarse</a>

    </form>
</body>
</html>
