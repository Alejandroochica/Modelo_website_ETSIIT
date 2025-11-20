<?php
// Creamos un array para guardar posibles errores al enviar el formulario
$errores_descripcion = [];

// Variable para mostrar mensajes (como "descripción guardada")
$mensaje_config = '';

// Cargamos la configuración desde la base de datos (tabla 'config')
$stmt = $conn->query("SELECT clave, valor FROM config");
$config = [];

// Guardamos cada par clave => valor en el array $config
while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $config[$fila['clave']] = $fila['valor'];
}

// Obtenemos la descripción del centro (si existe)
$valor_descripcion = $config['descripcionCentro'] ?? '';

// Si llegamos a esta página con ?msg=ok, mostramos mensaje de éxito
if (isset($_GET['msg']) && $_GET['msg'] === 'ok') {
    $mensaje_config = "Descripción actualizada correctamente.";
}

// FORMULARIO PARA CAMBIAR DESCRIPCIÓN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_descripcion']) && isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'admin') {

    // Vemos que no esté vacío
    if ($valor_descripcion === '') {
        $errores_descripcion[] = "La descripción no puede estar vacía.";
    }

    // Vemos que no sea demasiado largo
    if (strlen($valor_descripcion) > 5000) {
        $errores_descripcion[] = "La descripción es demasiado larga (máximo 5000 caracteres).";
    }

    // Si no hay errores, guardamos la nueva descripción
    if (empty($errores_descripcion)) {
        try {
            // Convertimos caracteres especiales para evitar problemas de seguridad
            $descripcion_segura = htmlspecialchars($valor_descripcion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            // Actualizamos en la base de datos (clave = 'descripcionCentro')
            $conn->prepare("UPDATE config SET valor = ? WHERE clave = 'descripcionCentro'")->execute([$descripcion_segura]);

            // Redirigimos para evitar reenvío de formulario y mostrar mensaje
            header("Location: " . $_SERVER['REQUEST_URI'] . "?msg=ok");
            exit();

        } catch (PDOException $e) {
            // Si ocurre un error en la BD, lo añadimos a la lista de errores
            $errores_descripcion[] = "Error al guardar la descripción: " . $e->getMessage();
        }
    }
}
?>



<!-- MENSAJE DE ÉXITO -->
<?php if (!empty($mensaje_config)): ?>
    <p style="color: green; text-align: center; margin-bottom: 1rem;">
        <?= htmlspecialchars($mensaje_config) ?>
    </p>
<?php endif; ?>


<!-- DESCRIPCIÓN DEL CENTRO -->
<section class="Descripción">
    <?= $config['descripcionCentro'] ?? '<p>Descripción no disponible.</p>'; ?>
</section>

<!-- FORMULARIO SOLO PARA ADMINISTRADORES -->
<?php if (isset($_SESSION['usuario']) && $_SESSION['usuario']['rol'] === 'admin'): ?>

<!-- Botón para mostrar/ocultar el formulario -->
<button id="btnToggleDescForm" type="button" style="background:#8a1719; color:#fff; border:none; padding:10px 20px; cursor:pointer; border-radius:5px; margin:20px auto; display:block; max-width:600px;">
    Editar descripción
</button>

<!-- Formulario oculto por defecto -->
<section id="formDescripcion" style="display:none; max-width:600px; margin: 0 auto 30px; padding: 20px; border: 1px solid #8a1719; border-radius: 8px;">
    
    <!-- Mostrar errores si existen -->
    <?php if (!empty($errores_descripcion)): ?>
        <div class="errores" style="color: red; margin-bottom: 1rem;">
            <ul>
                <?php foreach ($errores_descripcion as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Formulario para editar la descripción -->
    <form method="post" novalidate onsubmit="return confirm('¿Seguro que deseas guardar la descripción?');">
        <label for="descripcionCentro">Descripción del centro:</label><br>
        <textarea name="descripcionCentro" id="descripcionCentro" rows="8" style="width:100%; padding:8px; margin-top:5px;" placeholder="Introduce la descripción del centro"><?= htmlspecialchars($valor_descripcion) ?></textarea>
        <br><br>
        <button type="submit" name="guardar_descripcion" style="background:#8a1719; color:#fff; border:none; padding:10px 20px; cursor:pointer; border-radius:5px; font-weight:600;">
            Guardar descripción
        </button>
    </form>
</section>

<!-- JavaScript para mostrar/ocultar el formulario -->
<script>
document.getElementById('btnToggleDescForm').addEventListener('click', function() {
    const form = document.getElementById('formDescripcion');
    if (form.style.display === 'none' || form.style.display === '') {
        form.style.display = 'block';
        this.textContent = 'Ocultar formulario de descripción';
    } else {
        form.style.display = 'none';
        this.textContent = 'Editar descripción';
    }
});
</script>

<?php endif; ?>


<!-- IMAGEN DE LA FACULTAD -->
<section class="Imagen">
    <img src="img/etsiit.jpg" alt="Facultad de ingenierías informática y de telecomunicación" >
</section>


<!-- ENLACES DE INTERÉS -->
<section class="Enlaces">
    <h2>Enlaces de interés</h2>

    <!-- Desafío tecnológico -->
    <a href="https://etsiit.ugr.es/la-escuela/actividades/desafio-tecnologico">
        <img src="https://etsiit.ugr.es/sites/centros/etsiit/public/styles/home_destacado_1dpr_896/public/imagenes/landing/2020-07/marilia-castelli-l74VaCZon7I-unsplash.webp?itok=e6_2uGxZ"
            alt="desafio-tecnologico">
        <p>Desafío Tecnológico</p>
    </a>

    <!-- Charlas y Talleres -->
    <a href="https://etsiit.ugr.es/la-escuela/noticias/charla">
        <img src="https://etsiit.ugr.es/sites/centros/etsiit/public/styles/home_destacado_1dpr_896/public/imagenes/landing/2020-07/onlineprinters-s9e3Syb1NU4-unsplash.webp?itok=e5DKP6_3"
            alt="Charlas y Talleres">
        <p>Charlas y Talleres</p>
    </a>

    <!-- Olimpiada Informática -->
    <a href="https://etsiit.ugr.es/la-escuela/actividades/olimpiadainformatica">
        <img src="https://etsiit.ugr.es/sites/centros/etsiit/public/styles/home_destacado_1dpr_896/public/imagenes/landing/2025-01/durantelaprueba.webp?itok=VgJ_44bR"
            alt="Olimpiada Informática">
        <p>Olimpiada Informática</p>
    </a>
</section>
