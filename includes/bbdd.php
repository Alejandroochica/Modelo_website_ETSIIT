<?php
$host = 'localhost';
$db = 'alejandrofrancisco2425';
$user = 'alejandrofrancisco2425';      
$pass = '8ZnbiJOnhUsrZ081';          
try {
    $conn = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>
