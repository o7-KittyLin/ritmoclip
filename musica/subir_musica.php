<?php
session_start();

require_once '../conexion.php';
require_once '../cloudinary_config.php'; // Aquí deben estar subirACloudinary y validarImagen()

function redirigir($tipo, $mensaje) {
    $param = $tipo === 'error' ? 'error' : 'success';
    header("Location: ../registro.php?$param=" . urlencode($mensaje));
    exit;
}

// Solo admin
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    redirigir('error', 'No tienes permisos para realizar esta acción.');
}

// Verificar método
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirigir('error', 'Acceso inválido al formulario.');
}

// Validar campos principales
if (!isset($_POST['titulo']) || empty($_POST['titulo'])) {
    redirigir('error', 'Debes llenar al menos una canción.');
}

// Arrays principales
$titulos       = $_POST['titulo'];
$generos       = $_POST['genero'];
$artistas      = $_POST['artista'];
$descripciones = $_POST['descripcion'];
$videos_url    = $_POST['video_url'];

// Imágenes
if (!isset($_FILES['imagen']) || !isset($_FILES['imagen']['tmp_name'])) {
    redirigir('error', 'Debes adjuntar al menos una imagen.');
}

$img_tmp  = $_FILES['imagen']['tmp_name'];
$img_name = $_FILES['imagen']['name'];
$img_err  = $_FILES['imagen']['error'];
$img_type = $_FILES['imagen']['type'];
$img_size = $_FILES['imagen']['size'];

$cantidad = count($titulos);

// Validar consistencia de arrays
if (
    count($generos)       !== $cantidad ||
    count($artistas)      !== $cantidad ||
    count($descripciones) !== $cantidad ||
    count($videos_url)    !== $cantidad
) {
    redirigir('error', 'Datos incompletos en el formulario de música.');
}

$exitosos = 0;
$fallidos = 0;
$errores  = [];

// Procesar cada canción
for ($i = 0; $i < $cantidad; $i++) {

    $titulo      = trim($titulos[$i]);
    $genero      = trim($generos[$i]);
    $artista     = trim($artistas[$i]);
    $descripcion = trim($descripciones[$i]);
    $video_url   = trim($videos_url[$i]);

    // Validar título
    if ($titulo === '') {
        $fallidos++;
        $errores[] = "Canción #" . ($i + 1) . ": título vacío.";
        continue;
    }

    // Validar entrada de imagen
    if (!isset($img_err[$i]) || $img_err[$i] !== UPLOAD_ERR_OK) {
        $fallidos++;
        $errores[] = "$titulo: error al subir la imagen.";
        continue;
    }

    // Armar estructura de archivo para validación (como en el código que sí funciona)
    $archivo_imagen = [
        'tmp_name' => $img_tmp[$i],
        'name'     => $img_name[$i],
        'type'     => $img_type[$i],
        'size'     => $img_size[$i],
        'error'    => $img_err[$i]
    ];

    // Usar validarImagen si existe (misma lógica que tu otro archivo)
    if (function_exists('validarImagen')) {
        $validacion = validarImagen($archivo_imagen);
        if (!$validacion['valido']) {
            $fallidos++;
            $errores[] = "$titulo: " . $validacion['error'];
            continue;
        }
    } else {
        // Validación simple de tamaño como respaldo (5MB)
        if ($img_size[$i] > 5 * 1024 * 1024) {
            $fallidos++;
            $errores[] = "$titulo: la imagen supera el tamaño máximo permitido.";
            continue;
        }
    }

    // SUBIR A CLOUDINARY usando tu helper (no Uploader::upload)
    if (function_exists('subirACloudinary')) {
        $imagen_url = subirACloudinary($img_tmp[$i], $img_name[$i], 'musica');
    } else {
        $fallidos++;
        $errores[] = "$titulo: la función subirACloudinary no está definida.";
        continue;
    }

    if (!$imagen_url) {
        $fallidos++;
        $errores[] = "$titulo: error al subir la imagen al servidor.";
        continue;
    }

    // Insertar en BD
    $sql = "INSERT INTO musica (titulo, genero, artista, descripcion, imagen_url, video_url, fecha_subida)
            VALUES (?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $fallidos++;
        $errores[] = "$titulo: error al preparar la consulta.";
        continue;
    }

    $stmt->bind_param("ssssss", $titulo, $genero, $artista, $descripcion, $imagen_url, $video_url);

    if ($stmt->execute()) {
        $exitosos++;
    } else {
        $fallidos++;
        $errores[] = "$titulo: error al guardar en la base de datos.";
    }

    $stmt->close();
}

$conn->close();

// Mensajes finales
if ($exitosos > 0 && $fallidos === 0) {
    $msg = "✅ " . ($exitosos === 1
            ? "Canción registrada exitosamente."
            : "$exitosos canciones registradas exitosamente.");
    redirigir('success', $msg);

} elseif ($exitosos > 0 && $fallidos > 0) {
    $msg = "⚠️ $exitosos registradas, $fallidos con errores.";
    if (!empty($errores)) {
        $msg .= " Ej: " . implode(" | ", array_slice($errores, 0, 3));
    }
    redirigir('error', $msg);

} else {
    $msg = "❌ No se pudo registrar ninguna canción.";
    if (!empty($errores)) {
        $msg .= " Ej: " . implode(" | ", array_slice($errores, 0, 3));
    }
    redirigir('error', $msg);
}
