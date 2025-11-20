<?php 

$errores = [];

// Comprobar que el email no esté vacío y tenga formato válido
if (empty($_POST['email'])) {
    $errores['email'] = "El email es obligatorio";
} elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    $errores['email'] = "El email no es válido";
}

// Validar que la clave no esté vacía
if (empty($_POST['clave'])) {
    $errores['clave'] = "La clave es obligatoria";
}

?>
