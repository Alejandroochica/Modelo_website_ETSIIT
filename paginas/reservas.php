<?php
// Incluye la conexión a la base de datos y logs
include __DIR__ . '/../includes/bbdd.php';  
require __DIR__ . '/../includes/log.php'; 

// Inicia sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Variables para errores y mensajes
$errores_reserva = [];
$mensaje_reserva = null;

// Obtiene la fecha seleccionada desde GET o usa la de hoy por defecto
$fechaSeleccionada = $_GET['fecha'] ?? date('Y-m-d');

//RESERVA EN SÍ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Cuando el usuario hace clic en Confirmar en el formulario emergente
    if (isset($_POST['reservar'])) {

        // Verifica si el usuario ha iniciado sesión
        if (!isset($_SESSION['usuario'])) {
            $errores_reserva[] = "Debe iniciar sesión para poder reservar.";
        } else {
            // Recoge datos del formulario
            $id_sala = $_POST['id_sala'] ?? '';
            $fecha = $_POST['fecha'] ?? '';
            $hora_ini = $_POST['hora_ini'] ?? '';
            $hora_fin = $_POST['hora_fin'] ?? '';
            $motivo = trim($_POST['motivo'] ?? '');
            $dni = $_SESSION['usuario']['dni'] ?? '';

            // Verifica que ningun campo esté vacío
            if (!$id_sala || !$fecha || !$hora_ini || !$hora_fin || !$motivo) {
                $errores_reserva[] = "Todos los campos son obligatorios.";
            } else {
                // Valida que la fecha sea al menos el día siguiente
                $fecha_actual = new DateTime();
                $fecha_minima = (clone $fecha_actual)->modify('+1 day')->setTime(0, 0, 0);
                $fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha);
                if (!$fecha_obj) {
                    $errores_reserva[] = "Fecha inválida.";
                } elseif ($fecha_obj < $fecha_minima) {
                    $errores_reserva[] = "La fecha debe ser al menos un día después de hoy.";
                }

                // Valida que las horas estén dentro del rango permitido
                $hora_ini_obj = DateTime::createFromFormat('H:i', $hora_ini);
                $hora_fin_obj = DateTime::createFromFormat('H:i', $hora_fin);
                $hora_min = DateTime::createFromFormat('H:i', '08:00');
                $hora_max = DateTime::createFromFormat('H:i', '15:30');

                if (!$hora_ini_obj || !$hora_fin_obj) {
                    $errores_reserva[] = "Formato de hora no válido.";
                } else {
                    if ($hora_ini_obj < $hora_min || $hora_ini_obj > $hora_max) {
                        $errores_reserva[] = "Hora de inicio fuera del rango permitido.";
                    }
                    if ($hora_fin_obj <= $hora_ini_obj) {
                        $errores_reserva[] = "La hora de fin debe ser posterior a la de inicio.";
                    }
                    if ($hora_fin_obj > $hora_max->modify('+30 minutes')) {
                        $errores_reserva[] = "La hora de fin no puede superar las 16:00.";
                    }
                }
            }

            // Comprueba que no haya una reserva solapada
            if (empty($errores_reserva)) {
                $stmt = $conn->prepare("SELECT COUNT(*) FROM reservas 
                    WHERE id_sala = ? AND fecha = ? 
                    AND NOT (hora_fin <= ? OR hora_ini >= ?)");
                $stmt->execute([$id_sala, $fecha, $hora_ini, $hora_fin]);
                $ocupadas = $stmt->fetchColumn();

                if ($ocupadas > 0) {
                    $errores_reserva[] = "Ya hay una reserva en ese horario para esa sala.";
                }
            }

            // Si todo es correcto, guarda los datos en sesión y redirige a confirmación
            if (empty($errores_reserva)) {
                $_SESSION['reserva_confirmar'] = compact('id_sala', 'fecha', 'hora_ini', 'hora_fin', 'motivo', 'dni');
                header("Location: index.php?pagina=reservas&confirmar=1");
                exit;
            }
        }
    }

    // Confirmación final (cuando el usuario hace clic en Confirmar reserva)
    if (isset($_POST['confirmar_reserva'])) {
        $datos = $_SESSION['reserva_confirmar'] ?? null;

        if ($datos) {
            try {
                // Inserta la reserva en la base de datos
                $stmt = $conn->prepare("INSERT INTO reservas (dni, id_sala, motivo, fecha, hora_ini, hora_fin)
                                        VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $datos['dni'], $datos['id_sala'], $datos['motivo'],
                    $datos['fecha'], $datos['hora_ini'], $datos['hora_fin']
                ]);

                // Registra log de éxito
                $mensaje_reserva = "Reserva realizada correctamente.";
                registrar_log("Reserva realizada por {$datos['dni']} en sala {$datos['id_sala']} el {$datos['fecha']}");

                // Limpia sesión y redirige mostrando mensaje
                unset($_SESSION['reserva_confirmar']);
                $_SESSION['mensaje_reserva_exito'] = $mensaje_reserva;
                header("Location: index.php?pagina=reservas&fecha=" . urlencode($datos['fecha']));
                exit;

            } catch (PDOException $e) {
                // Si hay error al guardar, lo muestra
                $errores_reserva[] = "Error al guardar la reserva: " . $e->getMessage();
            }
        } else {
            $errores_reserva[] = "No se han encontrado datos para confirmar.";
        }
    }
}

