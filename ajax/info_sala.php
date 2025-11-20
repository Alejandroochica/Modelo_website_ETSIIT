<?php
// Incluye la conexión a la base de datos
include __DIR__ . '/../includes/bbdd.php';

// Obtiene el parámetro 'id' de la URL, si no existe, usa 0
$id = $_GET['id'] ?? 0;

// Prepara la consulta para obtener datos de la sala según el id recibido
$stmt = $conn->prepare("SELECT nombre, ubicacion, puestos, descripcion FROM salas WHERE id = ?");
$stmt->execute([$id]);

// Guarda el resultado de la consulta en un array asociativo
$sala = $stmt->fetch(PDO::FETCH_ASSOC);

// Si la sala existe, muestra sus datos formateados, si no, avisa que no se encontró
if ($sala) {
    echo "<strong>{$sala['nombre']}</strong><br>";
    echo "Ubicación: {$sala['ubicacion']}<br>";
    echo "Puestos: {$sala['puestos']}<br>";
    // La descripción se muestra con saltos de línea y caracteres especiales convertidos para evitar problemas de seguridad
    echo "Descripción: " . nl2br(htmlspecialchars($sala['descripcion']));
} else {
    echo "Sala no encontrada.";
}
