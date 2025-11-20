<?php
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }    
?>

<!-- Barra de menú general de la web -->
<nav>
        <!-- Logo de la etsiit -->
        <img src="img/logo.jpeg" alt="logo_etsiit">


        <!-- Links accesibles para cualquier usuario que acceda a la página -->
        <a href="index.php?pagina=inicio">Inicio</a>
        <a href="index.php?pagina=salas">Salas</a>
        <a href="index.php?pagina=reservas">Reservas</a>

        <!-- Links restringidos a usuarios registrados en la página -->
        <?php if (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] !== 'usuario' ): ?>
            <a href="index.php?pagina=buscar_reservas">Buscar reservas</a>
            <a href="index.php?pagina=perfil">Perfil</a>
            
        <?php endif; ?>
    
  
</nav>