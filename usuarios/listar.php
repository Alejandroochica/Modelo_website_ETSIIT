<?php

// Conexión a la base de datos
include __DIR__ . "/../includes/bbdd.php";

// Verifica que el usuario actual sea administrador
require __DIR__ . '/../includes/solo_admin.php';

// Muestra mensajes de éxito si existen (por ejemplo, después de editar un usuario)
if (isset($_SESSION['mensaje'])) {
    echo '<p class="exito">' . htmlspecialchars($_SESSION['mensaje']) . '</p>';
    unset($_SESSION['mensaje']); // Elimina el mensaje para que no se repita al recargar
}

// Cuenta total de usuarios
$stmt = $conn->query("SELECT COUNT(*) AS num_usuarios FROM usuarios;");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$num_usuarios = $result['num_usuarios'];

// Obtiene todos los usuarios de la base de datos
$sql = "SELECT * FROM usuarios";
$stmt = $conn->query($sql);
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

$usuarios = [];

// Almacena los usuarios en un array asociativo usando el DNI como clave
foreach ($resultado as $fila) {
    $dni = $fila['dni'];

    if (!isset($usuarios[$dni])) {
        $usuarios[$dni] = [
            'dni' => $fila['dni'],
            'nombre' => $fila['nombre'],
            'apellidos' => $fila['apellidos'],
            'email' => $fila['email'],
            'clave' => $fila['clave'],
            'rol' => $fila['rol'],
            'foto' => $fila['foto']
        ];
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salas</title>
    <link rel="stylesheet" href="css/estilo_usuarios.css">

</head>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salas</title>
    <link rel="stylesheet" href="css/estilo_usuarios.css">
</head>

<body>
    <div class="listado-usuarios">
        <h1>Usuarios de la web</h1>

        <!-- Mensajes de resultado tras eliminar un usuario -->
        <?php if (isset($_GET['mensaje']) && $_GET['mensaje'] === 'ok'): ?>
            <p class="exito">Usuario eliminado correctamente.</p>
        <?php elseif (isset($_GET['mensaje']) && $_GET['mensaje'] === 'error'): ?>
            <p class="error">No se pudo eliminar el usuario. Verifica el DNI.</p>
        <?php endif; ?>

        <!-- Enlace para crear un nuevo usuario -->
        <p>
            <a href="../ProyectoTW/index.php?pagina=usuarios&accion=crear_usuario">
                Crear nuevo usuario
            </a>
        </p>

        <!-- Muestra todos los usuarios en forma de tabla -->
        <?php foreach ($usuarios as $usuario): ?>
            <table>
                <tr>
                    <!-- Columna con la foto del usuario (si existe) -->
                    <td>
                        <?php if (!empty($usuario['foto'])): ?>
                            <img src="/~alejandrofrancisco2425/ProyectoTW/<?php echo htmlspecialchars($usuario['foto']); ?>"
                                alt="Foto de <?php echo htmlspecialchars($usuario['nombre']); ?>">
                        <?php endif; ?>
                    </td>

                    <!-- Columna con los datos del usuario -->
                    <td>
                        <h2><?php echo htmlspecialchars($usuario['nombre']) . ' ' . htmlspecialchars($usuario['apellidos']); ?></h2>
                        <p><strong>DNI:</strong> <?php echo htmlspecialchars($usuario['dni']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($usuario['email']); ?></p>
                        <p><strong>Clave:</strong> ********</p> <!-- La clave no se muestra -->
                        <p><strong>Rol:</strong> <?php echo htmlspecialchars($usuario['rol']); ?></p>
                    </td>

                    <!-- botones de editar y borrar -->
                    <td>
                        <p>
                            <!-- Formulario para editar al usuario -->
                            <form action="../ProyectoTW/index.php?pagina=usuarios&accion=editar_usuario" method="post">
                                <input type="hidden" name="dni" value="<?php echo $usuario['dni']; ?>">
                                <button type="submit" class="boton" name="editar">Editar</button>
                            </form>
                        </p>
                        <p>
                            <!-- Formulario para borrar al usuario con confirmación en JS -->
                            <form action="/~alejandrofrancisco2425/ProyectoTW/usuarios/borrar.php" method="post"
                                onsubmit="return confirmarBorrado('<?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellidos']); ?>');">
                                <input type="hidden" name="dni" value="<?php echo $usuario['dni']; ?>">
                                <button type="submit" class="boton">Borrar</button>
                            </form>
                        </p>
                    </td>
                </tr>
            </table>
        <?php endforeach; ?>
    </div>
</body>

</html>

<!-- Confirmación de borrado en JavaScript -->
<script>
    function confirmarBorrado(nombreCompleto) {
        return confirm("¿Estás seguro de que quieres borrar al usuario: " + nombreCompleto + "? Esta acción no se puede deshacer.");
    }
</script>
