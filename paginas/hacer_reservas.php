<?php

//Para que no entren desde la url
require_once __DIR__ . '/../includes/solo_admin.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/bbdd.php';

$errores = [];
$valores = [
    'motivo' => $_GET['motivo'] ?? '',
    'fecha_ini' => $_GET['fecha_ini'] ?? '',
    'fecha_fin' => $_GET['fecha_fin'] ?? '',
    'usuario' => $_GET['usuario'] ?? '',
    'sala' => $_GET['sala'] ?? '',
    'orden' => $_GET['orden'] ?? 'fecha',
    'items' => $_GET['items'] ?? 5,
    'pagina' => $_GET['pagina'] ?? 1
];

// Asegurar enteros
$valores['items'] = max(1, (int)$valores['items']);
$valores['pagina'] = max(1, (int)$valores['pagina']);

// Obtener usuarios y salas
$usuarios = $conn->query("SELECT dni, nombre, apellidos FROM usuarios ORDER BY apellidos, nombre")->fetchAll(PDO::FETCH_ASSOC);
$salas = $conn->query("SELECT id, nombre FROM salas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

// Construcción del WHERE dinámico
$condiciones = [];
$params = [];

if ($valores['motivo'] !== '') {
    $condiciones[] = "motivo LIKE ?";
    $params[] = '%' . $valores['motivo'] . '%';
}
if ($valores['fecha_ini'] !== '') {
    $condiciones[] = "fecha >= ?";
    $params[] = $valores['fecha_ini'];
}
if ($valores['fecha_fin'] !== '') {
    $condiciones[] = "fecha <= ?";
    $params[] = $valores['fecha_fin'];
}
if ($valores['usuario'] !== '') {
    $condiciones[] = "dni = ?";
    $params[] = $valores['usuario'];
}
if ($valores['sala'] !== '') {
    $condiciones[] = "id_sala = ?";
    $params[] = $valores['sala'];
}

$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
$order = $valores['orden'] === 'sala' ? 'ORDER BY s.nombre' : 'ORDER BY r.fecha, r.hora_ini';
$offset = ($valores['pagina'] - 1) * $valores['items'];

// Consulta principal
$sql = "
    SELECT r.*, s.nombre AS sala_nombre, u.nombre AS nombre_usuario, u.apellidos 
    FROM reservas r
    JOIN salas s ON r.id_sala = s.id
    JOIN usuarios u ON r.dni = u.dni
    $where
    $order
    LIMIT ? OFFSET ?
";
$params[] = (int)$valores['items'];
$params[] = (int)$offset;


$stmt = $conn->prepare($sql);

foreach ($params as $i => $param) {
    $tipo = is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR;
    $stmt->bindValue($i + 1, $param, $tipo); // los parámetros en PDO empiezan en 1
}

$stmt->execute();
$reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total para paginación
$sqlTotal = "
    SELECT COUNT(*) 
    FROM reservas r 
    JOIN salas s ON r.id_sala = s.id 
    JOIN usuarios u ON r.dni = u.dni 
    $where
";
$stmtTotal = $conn->prepare($sqlTotal);
$stmtTotal->execute(array_slice($params, 0, -2)); // sin limit ni offset
$totalReservas = $stmtTotal->fetchColumn();
$totalPaginas = ceil($totalReservas / $valores['items']);
?>

<section>
    <h2>Búsqueda de reservas</h2>
    <form method="GET" action="index.php" novalidate>
        <input type="hidden" name="pagina" value="buscar_reservas">

        <label>Motivo:</label>
        <input type="text" name="motivo" value="<?= htmlspecialchars($valores['motivo']) ?>" placeholder="Motivo...">

        <label>Fecha inicio:</label>
        <input type="date" name="fecha_ini" value="<?= htmlspecialchars($valores['fecha_ini']) ?>">

        <label>Fecha fin:</label>
        <input type="date" name="fecha_fin" value="<?= htmlspecialchars($valores['fecha_fin']) ?>">

        <label>Usuario:</label>
        <select name="usuario">
            <option value="">-- Cualquiera --</option>
            <?php foreach ($usuarios as $u): ?>
                <option value="<?= $u['dni'] ?>" <?= $valores['usuario'] === $u['dni'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u['apellidos'] . ", " . $u['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Sala:</label>
        <select name="sala">
            <option value="">-- Cualquiera --</option>
            <?php foreach ($salas as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $valores['sala'] == $s['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Ordenar por:</label>
        <select name="orden">
            <option value="fecha" <?= $valores['orden'] === 'fecha' ? 'selected' : '' ?>>Fecha</option>
            <option value="sala" <?= $valores['orden'] === 'sala' ? 'selected' : '' ?>>Sala</option>
        </select>

        <label>Ítems por página:</label>
        <input type="number" name="items" min="1" max="50" value="<?= (int)$valores['items'] ?>">

        <button type="submit">Buscar</button>
    </form>
</section>

<section>
    <h2>Resultados</h2>
    <?php if (count($reservas) === 0): ?>
        <p>No se han encontrado reservas.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th>Motivo</th>
                    <th>Sala</th>
                    <th>Usuario</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservas as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['fecha']) ?></td>
                        <td><?= htmlspecialchars($r['hora_ini']) ?></td>
                        <td><?= htmlspecialchars($r['hora_fin']) ?></td>
                        <td><?= htmlspecialchars($r['motivo']) ?></td>
                        <td><?= htmlspecialchars($r['sala_nombre']) ?></td>
                        <td><?= htmlspecialchars($r['nombre_usuario'] . ' ' . $r['apellidos']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="paginacion" style="margin-top: 10px;">
            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                <a href="index.php?pagina=buscar_reservas&<?= http_build_query(array_merge($valores, ['pagina' => $i])) ?>"
                   style="<?= $i == $valores['pagina'] ? 'font-weight:bold; text-decoration:underline;' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</section>
