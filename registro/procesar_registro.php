<?php
session_start();
require_once '../conexion.php'; // Busca en la carpeta padre

// Verificar método POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login/login.php");
    exit;
}

// Recibir y validar datos
$usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
$contrasena = isset($_POST['contrasena']) ? $_POST['contrasena'] : '';
$confirmar_contrasena = isset($_POST['confirmar_contrasena']) ? $_POST['confirmar_contrasena'] : '';

// Validación básica
if (empty($correo) || empty($contrasena) || empty($usuario) || empty($confirmar_contrasena)) {
    header("Location: registro.php?error=" . urlencode('Por favor completa todos los campos'));
    exit;
}

// Validar formato de correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    header("Location: registro.php?error=" . urlencode('Formato de correo inválido'));
    exit;
}

// Verificar que las contraseñas coincidan

if ($contrasena !== $confirmar_contrasena) {
    header("Location: registro.php?error=" . urlencode('Las contraseñas no coinciden'));
    exit;
}

// Verificar si el correo ya está registrado
// Preparar consulta SQL para verificar si el correo ya existe
$sql = "SELECT correo FROM usuarios WHERE correo = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log("Error al preparar consulta: " . $conn->error);
    header("Location: registro.php?error=" . urlencode('Error del servidor. Intenta más tarde'));
    exit;
}

$stmt->bind_param("s", $correo);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // Correo ya registrado
    $stmt->close();
    header("Location: registro.php?error=" . urlencode('El correo ya está en uso'));
    exit;
}
$stmt->close();

// Verificar si el usuario ya está registrado
$sql_user = "SELECT nombre_usuario FROM usuarios WHERE nombre_usuario = ?";
$stmt_user = $conn->prepare($sql_user);

if (!$stmt_user) {
    error_log("Error al preparar consulta de usuario: " . $conn->error);
    header("Location: registro.php?error=" . urlencode('Error del servidor. Intenta más tarde'));
    exit;
}

$stmt_user->bind_param("s", $usuario);
$stmt_user->execute();
$stmt_user->store_result();

if ($stmt_user->num_rows > 0) {
    // Usuario ya registrado
    $stmt_user->close();
    header("Location: registro.php?error=" . urlencode('El nombre de usuario ya está en uso'));
    exit;
}
$stmt_user->close();


// Si pasa todo, insertar usuario
$sql_insert = "INSERT INTO usuarios (nombre_usuario, correo, contrasena) VALUES (?, ?, ?)";
$stmt_insert = $conn->prepare($sql_insert);

if (!$stmt_insert) {
    error_log("Error al preparar inserción: " . $conn->error);
    header("Location: registro.php?error=" . urlencode('Error del servidor. Intenta más tarde'));
    exit;
}

// Hashear contraseña antes de guardar
$hashed_password = password_hash($contrasena, PASSWORD_DEFAULT);

$stmt_insert->bind_param("sss", $usuario, $correo, $hashed_password);
$stmt_insert->execute();
$stmt_insert->close();

// Redirigir al login después de registro exitoso
header("Location: ../login/login.php?success=" . urlencode('Registro completado'));
exit;