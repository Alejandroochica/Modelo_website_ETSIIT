<?php
    // Iniciar sesión si no está activa
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Incluir conexión a base de datos
    include __DIR__ . '/bbdd.php';

    // Obtener número total de salas
    $stmt = $conn->query("SELECT COUNT(*) AS total_salas FROM salas;");
    $total_salas = $stmt->fetch(PDO::FETCH_ASSOC);

    // Calcular capacidad total de puestos disponibles
    $stmt = $conn->query("SELECT SUM(puestos) AS capacidad_total FROM salas;");
    $capacidad_total = $stmt->fetch(PDO::FETCH_ASSOC);

    // Obtener la fecha actual para contar reservas de hoy
    $fecha_hoy = date('Y-m-d');

    // Contar cuántas salas se han reservado hoy
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT id_sala) AS salas_reservadas_hoy 
        FROM reservas 
        WHERE fecha = ?
    ");
    $stmt->execute([$fecha_hoy]);
    $salas_reservadas = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<aside>
    <div>
        <!-- Mostrar el total de aulas -->
        <section class="numero_total_aulas">
            <p>Número total de aulas: <?php echo $total_salas['total_salas'] ?></p>
        </section>

        <!-- Mostrar la capacidad total de puestos en el edificio -->
        <section class="capacidad_total">
            <p>Capacidad de puestos disponibles en el edificio: <?php echo $capacidad_total['capacidad_total'] ?></p>
        </section>

        <!-- Mostrar cuántas salas están reservadas hoy -->
        <section class="salas_reservadas">
            <p>Reservas de hoy: <?php echo $salas_reservadas['salas_reservadas_hoy'] ?></p>
        </section>
    </div>

    <section class="login">
        <!-- Mostrar formulario de login si el usuario no eseta logueado-->
        <?php if (!isset($_SESSION['usuario']['rol'])): ?>
            <?php include __DIR__ . "/../usuarios/login.php"; ?>
        <?php else: ?>
            <!-- Botón para cerrar sesión con confirmación con javascript -->
            <form method="POST" action="/~alejandrofrancisco2425/ProyectoTW/usuarios/logout.php" onsubmit="return confirmarLogout();">
                <input type="submit" name="logout" value="Log out" class="boton">
            </form>
        <?php endif; ?>
    </section>

    <script>
    // Confirmar antes de cerrar sesión
    function confirmarLogout() {
        return confirm("¿Estás seguro de que deseas cerrar sesión?");
    }
    </script>
</aside>
