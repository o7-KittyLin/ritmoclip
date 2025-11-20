<?php
/**
 * Configuración de Cloudinary SIN Composer
 * Usa cURL nativo de PHP para subir imágenes
 */

// Credenciales de Cloudinary
include_once 'env.php';
/**
 * Sube una imagen a Cloudinary usando cURL
 * @param string $tmp_file - Ruta temporal del archivo
 * @param string $nombre_archivo - Nombre del archivo
 * @param string $carpeta - Carpeta en Cloudinary (opcional)
 * @return string|false - URL de la imagen o false si falla
 */
function subirACloudinary($tmp_file, $nombre_archivo, $carpeta = 'ritmoclip') {
    // Validar que el archivo existe
    if (!file_exists($tmp_file)) {
        error_log("Cloudinary Error: El archivo no existe - $tmp_file");
        return false;
    }

    // Generar timestamp para la firma
    $timestamp = time();
    
    // Public ID (nombre del archivo sin extensión)
    $public_id = $carpeta . '/' . pathinfo($nombre_archivo, PATHINFO_FILENAME) . '_' . $timestamp;
    
    // Crear la firma (signature) requerida por Cloudinary
    $params_to_sign = [
        'folder' => $carpeta,
        'public_id' => $public_id,
        'timestamp' => $timestamp
    ];
    
    // Ordenar parámetros alfabéticamente
    ksort($params_to_sign);
    
    // Crear string para firma
    $signature_string = '';
    foreach ($params_to_sign as $key => $value) {
        $signature_string .= $key . '=' . $value . '&';
    }
    $signature_string = rtrim($signature_string, '&') . CLOUDINARY_API_SECRET;
    
    // Generar firma SHA1
    $signature = sha1($signature_string);
    
    // URL de la API de Cloudinary
    $url = 'https://api.cloudinary.com/v1_1/' . CLOUDINARY_CLOUD_NAME . '/image/upload';
    
    // Preparar datos para enviar
    $post_data = [
        'file' => new CURLFile($tmp_file),
        'api_key' => CLOUDINARY_API_KEY,
        'timestamp' => $timestamp,
        'signature' => $signature,
        'folder' => $carpeta,
        'public_id' => $public_id
    ];
    
    // Inicializar cURL
    $ch = curl_init();
    
    // Configurar opciones de cURL
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $post_data,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 60
    ]);
    
    // Ejecutar petición
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    // Verificar errores de cURL
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        error_log("Cloudinary cURL Error: $error");
        return false;
    }
    
    curl_close($ch);
    
    // Verificar respuesta
    if ($http_code !== 200) {
        error_log("Cloudinary HTTP Error: $http_code - Response: $response");
        return false;
    }
    
    // Decodificar respuesta JSON
    $result = json_decode($response, true);
    
    if (isset($result['secure_url'])) {
        return $result['secure_url'];
    } else {
        error_log("Cloudinary Error: No se recibió URL - Response: $response");
        return false;
    }
}

/**
 * Validar que el archivo es una imagen válida
 * @param array $file - Archivo de $_FILES
 * @return array - ['valido' => bool, 'error' => string]
 */
function validarImagen($file) {
    $tipos_permitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['valido' => false, 'error' => 'No se seleccionó ninguna imagen'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['valido' => false, 'error' => 'Error al subir la imagen'];
    }
    
    if (!in_array($file['type'], $tipos_permitidos)) {
        return ['valido' => false, 'error' => 'Formato de imagen no permitido. Usa JPG, PNG, GIF o WEBP'];
    }
    
    if ($file['size'] > $max_size) {
        return ['valido' => false, 'error' => 'La imagen es muy grande. Máximo 5MB'];
    }
    
    // Verificar que realmente es una imagen
    $info_imagen = getimagesize($file['tmp_name']);
    if ($info_imagen === false) {
        return ['valido' => false, 'error' => 'El archivo no es una imagen válida'];
    }
    
    return ['valido' => true, 'error' => ''];
}
?>