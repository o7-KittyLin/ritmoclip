<?php
session_start();
require_once '../conexion.php'; // Busca en la carpeta padre

// Verificar método POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

// Recibir y validar datos
$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
$contrasena = isset($_POST['contrasena']) ? $_POST['contrasena'] : '';

// Validación básica
if (empty($correo) || empty($contrasena)) {
    header("Location: login.php?error=" . urlencode('Por favor completa todos los campos'));
    exit;
}

// Validar formato de correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    header("Location: login.php?error=" . urlencode('Formato de correo inválido'));
    exit;
}

// Preparar consulta SQL
$sql = "SELECT id, nombre_usuario, correo, contrasena, rol FROM usuarios WHERE correo = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log("Error al preparar consulta: " . $conn->error);
    header("Location: login.php?error=" . urlencode('Error del servidor. Intenta más tarde'));
    exit;
}

$stmt->bind_param("s", $correo);
$stmt->execute();

// Obtener resultado
$usuario = null;
if (method_exists($stmt, 'get_result')) {
    // Método moderno (requiere mysqlnd)
    $resultado = $stmt->get_result();
    $usuario = $resultado->fetch_assoc();
} else {
    // Método alternativo compatible
    $stmt->bind_result($id, $nombre_usuario, $correo_db, $contrasena_hash, $rol);
    if ($stmt->fetch()) {
        $usuario = [
            'id' => $id,
            'nombre_usuario' => $nombre_usuario,
            'correo' => $correo_db,
            'contrasena' => $contrasena_hash,
            'rol' => $rol
        ];
    }
}

// Verificar si el usuario existe
if (!$usuario) {
    $stmt->close();
    $conn->close();
    header("Location: login.php?error=" . urlencode('Usuario no registrado'));
    exit;
}

// Verificar la contraseña
$hashGuardado = $usuario['contrasena'];
$login_valido = false;

// 1. Contraseña con password_hash (bcrypt/argon) - RECOMENDADO
if (password_verify($contrasena, $hashGuardado)) {
    $login_valido = true;
}
// 2. Contraseña con MD5 (solo por compatibilidad - NO RECOMENDADO)
elseif (strlen($hashGuardado) === 32 && md5($contrasena) === $hashGuardado) {
    $login_valido = true;
    // Actualizar a password_hash automáticamente
    actualizarHash($conn, $usuario['id'], $contrasena);
}
// 3. Texto plano (solo por compatibilidad - MUY INSEGURO)
elseif ($contrasena === $hashGuardado) {
    $login_valido = true;
    // Actualizar a password_hash automáticamente
    actualizarHash($conn, $usuario['id'], $contrasena);
}

// Si la contraseña es incorrecta
if (!$login_valido) {
    $stmt->close();
    $conn->close();
    header("Location: login.php?error=" . urlencode('Contraseña incorrecta'));
    exit;
}

// ✅ LOGIN EXITOSO
// Regenerar ID de sesión por seguridad
session_regenerate_id(true);

// Guardar datos en sesión
$_SESSION['usuario_id'] = $usuario['id'];
$_SESSION['usuario'] = $usuario['nombre_usuario'];
$_SESSION['correo'] = $usuario['correo'];
$_SESSION['rol'] = $usuario['rol'];

// Cerrar conexión
$stmt->close();
$conn->close();

// Redirigir según rol
if ($usuario['rol'] === 'admin') {
    header("Location: ../panel_admin.php");
} else {
    header("Location: ../panel_usuario.php");
}
exit;

/**
 * Función para actualizar contraseñas inseguras a password_hash
 */
function actualizarHash($conn, $usuario_id, $contrasena) {
    $nuevoHash = password_hash($contrasena, PASSWORD_DEFAULT);
    $sql = "UPDATE usuarios SET contrasena = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("si", $nuevoHash, $usuario_id);
        $stmt->execute();
        $stmt->close();
        error_log("Contraseña actualizada a hash seguro para usuario ID: " . $usuario_id);
    }
}
?>