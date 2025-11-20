<?php
//Cargamos la base de datos
require_once __DIR__ . '/bbdd.php';


//Función para guardar los logs en la base de datos
function registrar_log($descripcion) {
    global $conn;

    try {
        $stmt = $conn->prepare("INSERT INTO log_sistema (descripcion) VALUES (?)");
        $stmt->execute([$descripcion]);
    } catch (PDOException $e) {
        error_log("Error al registrar log: " . $e->getMessage());
    }
}
