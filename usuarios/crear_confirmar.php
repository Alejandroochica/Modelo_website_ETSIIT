<?php
session_start();
if (!isset($_SESSION['usuario_nuevo'])) {
    header("Location: crear.php");
    exit;
}
$usuario = $_SESSION['usuario_nuevo'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Confirmar usuario</title>
    <link rel="stylesheet" href="css/estilo_usuarios.css">
</head>
<body>
    <h2 class="subtitulo-form">Confirmar datos del usuario</h2>

    <form class="formulario" action="crear_insertar.php" method="post">
        <p><strong>Nombre:</strong> <?= htmlspecialchars($usuario['nombre']) ?></p>
        <p><strong>Apellidos:</strong> <?= htmlspecialchars($usuario['apellidos']) ?></p>
        <p><strong>DNI:</strong> <?= htmlspecialchars($usuario['dni']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($usuario['email']) ?></p>
        <p><strong>Rol:</strong> <?= htmlspecialchars($usuario['rol']) ?></p>
        <p><strong>Foto:</strong><br>
            <img src="../<?= htmlspecialchars($usuario['foto']) ?>" alt="Foto usuario" style="max-width:150px;">
        </p>
        <br>
        <button type="submit">Confirmar</button>
        <a class="boton-volver" href="crear.php">Volver y editar</a>
    </form>
</body>
</html>
