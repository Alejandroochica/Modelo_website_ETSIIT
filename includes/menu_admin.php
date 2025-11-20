<?php
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }    
?>
<nav>
        <!-- Menú para las acciones únicas de administrador -->
        <a href="index.php?pagina=usuarios.php">Usuarios</a>
        <a href="index.php?pagina=ver_logs.php">Visualizar logs</a>
        <a href="index.php?pagina=operaciones_bbdd">Operaciones BBDD</a>
  
</nav>