<?php
session_start();
require_once 'conexion.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'error' => 'No estás logueado']);
    exit;
}

// Verificar que se recibió el ID del comentario
if (!isset($_POST['id_comentario'])) {
    echo json_encode(['success' => false, 'error' => 'No se proporcionó ID de comentario']);
    exit;
}

$idComentario = intval($_POST['id_comentario']);
$idUsuario = $_SESSION['usuario_id'];

// Verificar que el comentario pertenece al usuario
$stmt = $conn->prepare("SELECT id_usuario FROM comentarios WHERE id = ?");
$stmt->bind_param("i", $idComentario);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Comentario no encontrado']);
    exit;
}

$comentario = $result->fetch_assoc();
if ($comentario['id_usuario'] != $idUsuario) {
    echo json_encode(['success' => false, 'error' => 'No tienes permiso para borrar este comentario']);
    exit;
}

// Borrar el comentario
$stmt = $conn->prepare("DELETE FROM comentarios WHERE id = ?");
$stmt->bind_param("i", $idComentario);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Error al borrar el comentario']);
}

$stmt->close();
$conn->close();
?>
