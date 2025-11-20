<?php
$accion = $_GET['accion'] ?? null;

//Validar la autorizacion para esta página
require __DIR__ . '/../includes/solo_admin.php';

//Notifica el estado de la ultima accion realizada
if (isset($_SESSION['mensaje'])) {
    echo '<p class="mensaje-ok">' . htmlspecialchars($_SESSION['mensaje']) . '</p>';
    unset($_SESSION['mensaje']); // Elimina el mensaje tras mostrarlo
}

?>


<!-- Links de selección -->
<?php if($accion !== 'restaurar'): ?>
    <h2>Operaciones con la Base de Datos</h2>
    <div class="acciones">
        <a href="../ProyectoTW/admin/backup.php">Realizar copia de seguridad</a>
        <a href="../ProyectoTW/admin/reiniciar.php">Reiniciar base de datos</a>
        <a href="../ProyectoTW/index.php?pagina=operaciones_bbdd&accion=restaurar">Restaurar base de datos</a>
    </div>
<?php endif; ?>


<!-- Redirección segun accion realizada -->
<?php if ($accion === 'restaurar'): ?>
    <?php include __DIR__ . '/restaurar.php'; ?>
<?php elseif ($accion === 'backup'): ?>
    <?php include __DIR__ . '../ProyectoTW/admin/backup.php'; ?>
<?php elseif ($accion === 'reiniciar'): ?>
    <?php include __DIR__ . '/../ProyectoTW/admin/reiniciar.php'; ?>
<?php endif; ?>
