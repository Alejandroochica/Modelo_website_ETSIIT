<?php
    // Iniciar sesión para mantener datos de usuario
    session_start();
    // Activar almacenamiento en búfer de salida para controlar cuándo se envía el contenido
    ob_start();

    // Definir constante con la ruta base del proyecto (directorio actual)
    define('RUTA_BASE', __DIR__);

    // Obtener la página a cargar desde la URL, por defecto 'inicio'
    $pagina_raw = $_GET['pagina'] ?? 'inicio';
    // Quitar la extensión .php si la incluye, sin importar mayúsculas/minúsculas
    $pagina = preg_replace('/\.php$/i', '', $pagina_raw);

    // Construir la ruta completa del archivo PHP correspondiente a la página
    $ruta = __DIR__ . "/paginas/$pagina.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- Para que la página sea responsive en dispositivos móviles -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ETSIIT INGENIERIAS</title>
    <!-- Enlazar hoja de estilos CSS principal -->
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <!-- Incluir la cabecera del sitio -->
    <?php include 'includes/cabecera.php'?>

    <!-- Incluir menú principal de navegación -->
    <?php include 'includes/menu.php' ?>

    <!-- Si el usuario es admin, mostrar menú adicional para administración -->
    <?php if(isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] == 'admin'): ?>
        <?php include 'includes/menu_admin.php' ?>
    <?php endif; ?>

    <!-- Contenedor principal del contenido -->
    <div class= "Contenido">
        <!-- Contenido principal, con clase dinámica según página cargada -->
        <main class="main-<?= $pagina ?>">
            <!-- Incluir la página solicitada dinámicamente -->
            <?php include $ruta;?>
        </main>

        <!-- Incluir barra lateral (aside) -->
        <?php include 'includes/aside.php' ?>
    </div>
    
    <!-- Incluir pie de página -->
    <?php include 'includes/pie.php' ?>

    <!-- Enviar todo el contenido almacenado en búfer al navegador -->
    <?php ob_end_flush(); ?>
</body>
</html>
