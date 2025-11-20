<?php
    include __DIR__ . "/../includes/bbdd.php";
    
    //Validar la autorizacion para esta página
    require __DIR__ . '/../includes/solo_admin.php';
    
    // Controlador: decide qué página mostrar
    $accion = $_GET['accion'] ?? 'listar';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios</title>
</head>
<body>
    
<?php
    // Solo si se quiere editar y se ha recibido por POST el DNI
    if ($accion === 'editar_usuario' && $_SERVER['REQUEST_METHOD'] === 'POST'/*){*/ && isset($_POST['dni'])) {
        include __DIR__ . "/../usuarios/editar_usuario.php";
    } elseif ($accion === 'crear_usuario') {
        include __DIR__ . "/../usuarios/crear_usuario.php";
    } else {
        include __DIR__ . "/../usuarios/listar.php";
    }
?>

</body>
</html>