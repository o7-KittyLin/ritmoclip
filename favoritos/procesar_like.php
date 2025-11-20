<?php
session_start();
require_once '../conexion.php';

header('Content-Type: application/json');

// Verificar inicio de sesión
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No has iniciado sesión']);
    exit;
}

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Recibir datos
$id_ref = isset($_POST['id_referencia']) ? intval($_POST['id_referencia']) : 0;
$tipo = isset($_POST['tipo']) ? trim($_POST['tipo']) : '';
$accion = isset($_POST['accion']) ? trim($_POST['accion']) : '';

if ($id_ref <= 0 || !in_array($tipo, ['pelicula','musica']) || $accion !== 'remove') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

$id_usuario = $_SESSION['usuario_id'];

// Eliminar like
$sql = "DELETE FROM likes WHERE id_usuario = ? AND tipo = ? AND id_referencia = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("isi", $id_usuario, $tipo, $id_ref);
$stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

if ($affected > 0) {
    echo json_encode(['success' => true, 'message' => 'Favorito eliminado']);
} else {
    echo json_encode(['success' => false, 'message' => 'El favorito no existe']);
}
?>
