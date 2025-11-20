<?php
function validarLetraDNI($dni) {
    $letra = strtoupper(substr($dni, -1));
    $numeros = substr($dni, 0, -1);

    if (!is_numeric($numeros)) return false;

    $letras = "TRWAGMYFPDXBNJZSQVHLCKE";
    $letra_correcta = $letras[$numeros % 23];

    return $letra === $letra_correcta;
}

function validar_creacion(array &$valores, array &$errores, PDO $conexion) {
    // Validar nombre
    if (empty($valores['nombre'])) {
        $errores['nombre'] = "El nombre es obligatorio";
    }

    // Validar apellidos
    if (empty($valores['apellidos'])) {
        $errores['apellidos'] = "Los apellidos son obligatorios";
    }

    // Validar DNI
    if (empty($valores['dni'])) {
        $errores['dni'] = "El DNI es obligatorio";
    } elseif (!preg_match('/^\d{8}[A-Z]$/', $valores['dni'])) {
        $errores['dni'] = "El formato del DNI no es válido";
    } elseif (!validarLetraDNI($valores['dni'])) {
        $errores['dni'] = "La letra del DNI no es válida";
    } else {
        // Comprobar si ya existe el DNI en la BD
        $consulta = $conexion->prepare("SELECT COUNT(*) FROM usuarios WHERE dni = ?");
        $consulta->execute([$valores['dni']]);
        if ($consulta->fetchColumn() > 0) {
            $errores['dni'] = "Ya existe un usuario con ese DNI";
        }
    }

    // Validar email
    if (empty($valores['email'])) {
        $errores['email'] = "El email es obligatorio";
    } elseif (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = "El email no es válido";
    } else {
        // Comprobar si ya existe ese email
        $consulta = $conexion->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ?");
        $consulta->execute([$valores['email']]);
        if ($consulta->fetchColumn() > 0) {
            $errores['email'] = "Ya existe un usuario con ese email";
        }
    }

    // Validar clave
    if (empty($valores['clave'])) {
        $errores['clave'] = "La clave es obligatoria";
    } elseif (!preg_match('/^[a-zA-Z0-9]{4,}$/', $valores['clave'])) {
        $errores['clave'] = "La clave debe tener al menos 4 caracteres alfanuméricos";
    }

    // Validar rol
    $roles_validos = ['usuario', 'cliente', 'admin'];
    if (!in_array($valores['rol'], $roles_validos)) {
        $errores['rol'] = "Rol no válido";
    }
}
