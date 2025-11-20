<?php
// Si todavía no se ha iniciado la sesión iniciamos
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluimos BBDD y logs
require_once __DIR__ . '/../includes/bbdd.php';
require_once __DIR__ . '/../includes/log.php';


// Comprobamos si el usuario ha iniciado sesión
if (!isset($_SESSION['usuario']['dni'])) {
    // Si no hay sesión, mostramos mensaje y salimos del script
    echo "<p style='color:red;'>Debes iniciar sesión para acceder a esta página.</p>";
    exit;
}



// COOKIES

// Si entramos por GET y no se está borrando nada, guardamos los filtros en una cookie
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['borrar'])) {
    setcookie('criterios_busqueda', json_encode($_GET), time() + 3600 * 24 * 7, '/'); // 7 días
}

// Si entramos sin filtros, pero hay cookie guardada, la usamos
if ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET) && isset($_COOKIE['criterios_busqueda'])) {
    $_GET = json_decode($_COOKIE['criterios_busqueda'], true);
}



// Array para guardar posibles errores
$errores = [];

// Guardamos los valores del formulario en un array para usarlos mas facil
$valores = [
    'motivo' => $_GET['motivo'] ?? '',
    'fecha_ini' => $_GET['fecha_ini'] ?? '',
    'fecha_fin' => $_GET['fecha_fin'] ?? '',
    'usuario' => $_GET['usuario'] ?? '',
    'sala' => $_GET['sala'] ?? '',
    'orden' => $_GET['orden'] ?? 'fecha',
    'items' => $_GET['items'] ?? 5,
    'num_pagina' => $_GET['num_pagina'] ?? 1
];

// Nos aseguramos que los valores numéricos tengan sentido (min. 1)
$valores['items'] = max(1, (int) $valores['items']);
$valores['num_pagina'] = max(1, (int) $valores['num_pagina']);

// Cargamos la lista de usuarios y salas para mostrarla en el filtro
$usuarios = $conn->query("SELECT dni, nombre, apellidos FROM usuarios ORDER BY apellidos, nombre")->fetchAll(PDO::FETCH_ASSOC);
$salas = $conn->query("SELECT id, nombre FROM salas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);



// Preparamos los filtros para la consulta de reservas
$condiciones = [];
$params = [];

// Filtro motivo
if ($valores['motivo'] !== '') {
    $condiciones[] = "r.motivo LIKE ?";
    $params[] = '%' . $valores['motivo'] . '%';
}

// Filtro de fechas
if ($valores['fecha_ini'] !== '') {
    $condiciones[] = "r.fecha >= ?";
    $params[] = $valores['fecha_ini'];
}
if ($valores['fecha_fin'] !== '') {
    $condiciones[] = "r.fecha <= ?";
    $params[] = $valores['fecha_fin'];
}

// Si es admin puede ver reservas de cualquier usuario
if (isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'admin') {
    if ($valores['usuario'] !== '') {
        $condiciones[] = "r.dni = ?";
        $params[] = $valores['usuario'];
    }
} else {
    // Si no es admin solo puede ver las suyas
    $condiciones[] = "r.dni = ?";
    $params[] = $_SESSION['usuario']['dni'];
}

// Filtro sala
if ($valores['sala'] !== '') {
    $condiciones[] = "r.id_sala = ?";
    $params[] = $valores['sala'];
}

// Montamos la parte WHERE de la SQL si hay condiciones
$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

// Ordenamos por fecha o por sala
$order = $valores['orden'] === 'sala' ? 'ORDER BY s.nombre' : 'ORDER BY r.fecha, r.hora_ini';

// Calculamos el desplazamiento para la paginación
$offset = ($valores['num_pagina'] - 1) * $valores['items'];


// BORRADO DE UNA RESERVA
if (isset($_GET['borrar'])) {
    $idBorrar = (int) $_GET['borrar'];

    // Comprobamos si la reserva es del usuario o si es admin
    $stmt = $conn->prepare("SELECT dni FROM reservas WHERE id = ?");
    $stmt->execute([$idBorrar]);
    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);

    // Mantenemos los filtros de búsqueda después del borrado
    $parametros = $_GET;
    unset($parametros['borrar']);
    $parametros['pagina'] = 'buscar_reservas';

    if ($reserva) {
        $esAdmin = isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'admin';
        $esPropietario = isset($_SESSION['usuario']['dni']) && $_SESSION['usuario']['dni'] === $reserva['dni'];

        if ($esAdmin || $esPropietario) {
            // Si puede borrarla, la borramos
            $stmt = $conn->prepare("DELETE FROM reservas WHERE id = ?");
            $stmt->execute([$idBorrar]);

            // Registramos en el log
            $quien = $_SESSION['usuario']['email'] ?? 'desconocido';
            registrar_log("Reserva ID {$idBorrar} borrada por {$quien}");

            $parametros['borrado'] = 'ok';
        } else {
            $parametros['borrado'] = 'error';
        }
    } else {
        $parametros['borrado'] = 'error';
    }

    // Redirigimos para evitar volver a ejecutar el borrado al recargar
    header("Location: index.php?" . http_build_query($parametros));
    exit;
}

// CONSULTA DE RESERVAS
// Aquí seleccionamos las reservas con los filtros aplicados
$sql = "
    SELECT r.*, s.nombre AS sala_nombre, u.nombre AS nombre_usuario, u.apellidos 
    FROM reservas r
    JOIN salas s ON r.id_sala = s.id
    JOIN usuarios u ON r.dni = u.dni
    $where
    $order
    LIMIT ? OFFSET ?
";

// Añadimos los valores del LIMIT y OFFSET
$params[] = (int) $valores['items'];
$params[] = (int) $offset;

