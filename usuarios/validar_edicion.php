<?php
// Valida la letra del DNI
function validarLetraDNI($dni) {
    $letra = strtoupper(substr($dni, -1));       // Último carácter, la letra
    $numeros = substr($dni, 0, -1);              // Números antes de la letra

    if (!is_numeric($numeros)) return false;     // Si no es número, no vale

    $letras = "TRWAGMYFPDXBNJZSQVHLCKE";          // Tabla oficial
    $letra_correcta = $letras[$numeros % 23];     // Letra correcta según cálculo

    return $letra === $letra_correcta;            // Devuelve true si coincide
}

$errores = [];

// Validar nombre (comprobar que está y no está vacío)
if (empty($_POST['nombre']) && isset($_POST['nombre'])) {
    $errores['nombre'] = "El nombre es obligatorio";
}

// Validar apellidos
if (empty($_POST['apellidos']) && isset($_POST['apellidos'])) {
    $errores['apellidos'] = "Los apellidos son obligatorios";
}

// Validar DNI sólo si se ha enviado
if (isset($_POST['dni'])) {
    if (empty($_POST['dni'])) {
        $errores['dni'] = "El dni es obligatorio";
    } else {
        // Comprobar formato con expresión regular
        if (!preg_match('/^\d{8}[A-Z]$/', $_POST['dni'])) {
            $errores['dni'] = "El formato del DNI no es válido";
        } elseif (!validarLetraDNI($_POST['dni'])) {
            $errores['dni'] = "La letra del DNI no es válida";
        }
    }
}

// Validar email (que exista y sea válido)
if (empty($_POST['email']) && isset($_POST['email'])) {
    $errores['email'] = "El email es obligatorio";
} elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    $errores['email'] = "El email no es válido";
}

// Validar clave (que exista y tenga formato correcto)
if (empty($_POST['clave']) && isset($_POST['clave'])) {
    $errores['clave'] = "La clave es obligatoria";
}
if (!preg_match('/^[a-zA-Z0-9]{4,}$/', $_POST['clave']) && isset($_POST['clave'])) {
    $errores['clave'] = "La clave debe contener al menos 4 caracteres alfanuméricos.";
}

// Validar confirmación de clave
if (empty($_POST['clave2']) && isset($_POST['clave2'])) {
    $errores['clave2'] = "Clave de confirmación obligatoria";
}
if (isset($_POST['clave2'])) {
    if ($_POST['clave'] !== $_POST['clave2']) {
        $errores['clave2'] = "Las claves no coinciden";
    }
}
?>
