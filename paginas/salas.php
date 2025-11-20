<?php
// Incluimos la conexión a la base de datos
include __DIR__ . "/../includes/bbdd.php";

// Nos aseguramos de que la sesión esté iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si hay un mensaje de éxito guardado en sesión, lo mostramos y lo eliminamos
if (isset($_SESSION['mensaje'])) {
    echo '<p class="mensaje-exito">' . htmlspecialchars($_SESSION['mensaje']) . '</p>';
    unset($_SESSION['mensaje']); // Lo quitamos para que no se muestre otra vez
}

// GESTION DE COMENTARIOS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_comentario'])) {
    
    // Si el usuario no está logueado, no puede comentar
    if (!isset($_SESSION['usuario']['dni'])) {
        $_SESSION['error_comentario'] = "Debe iniciar sesión para comentar.";
    } else {
        // Guardamos los datos del comentario
        $dni = $_SESSION['usuario']['dni'];
        $id_sala = $_POST['id_sala'] ?? '';
        $comentario = trim($_POST['comentario'] ?? '');

        // Validamos que se haya escrito algo
        if (!$id_sala || $comentario === '') {
            $_SESSION['error_comentario'] = "Debe introducir un comentario.";
        } else {
            // Insertamos el comentario en la base de datos
            $stmt = $conn->prepare("INSERT INTO comentarios (dni, id_sala, texto, fecha) VALUES (?, ?, ?, NOW())");
            try {
                $stmt->execute([$dni, $id_sala, $comentario]);
                $_SESSION['mensaje_comentario'] = "Comentario enviado correctamente.";
            } catch (PDOException $e) {
                $_SESSION['error_comentario'] = "Error al guardar el comentario: " . $e->getMessage();
            }
        }
    }

    // Redireccionamos para evitar que se repita el envío al recargar
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}

// Recuperamos los mensajes y errores desde la sesión para mostrarlos
$mensaje_comentario = $_SESSION['mensaje_comentario'] ?? null;
$error_comentario = $_SESSION['error_comentario'] ?? null;
unset($_SESSION['mensaje_comentario'], $_SESSION['error_comentario']);


// SALAS

// Si se marca el filtro para ver solo las reservables
$solo_reservables = isset($_GET['solo_reservables']) && $_GET['solo_reservables'] == 1;

// Consulta base con LEFT JOIN para traer las fotos de cada sala
$sql = "
    SELECT s.*, f.foto
    FROM salas s
    LEFT JOIN fotos_salas f ON s.id = f.id_sala
";

if ($solo_reservables) {
    $sql .= " WHERE s.reservable = 1";
}

$sql .= " ORDER BY s.id";

// Ejecutamos la consulta y preparamos los datos
$stmt = $conn->query($sql);
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtenemos el número total de salas (aunque no se usa más abajo directamente)
$stmt_total = $conn->query("SELECT COUNT(*) AS num_salas FROM salas;");
$result_total = $stmt_total->fetch(PDO::FETCH_ASSOC);                       
$num_salas = $result_total['num_salas'];

$salas = [];

// Agrupamos las fotos por sala para que no se repitan
foreach ($resultado as $fila) {
    $id = $fila['id'];
    if (!isset($salas[$id])) {
        $salas[$id] = [
            'id' => $fila['id'],
            'nombre' => $fila['nombre'],
            'ubicacion' => $fila['ubicacion'],
            'puestos' => $fila['puestos'],
            'descripcion' => $fila['descripcion'],
            'reservable' => $fila['reservable'],
            'fotos' => []
        ];
    }
    if (!empty($fila['foto'])) {
        $salas[$id]['fotos'][] = $fila['foto'];
    }
}

// VER COMENTARIOS

