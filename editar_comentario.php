<?php
session_start();
require_once 'conexion.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'error' => 'No estás logueado']);
    exit;
}

// Verificar que se envió el ID del comentario y contenido
if (!isset($_POST['id']) || !isset($_POST['contenido'])) {
    echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
    exit;
}

$idComentario = intval($_POST['id']);
$nuevoContenido = trim($_POST['contenido']);
$idUsuario = $_SESSION['usuario_id'];

if ($nuevoContenido === '') {
    echo json_encode(['success' => false, 'error' => 'El contenido no puede estar vacío']);
    exit;
}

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
    echo json_encode(['success' => false, 'error' => 'No tienes permiso para editar este comentario']);
    exit;
}

// Actualizar comentario
$stmt = $conn->prepare("UPDATE comentarios SET contenido = ?, fecha = NOW() WHERE id = ?");
$stmt->bind_param("si", $nuevoContenido, $idComentario);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'contenido' => $nuevoContenido,
        'fecha' => date('Y-m-d H:i:s'),
        'id' => $idComentario
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Error al actualizar el comentario']);
}

$stmt->close();
$conn->close();
?>
