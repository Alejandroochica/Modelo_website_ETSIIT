<?php
// Incluimos el archivo para conectarnos con la base de datos
require_once __DIR__ . '/../includes/bbdd.php';

// Incluimos el archivo que gestiona las funciones relacionadas con el log del sistema
require_once __DIR__ . '/../includes/log.php';

// Comprobamos que el usuario sea administrador mediante este archivo que hace la validación
require __DIR__ . '/../includes/solo_admin.php';

// Obtenemos todos los registros del log del sistema ordenados por fecha descendente (los más recientes primero)
$stmt = $conn->query("SELECT * FROM log_sistema ORDER BY fecha DESC");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC); // Guardamos los resultados en un array
?>

<!-- HTML para mostrar los logs en una tabla -->
<h2>Logs del sistema</h2>
<table border="1">
    <tr><th>Fecha</th><th>Descripción</th></tr>
    <?php foreach ($logs as $log): ?>
        <tr>
            <!-- Mostramos la fecha y descripción del log, con htmlspecialchars para evitar inyecciones -->
            <td><?= htmlspecialchars($log['fecha']) ?></td>
            <td><?= htmlspecialchars($log['descripcion']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
