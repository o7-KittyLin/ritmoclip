<?php
    // Datos de conexión a la base de datos
    include_once 'env.php';

    // Crear conexión
    $conn = new mysqli($host, $usuario, $contrasena, $base_datos);

    // Verificar conexión
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }

    // Establecer charset UTF-8 para evitar problemas con caracteres especiales
    $conn->set_charset("utf8");
?>