// ejecutamos la consulta
$stmt = $conn->prepare($sql);
foreach ($params as $i => $param) {
    $tipo = is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR;
    $stmt->bindValue($i + 1, $param, $tipo);
}
$stmt->execute();
$reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Consulta para saber cuantas reservas hay en total (para paginar)
$sqlTotal = "
    SELECT COUNT(*) 
    FROM reservas r 
    JOIN salas s ON r.id_sala = s.id 
    JOIN usuarios u ON r.dni = u.dni 
    $where
";
$stmtTotal = $conn->prepare($sqlTotal);
$stmtTotal->execute(array_slice($params, 0, -2)); // Quitamos LIMIT y OFFSET
$totalReservas = $stmtTotal->fetchColumn();
$totalPaginas = ceil($totalReservas / $valores['items']);
?>

<section>
    <h2>Búsqueda de reservas</h2>
    <form method="GET" action="index.php" novalidate>
        <!-- Campo oculto que indica que estamos en la página de búsqueda de reservas -->
        <input type="hidden" name="pagina" value="buscar_reservas">

        <!-- Campo de texto para buscar por motivo -->
        <label>Motivo:</label>
        <input type="text" name="motivo" value="<?= htmlspecialchars($valores['motivo']) ?>" placeholder="Motivo...">

        <!-- Campo para seleccionar la fecha de inicio del filtro -->
        <label>Fecha inicio:</label>
        <input type="date" name="fecha_ini" value="<?= htmlspecialchars($valores['fecha_ini']) ?>">

        <!-- Campo para seleccionar la fecha de fin del filtro -->
        <label>Fecha fin:</label>
        <input type="date" name="fecha_fin" value="<?= htmlspecialchars($valores['fecha_fin']) ?>">

        <!-- Mostrar campo de usuario solo si el usuario actual es admin -->
        <?php if ($_SESSION['usuario']['rol'] === 'admin'): ?>
            <label>Usuario:</label>
            <select name="usuario">
                <option value="">-- Cualquiera --</option>
                <!-- Se listan todos los usuarios disponibles -->
                <?php foreach ($usuarios as $u): ?>
                    <option value="<?= $u['dni'] ?>" <?= $valores['usuario'] === $u['dni'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($u['apellidos'] . ", " . $u['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <!-- Selector de sala -->
        <label>Sala:</label>
        <select name="sala">
            <option value="">-- Cualquiera --</option>
            <!-- Se listan todas las salas disponibles -->
            <?php foreach ($salas as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $valores['sala'] == $s['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <!-- Orden de los resultados -->
        <label>Ordenar por:</label>
        <select name="orden">
            <option value="fecha" <?= $valores['orden'] === 'fecha' ? 'selected' : '' ?>>Fecha</option>
            <option value="sala" <?= $valores['orden'] === 'sala' ? 'selected' : '' ?>>Sala</option>
        </select>

        <!-- Cantidad de items por página -->
        <label>Ítems por página:</label>
        <input type="number" name="items" min="1" max="50" value="<?= (int) $valores['items'] ?>">

        <!-- Botón para enviar el formulario -->
        <button type="submit">Buscar</button>
    </form>
</section>

<!-- mensajes de éxito o error al borrar una reserva -->
<?php if (isset($_GET['borrado']) && $_GET['borrado'] === 'ok'): ?>
    <p class="mensaje-exito">Reserva borrada correctamente.</p>
<?php elseif (isset($_GET['borrado']) && $_GET['borrado'] === 'error'): ?>
    <p class="mensaje-error">No se pudo borrar la reserva.</p>
<?php endif; ?>

<section>
    <h2>Resultados</h2>
    <?php if (count($reservas) === 0): ?>
        <!-- Si no hay resultados, mostrar mensaje -->
        <p>No se han encontrado reservas.</p>
    <?php else: ?>
        <!-- Tabla con los resultados de la búsqueda -->
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th>Motivo</th>
                    <th>Sala</th>
                    <th>Usuario</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservas as $r): ?>
                    <tr>
                        <!-- Mostrar datos de la reserva -->
                        <td><?= htmlspecialchars($r['fecha']) ?></td>
                        <td><?= htmlspecialchars($r['hora_ini']) ?></td>
                        <td><?= htmlspecialchars($r['hora_fin']) ?></td>
                        <td><?= htmlspecialchars($r['motivo']) ?></td>
                        <td><?= htmlspecialchars($r['sala_nombre']) ?></td>
                        <td><?= htmlspecialchars($r['nombre_usuario'] . ' ' . $r['apellidos']) ?></td>
                        <td>
                            <!-- Solo el admin o el mismo usuario que hizo la reserva puede borrarla -->
                            <?php if ($_SESSION['usuario']['rol'] === 'admin' || $_SESSION['usuario']['dni'] === $r['dni']): ?>
                                <?php
                                // Creamos los parámetros para la URL de borrado
                                $parametros = $valores;
                                $parametros['pagina'] = 'buscar_reservas';
                                $parametros['borrar'] = $r['id'];
                                ?>
                                <!-- Enlace para borrar la reserva -->
                                <a href="index.php?<?= http_build_query($parametros) ?>"
                                    onclick="return confirm('¿Seguro que quieres eliminar esta reserva?');">🗑️</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Paginación de resultados -->
        <div class="paginacion" style="margin-top: 10px;">
            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                <?php
                // Generamos los enlaces con el número de página
                $parametros = $valores;
                $parametros['pagina'] = 'buscar_reservas';
                $parametros['num_pagina'] = $i;
                ?>
                <a href="index.php?<?= http_build_query($parametros) ?>"
                    style="<?= $i == $valores['num_pagina'] ? 'font-weight:bold; text-decoration:underline;' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</section>