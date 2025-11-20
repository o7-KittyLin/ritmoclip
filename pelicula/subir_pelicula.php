<?php
session_start();

require_once '../conexion.php';
require_once '../cloudinary_config.php';

function redirigir($tipo, $mensaje) {
    $param = $tipo === 'error' ? 'error' : 'success';
    header("Location: ../registro.php?$param=" . urlencode($mensaje));
    exit;
}

// Solo admin
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    redirigir('error', 'No tienes permisos para realizar esta acción.');
}

// Método
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirigir('error', 'Acceso inválido al formulario.');
}

// Validar campos principales
if (!isset($_POST['titulo']) || empty($_POST['titulo'])) {
    redirigir('error', 'Debes llenar al menos una película.');
}

// Arrays
$titulos       = $_POST['titulo'];
$categorias    = $_POST['categoria'];
$directores    = $_POST['director'];
$descripciones = $_POST['descripcion'];
$videos_url    = $_POST['video_url'];
$ratings       = $_POST['rating_promedio'] ?? [];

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

// Validar consistencia
if (
    count($categorias)    !== $cantidad ||
    count($directores)    !== $cantidad ||
    count($descripciones) !== $cantidad ||
    count($videos_url)    !== $cantidad
) {
    redirigir('error', 'Datos incompletos en el formulario de películas.');
}

$exitosos = 0;
$fallidos = 0;
$errores  = [];

// Procesar cada película
for ($i = 0; $i < $cantidad; $i++) {

    $titulo      = trim($titulos[$i]);
    $categoria   = trim($categorias[$i]);
    $director    = trim($directores[$i]);
    $descripcion = trim($descripciones[$i]);
    $video_url   = trim($videos_url[$i]);
    $rating      = isset($ratings[$i]) ? (int)$ratings[$i] : 0;

    if ($titulo === '') {
        $fallidos++;
        $errores[] = "Película #" . ($i + 1) . ": título vacío.";
        continue;
    }

    // Validar imagen
    if (!isset($img_err[$i]) || $img_err[$i] !== UPLOAD_ERR_OK) {
        $fallidos++;
        $errores[] = "$titulo: error al subir la imagen.";
        continue;
    }

    // Validar con helper (si existe) o validacion basica de tamano
    $archivo_imagen = [
        'tmp_name' => $img_tmp[$i],
        'name'     => $img_name[$i],
        'type'     => $img_type[$i],
        'size'     => $img_size[$i],
        'error'    => $img_err[$i]
    ];

    if (function_exists('validarImagen')) {
        $validacion = validarImagen($archivo_imagen);
        if (!$validacion['valido']) {
            $fallidos++;
            $errores[] = "$titulo: " . $validacion['error'];
            continue;
        }
    } else {
        if ($img_size[$i] > 5 * 1024 * 1024) { // 5MB
            $fallidos++;
            $errores[] = "$titulo: la imagen supera el tamano maximo permitido.";
            continue;
        }
    }

    // Subir a Cloudinary usando helper sin Composer
    $imagen_url = function_exists('subirACloudinary')
        ? subirACloudinary($img_tmp[$i], $img_name[$i], 'peliculas')
        : false;

    if (!$imagen_url) {
        $fallidos++;
        $errores[] = "$titulo: error al subir la imagen al servidor.";
        continue;
    }

    // Insertar en BD
    // Si NO tienes columna rating, quita `rating` del INSERT y del bind_param
    $sql = "INSERT INTO peliculas (titulo, categoria, director, descripcion, imagen_url, video_url, rating_promedio, fecha_subida)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $fallidos++;
        $errores[] = "$titulo: error al preparar la consulta.";
        continue;
    }

    $stmt->bind_param("ssssssi", $titulo, $categoria, $director, $descripcion, $imagen_url, $video_url, $rating);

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
            ? "Película registrada exitosamente."
            : "$exitosos películas registradas exitosamente.");
    redirigir('success', $msg);
} elseif ($exitosos > 0 && $fallidos > 0) {
    $msg = "⚠️ $exitosos registradas, $fallidos con errores.";
    if (!empty($errores)) {
        $msg .= " Ej: " . implode(" | ", array_slice($errores, 0, 3));
    }
    redirigir('error', $msg);
} else {
    $msg = "❌ No se pudo registrar ninguna película.";
    if (!empty($errores)) {
        $msg .= " Ej: " . implode(" | ", array_slice($errores, 0, 3));
    }
    redirigir('error', $msg);
}