// Recupera mensaje de éxito si existe
if (isset($_SESSION['mensaje_reserva_exito'])) {
    $mensaje_reserva = $_SESSION['mensaje_reserva_exito'];
    unset($_SESSION['mensaje_reserva_exito']);
}

// Consulta de todas las salas
$stmt = $conn->query("SELECT * FROM salas ORDER BY nombre");
$salas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Intervalos de media hora entre 8:00 y 15:30
$horas = [];
for ($h = 8; $h < 16; $h++) {
    $horas[] = sprintf('%02d:00', $h);
    $horas[] = sprintf('%02d:30', $h);
}

// Consulta las reservas del día seleccionado
$sql = "SELECT * FROM reservas WHERE fecha = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$fechaSeleccionada]);
$reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Indexa las reservas por sala y hora para mostrar en la tabla
$reservasIndexadas = [];
foreach ($reservas as $res) {
    $inicio = strtotime($res['hora_ini']);
    $fin = strtotime($res['hora_fin']);
    for ($t = $inicio; $t < $fin; $t += 1800) {
        $slot = date('H:i', $t);
        $reservasIndexadas[$res['id_sala']][$slot] = $res;
    }
}
?>

<section class="selector-fecha">
    <!-- Formulario para seleccionar la fecha de reservas -->
    <form method="GET" action="index.php">
        <input type="hidden" name="pagina" value="reservas"> <!-- Para mantener la página reservas -->
        <!-- Campo tipo fecha que muestra la fecha seleccionada -->
        <input type="date" name="fecha" value="<?= htmlspecialchars($fechaSeleccionada) ?>">
        <button type="submit">Consultar</button> <!-- Botón para consultar reservas de esa fecha -->
        <!-- Enlace para ver reservas del día actual -->
        <a href="index.php?pagina=reservas&fecha=<?= date('Y-m-d') ?>">Hoy</a>
    </form>
</section>

<?php if (isset($_GET['confirmar']) && isset($_SESSION['reserva_confirmar'])): ?>
    <?php $r = $_SESSION['reserva_confirmar']; // Reserva provisional a confirmar ?>
    <section class="reserva-confirmar">
        <h3>¿Confirmar esta reserva?</h3>
        <!-- Muestra detalles de la reserva pendiente de confirmación -->
        <p><strong>Sala ID:</strong> <?= htmlspecialchars($r['id_sala']) ?></p>
        <p><strong>Fecha:</strong> <?= htmlspecialchars($r['fecha']) ?></p>
        <p><strong>Hora Inicio:</strong> <?= htmlspecialchars($r['hora_ini']) ?></p>
        <p><strong>Hora Fin:</strong> <?= htmlspecialchars($r['hora_fin']) ?></p>
        <p><strong>Motivo:</strong> <?= htmlspecialchars($r['motivo']) ?></p>
        <!-- Formulario para confirmar o cancelar la reserva -->
        <form method="post">
            <button type="submit" name="confirmar_reserva">Confirmar</button>
            <a href="index.php?pagina=reservas&fecha=<?= urlencode($r['fecha']) ?>">Cancelar</a>
        </form>
    </section>
