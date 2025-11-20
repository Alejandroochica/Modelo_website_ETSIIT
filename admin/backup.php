<?php
//Para que no entren desde la url
require_once __DIR__ . '/../includes/solo_admin.php';
include __DIR__ . "/../includes/bbdd.php";


$backup_file = "backup_" . date("d-m-Y_His") . ".sql";

  

$sqlScript = "-- Backup de la base de datos alejandrofrancisco2425\n";
$sqlScript .= "-- Generado el " . date("d/m/Y H:i:s") . "\n\n";
$sqlScript .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

$tablas = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

foreach ($tablas as $tabla) {
    // DROP TABLE
    $sqlScript .= "DROP TABLE IF EXISTS `$tabla`;\n";

    // CREATE TABLE
    $createStmt = $conn->query("SHOW CREATE TABLE `$tabla`")->fetch(PDO::FETCH_ASSOC);
    $sqlScript .= $createStmt['Create Table'] . ";\n\n";

    // INSERT DATA
    $filas = $conn->query("SELECT * FROM `$tabla`")->fetchAll(PDO::FETCH_NUM);
    foreach ($filas as $fila) {
        $salida = array_map(fn($v) => isset($v) ? $conn->quote($v) : 'NULL', $fila);
        $sqlScript .= "INSERT INTO `$tabla` VALUES(" . implode(", ", $salida) . ");\n";
    }
    $sqlScript .= "\n";
}

$sqlScript .= "SET FOREIGN_KEY_CHECKS=1;\n";

//Para mandar a descargar la copia de seguridad generada
header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . $backup_file . '"');
header('Content-Length: ' . strlen($sqlScript));
header('Pragma: no-cache');
header('Expires: 0'); 

echo $sqlScript;

exit;
?>