// Traemos todos los comentarios con nombre del usuario
$stmt = $conn->query("
    SELECT c.id_sala, c.texto, c.fecha, u.nombre
    FROM comentarios c
    JOIN usuarios u ON c.dni = u.dni
    ORDER BY c.fecha DESC
");

$comentarios = [];
while ($comentario = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $id_sala = $comentario['id_sala'];
    if (!isset($comentarios[$id_sala])) {
        $comentarios[$id_sala] = [];
    }
    $comentarios[$id_sala][] = $comentario;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Salas</title>
</head>
<body>

<!-- Mostramos mensajes de éxito o error de los comentarios -->
<?php if ($mensaje_comentario): ?>
    <p class="mensaje-exito"><?= htmlspecialchars($mensaje_comentario) ?></p>
<?php endif; ?>
<?php if ($error_comentario): ?>
    <p class="mensaje-error"><?= htmlspecialchars($error_comentario) ?></p>
<?php endif; ?>

<h1>Aulas del edificio</h1>

<!-- Enlaces para ver todas las salas o solo las reservables (solo admins) -->
<p>
    <a class="boton" href="index.php?pagina=salas">Ver todas las salas</a> |
    <?php if ((isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === "admin")): ?>
    <a class="boton" href="index.php?pagina=salas&solo_reservables=1">Ver solo reservables</a>
    <?php endif; ?>
</p>

<!-- Solo el admin puede crear nuevas salas -->
<?php if ((isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === "admin")): ?>
    <p style="margin-top: 30px;">
        <a class="boton" href="../ProyectoTW/index.php?pagina=nueva_sala">
            Crear nueva sala
        </a>
    </p>
<?php endif; ?>

<!-- Recorremos cada sala para mostrarla -->
<?php foreach ($salas as $sala): ?>
    <table>
        <tr>
            <!-- Mostramos las fotos si existen -->
            <?php if (!empty($sala['fotos'])): ?>
                <td>
                    <?php foreach ($sala['fotos'] as $foto): ?>
                        <img src="../ProyectoTW/<?= htmlspecialchars($foto) ?>" alt="Foto de <?= htmlspecialchars($sala['nombre']) ?>">
                    <?php endforeach; ?>
                </td>
            <?php endif; ?>

            <!-- Info de la sala -->
            <td>
                <h2><?= htmlspecialchars($sala['nombre']) ?></h2>
                <p><strong>Ubicación:</strong> <?= htmlspecialchars($sala['ubicacion']) ?></p>
                <p><strong>Puestos:</strong> <?= (int)$sala['puestos'] ?></p>
                <p><strong>Descripción:</strong> <?= htmlspecialchars($sala['descripcion']) ?></p>
                <p><strong>Reservable:</strong> <?= $sala['reservable'] ? 'Sí' : 'No' ?></p>
            </td>

            <!-- Formulario de comentario para usuarios logueados (cliente o admin) -->
            <?php if (isset($_SESSION['usuario']) && in_array($_SESSION['usuario']['rol'], ['admin', 'cliente'])): ?>
                <td>
                    <form method="post" action="" onsubmit="return confirm('¿Seguro que deseas enviar este comentario?');">
                        <input type="hidden" name="id_sala" value="<?= $sala['id'] ?>">
                        <label for="comentario_<?= $sala['id'] ?>"><strong>Comentario:</strong></label><br>
                        <textarea id="comentario_<?= $sala['id'] ?>" name="comentario" rows="6" placeholder="Escribe tu comentario aquí..."></textarea><br>
                        <button type="submit" name="enviar_comentario">Enviar</button>
                    </form>
                </td>
            <?php endif; ?>
        </tr>

        <!-- Comentarios ya publicados -->
        <?php if (!empty($comentarios[$sala['id']])): ?>
            <tr>
                <td colspan="3">
                    <h3>Comentarios:</h3>
                    <ul>
                        <?php foreach ($comentarios[$sala['id']] as $coment): ?>
                            <li><strong><?= htmlspecialchars($coment['nombre']) ?>:</strong> <?= htmlspecialchars($coment['texto']) ?> <em>(<?= date('d/m/Y H:i', strtotime($coment['fecha'])) ?>)</em></li>
                        <?php endforeach; ?>
                    </ul>
                </td>
            </tr>
        <?php endif; ?>

        <!-- Botones de editar y borrar (solo admin) -->
        <?php if (isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === "admin"): ?>
            <tr>
                <td colspan="3">
                    <form action="./index.php?pagina=editar_sala" method="post" style="display:inline-block;">
                        <input type="hidden" name="id" value="<?= $sala['id'] ?>">
                        <button class="boton "type="submit" name="editar">Editar</button>
                    </form>
                    <form action="/~alejandrofrancisco2425/ProyectoTW/salas/borrar.php" method="post" style="display:inline-block;" onsubmit="return confirm('¿Seguro que deseas borrar esta sala?');">
                        <input type="hidden" name="id" value="<?= $sala['id'] ?>">
                        <button class="boton">Borrar</button>
                    </form>
                </td>
            </tr>
        <?php endif; ?>
    </table>
<?php endforeach; ?>

</body>
</html>