<?php endif; ?>

<!-- Mensaje de éxito si la reserva se realizó -->
<?php if ($mensaje_reserva): ?>
    <p class="mensaje-exito"><?= htmlspecialchars($mensaje_reserva) ?></p>
<?php endif; ?>

<!-- Mostrar errores si los hay -->
<?php if (!empty($errores_reserva)): ?>
    <ul class="errores">
        <?php foreach ($errores_reserva as $error): ?>
            <li><?= htmlspecialchars($error) ?></li> <!-- Lista de errores -->
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<section class="tabla-reservas">
    <!-- Título con la fecha seleccionada -->
    <h2>Reservas para <?= date('l j/m/Y', strtotime($fechaSeleccionada)) ?></h2>
    <h3>Para realizar una reserva clique la celda correspondiente.</h3>
    <table>
        <thead>
            <tr>
                <th>Sala / Hora</th>
                <!-- Encabezados con horas disponibles -->
                <?php foreach ($horas as $hora): ?>
                    <th><?= $hora ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <!-- Recorre todas las salas -->
            <?php foreach ($salas as $sala): ?>
                <!-- Si la sala no es reservable, añade clase para estilo -->
                <tr class="<?= $sala['reservable'] ? '' : 'no-reservable' ?>">
                    <td>
                        <!-- Nombre de la sala con data-id para tooltip -->
                        <span class="sala-info" data-id="<?= $sala['id'] ?>">
                            <?= htmlspecialchars($sala['nombre']) ?>
                        </span>
                    </td>
                    <!-- Por cada hora, muestra si hay reserva -->
                    <?php foreach ($horas as $hora): ?>
                        <?php
                        // Busca si hay reserva para esta sala y hora
                        $reserva = $reservasIndexadas[$sala['id']][$hora] ?? null;
                        $clase = '';
                        $contenido = '';
                        if ($reserva) {
                            // Comprueba si la reserva es del usuario actual
                            $esPropia = isset($_SESSION['usuario']['dni']) && $_SESSION['usuario']['dni'] === $reserva['dni'];
                            // Clases para estilos diferentes (propia u otra reserva)
                            $clase = $esPropia ? 'reserva-propia' : 'reserva-otro';
                            $contenido = htmlspecialchars($reserva['motivo']); // Motivo mostrado en celda
                        }
                        ?>
                        <!-- Celda con clase y contenido -->
                        <td class="<?= $clase ?>"><?= $contenido ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <!-- Leyenda de colores -->
    <div class="leyenda">
        <span class="leyenda-propia"></span> Tu reserva
        <span class="leyenda-otro"></span> Otra reserva
        <span class="leyenda-no"></span> No reservable
    </div>
</section>

<!-- Contenedor oculto para mostrar info de sala -->
<div id="tooltip-sala"
    style="display:none; position:absolute; background:#fff; border:1px solid #ccc; padding:10px; border-radius:5px; box-shadow:0 2px 6px rgba(0,0,0,0.2); font-size:0.85rem; z-index:1000;">
</div>

<!-- Formulario emergente para crear una nueva reserva -->
<div id="form-reserva" class="reserva">
    <h3>Crear Reserva</h3>

    <form method="post" action="" novalidate>
        <!-- Campos ocultos para fecha y sala -->
        <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaSeleccionada) ?>">
        <input type="hidden" name="id_sala" id="form-id-sala">

        <!-- Campo hora inicio -->
        <label for="form-hora-ini">Hora inicio:</label>
        <input type="time" name="hora_ini" id="form-hora-ini" required><br>

        <!-- Campo hora fin -->
        <label for="form-hora-fin">Hora fin:</label>
        <input type="time" name="hora_fin" id="form-hora-fin" required><br>

        <!-- Campo motivo -->
        <label for="motivo">Motivo:</label>
        <input type="text" name="motivo" id="motivo" placeholder="Motivo de la reserva" required><br><br>

        <!-- Botones para confirmar o cancelar -->
        <button type="submit" name="reservar">Confirmar</button>
        <button type="button" onclick="cerrarFormulario()">Cancelar</button>
    </form>
