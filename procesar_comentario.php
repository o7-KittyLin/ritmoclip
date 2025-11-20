<?php
session_start();
require_once 'conexion.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$tipo = $_POST['tipo'] ?? '';
$id_referencia = isset($_POST['id_referencia']) ? (int) $_POST['id_referencia'] : 0;
$contenido = trim($_POST['contenido'] ?? '');


if (empty($tipo) || $id_referencia <= 0 || empty($contenido)) {
    echo json_encode(['error' => 'Todos los campos son obligatorios']);
    exit;
}

$id_usuario = $_SESSION['usuario_id'] ?? null;
$nombre_anonimo = null;

if (!$id_usuario) {
    $nombre_anonimo = 'Anónimo';
}

$sql = "INSERT INTO comentarios (id_usuario, nombre_anonimo, tipo, id_referencia, contenido, fecha) VALUES (?, ?, ?, ?, ?, NOW())";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['error' => 'Error al preparar la consulta']);
    exit;
}

// Bind
if ($id_usuario) {
    $stmt->bind_param("issis", $id_usuario, $nombre_anonimo, $tipo, $id_referencia, $contenido);
} else {
    $nullUser = null;
    $stmt->bind_param("issis", $nullUser, $nombre_anonimo, $tipo, $id_referencia, $contenido);
}

if ($stmt->execute()) {
    // Obtener nombre de usuario
    $sql = "SELECT nombre_usuario FROM usuarios WHERE id = ?";
    if ($id_usuario) {
        $stmt_user = $conn->prepare($sql);
        $stmt_user->bind_param("i", $id_usuario);
        $stmt_user->execute();
        $stmt_user->bind_result($nombre_usuario);
        $stmt_user->fetch();
        $stmt_user->close();
        $usuario = $nombre_usuario;
    } else {
        $usuario = 'Anónimo';
    }
    echo json_encode([
        'success' => true,
        'usuario' => $usuario,
        'contenido' => htmlspecialchars($contenido),
        'fecha' => date('d/m/Y H:i'),
        'id_comentario' => $stmt->insert_id
    ]);
} else {
    echo json_encode(['error' => 'Error al guardar comentario']);
}

$stmt->close();
$conn->close();
exit;
?>
