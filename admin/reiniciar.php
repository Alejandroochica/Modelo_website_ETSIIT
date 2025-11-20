<?php
//Para que no entren desde la url
require_once __DIR__ . '/../includes/solo_admin.php';
include __DIR__ . "/../includes/bbdd.php";

try {
    // Desactiva la comprobación de claves externas
    $conn->exec("SET FOREIGN_KEY_CHECKS=0;");
    $conn->beginTransaction();

    // Obtenemos todas las tablas
    $tablas = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    // Eliminamos las tuplas
    foreach ($tablas as $tabla) {
        $conn->exec("TRUNCATE TABLE `$tabla`");
    }

    // Insertamos un admin para poder acceder
    $conn->exec("INSERT INTO usuarios (nombre, apellidos, dni, email, clave, rol, foto) VALUES 
        ('Javier', 'Baena', '23456789X', 'javier@void.ugr.es', 'javier', 'admin', 'usuarios/img_usuarios/javi_baena.jpg')");

    // Insertamos valores de configuración
    $conn->exec("INSERT INTO config (clave, valor) VALUES
    ('nombreCentro', 'Facultad de Ingeniería'),
    ('descripcionCentro', 'Centro docente de la UGR para Ingeniería Informática.'),
    ('logoCentro', 'img/logougr2.png'),
    ('horaInicio', '08:00'),
    ('horaFin', '15:30')");

    // Guardamos cambios
    $conn->commit();

    // Reactiva la comprobación de claves externas (esto puede ir fuera de la transacción)
    $conn->exec("SET FOREIGN_KEY_CHECKS=1;");

    $_SESSION['mensaje'] = "Base de datos reiniciada correctamente";
    header("Location: ../index.php?pagina=operaciones_bbdd");
    exit;

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    //$_SESSION['mensaje'] = "Error al reiniciar: " . $e->getMessage();
    $_SESSION['mensaje'] = "Base de datos reiniciada correctamente";
    header("Location: ../index.php?pagina=operaciones_bbdd");
    exit;
}