</div>

<!-- Fondo oscuro para formulario emergente -->
<div id="fondo-formulario"
    style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:999;"
    onclick="cerrarFormulario()"></div>

<script>
    // Cuando la página se carga
    document.addEventListener('DOMContentLoaded', () => {
        // Añade eventos a los spans con info de salas para mostrar tooltip
        document.querySelectorAll('.sala-info').forEach(span => {
            // Mostrar tooltip al pasar ratón
            span.addEventListener('mouseover', e => {
                const id = span.getAttribute('data-id');
                // Llama AJAX para cargar info de la sala
                fetch(`ajax/info_sala.php?id=${id}`)
                    .then(res => res.text())
                    .then(html => {
                        const tooltip = document.getElementById('tooltip-sala');
                        tooltip.innerHTML = html;
                        tooltip.style.display = 'block';
                    });
            });

            // Mover tooltip con el ratón
            span.addEventListener('mousemove', e => {
                const tooltip = document.getElementById('tooltip-sala');
                tooltip.style.left = e.pageX + 10 + 'px';
                tooltip.style.top = e.pageY + 10 + 'px';
            });

            // Ocultar tooltip al salir del área
            span.addEventListener('mouseout', e => {
                document.getElementById('tooltip-sala').style.display = 'none';
            });
        });
    });

    // Añade evento click a cada celda de la tabla de reservas
    document.querySelectorAll('.tabla-reservas td').forEach(td => {
        td.addEventListener('click', () => {
            const tr = td.closest('tr');
            // Solo si la fila no es no-reservable y la celda está vacía y sin clase (libre)
            if (!tr.classList.contains('no-reservable') && td.className === '' && td.textContent.trim() === '') {
                const salaId = tr.querySelector('.sala-info').dataset.id; // id de sala
                const hora = td.closest('table').querySelectorAll('th')[td.cellIndex].textContent.trim(); // hora columna

                // Calcular hora fin sumando 30 minutos a hora inicio
                const horaIni = hora;
                const [h, m] = horaIni.split(':');
                const date = new Date(0, 0, 0, h, m);
                date.setMinutes(date.getMinutes() + 30);
                const horaFin = date.toTimeString().slice(0, 5);

                // Rellenar formulario con datos predeterminados
                document.getElementById('form-id-sala').value = salaId;
                document.getElementById('form-hora-ini').value = horaIni;
                document.getElementById('form-hora-fin').value = horaFin;

                // Mostrar formulario y fondo oscuro
                document.getElementById('form-reserva').style.display = 'block';
                document.getElementById('fondo-formulario').style.display = 'block';
            }
        });
    });

    // Función para cerrar el formulario emergente y fondo
    function cerrarFormulario() {
        document.getElementById('form-reserva').style.display = 'none';
        document.getElementById('fondo-formulario').style.display = 'none';
    }
</script>

<style>
    /* Estilos del formulario emergente */
    .reserva {
        display: none;
        position: fixed;
        top: 15%;
        left: 50%;
        transform: translateX(-50%);
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        z-index: 1001;
        max-width: 320px;
        font-family: Arial, sans-serif;
    }

    /* Mensaje de éxito */
    .mensaje-exito {
        background-color: #d4edda;
        color: #155724;
        padding: 10px;
        border-radius: 4px;
        margin-bottom: 10px;
    }

    /* Estilo para lista de errores */
    .errores {
        background-color: #f8d7da;
        color: #721c24;
        padding: 10px;
        border-radius: 4px;
        margin-bottom: 10px;
        list-style-type: none;
    }

    .errores li {
        margin-bottom: 5px;
    }
</style>
