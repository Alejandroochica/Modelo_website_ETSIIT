<?php
    // Función para validar la letra del DNI
    function validarLetraDNI($dni) {
        $letra = strtoupper(substr($dni, -1));      // Coge la última letra
        $numeros = substr($dni, 0, -1);             // Coge los 8 números

        if (!is_numeric($numeros)) return false;    // Si no son números, no es válido

        $letras = "TRWAGMYFPDXBNJZSQVHLCKE";         // Tabla de letras válidas
        $letra_correcta = $letras[$numeros % 23];   // Calcula la letra que debería tener

        return $letra === $letra_correcta;          // Compara con la del usuario
    }

    // Array para guardar los errores del formulario
    $errores = [];

    // Validación del nombre
    if (empty($_POST['nombre'])) {
        $errores['nombre'] = "El nombre es obligatorio";
    }

    // Validación de los apellidos
    if (empty($_POST['apellidos'])){
        $errores['apellidos'] = "Los apellidos son obligatorios";
    }

    // Validación del DNI
    if (empty($_POST['dni'])) {
        $errores['dni'] = "El dni es obligatorio";
    } else {
        // Comprobamos el formato con una expresión regular
        if (!preg_match('/^\d{8}[A-Z]$/', $_POST['dni'])) {
            $errores['dni'] = "El formato del DNI no es válido";
        } 
        // Si el formato es correcto, validamos la letra
        elseif (!validarLetraDNI($_POST['dni'])) {
            $errores['dni'] = "La letra del DNI no es válida";
        }
    }

    // Validación del email
    if (empty($_POST['email'])) {
        $errores['email'] = "El email es obligatorio";
    } 
    elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = "El email no es válido";
    }

    // Validación de la clave
    if (empty($_POST['clave'])) {
        $errores['clave'] = "La clave es obligatoria";
    }
    // Comprobamos que tenga al menos 4 caracteres alfanuméricos
    if (!preg_match('/^[a-zA-Z0-9]{4,}$/', $_POST['clave'])) {
        $errores['clave'] = "La clave debe contener al menos 4 caracteres alfanuméricos.";
    }

    // Confirmación de la clave
    if (empty($_POST['clave2'])) {
        $errores['clave2'] = "Clave de confirmación obligatoria";
    }
    elseif ($_POST['clave'] !== $_POST['clave2']) {
        $errores['clave2'] = "Las claves no coinciden";
    }
?>
