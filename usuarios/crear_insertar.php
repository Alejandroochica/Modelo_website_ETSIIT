<?php
session_start();
include __DIR__ . "/../includes/bbdd.php";
include __DIR__ . "/../includes/log.php";


error_reporting(E_ALL);
ini_set('display_errors', 1);



if (!isset($_SESSION['usuario_nuevo'])) {
    header("Location: crear.php");
    exit;
}

$usuario = $_SESSION['usuario_nuevo'];
$errores = [];

// Hashear la contraseña antes de guardar
$claveHasheada = password_hash($usuario['clave'], PASSWORD_DEFAULT);

try {
    $stmt = $conn->prepare("INSERT INTO usuarios (dni, nombre, apellidos, email, clave, rol, foto)
                           VALUES (:dni, :nombre, :apellidos, :email, :clave, :rol, :foto)");
    $stmt->execute([
        ':dni' => $usuario['dni'],
        ':nombre' => $usuario['nombre'],
        ':apellidos' => $usuario['apellidos'],
        ':email' => $usuario['email'],
        ':clave' => $claveHasheada,
        ':rol' => $usuario['rol'],
        ':foto' => $usuario['foto']
    ]);

    registrar_log("Usuario creado: " . $usuario['dni']);
    unset($_SESSION['usuario_nuevo']);
    header("Location: crear_exito.php");
    exit;
} catch (PDOException $e) {
    // Eliminar la imagen subida si la operación falla
    if ($usuario['foto'] !== 'usuarios/img_usuarios/default.jpg') {
        @unlink(__DIR__ . '/../' . $usuario['foto']);
    }

    registrar_log("Error al crear usuario: " . $e->getMessage());
    $_SESSION['error_creacion'] = "Error al insertar el usuario en la base de datos.";
    header("Location: crear.php");
    exit;
}
