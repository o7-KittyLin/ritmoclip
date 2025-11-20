<?php
session_start();
require_once '../conexion.php';

// Solo permitir JSON POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}
// Verificar inicio de sesión
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No has iniciado sesión']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$id_usuario = $_SESSION['usuario_id'];
$id_ref = isset($input['id']) ? intval($input['id']) : 0;
$tipo = isset($input['tipo']) ? trim($input['tipo']) : '';

if ($id_ref <= 0 || !in_array($tipo, ['pelicula', 'musica'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

// Validar que el contenido exista para evitar likes huérfanos
$tabla = $tipo === 'pelicula' ? 'peliculas' : 'musica';
$sql_verificar = "SELECT id FROM $tabla WHERE id = ?";
$stmt_exist = $conn->prepare($sql_verificar);
$stmt_exist->bind_param("i", $id_ref);
$stmt_exist->execute();
$stmt_exist->store_result();
if ($stmt_exist->num_rows === 0) {
    $stmt_exist->close();
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Contenido no encontrado']);
    exit;
}
$stmt_exist->close();

// 1. Verificar si ya existe el like
$sql_check = "SELECT id FROM likes WHERE id_usuario = ? AND tipo = ? AND id_referencia = ?";
$stmt = $conn->prepare($sql_check);
$stmt->bind_param("isi", $id_usuario, $tipo, $id_ref);
$stmt->execute();
$stmt->store_result();

$ya_existe = $stmt->num_rows > 0;
$stmt->close();

if ($ya_existe) {
    // 2. Si existe → eliminar (toggle off)
    $sql_delete = "DELETE FROM likes WHERE id_usuario = ? AND tipo = ? AND id_referencia = ?";
    $stmt_del = $conn->prepare($sql_delete);
    $stmt_del->bind_param("isi", $id_usuario, $tipo, $id_ref);
    $stmt_del->execute();
    $stmt_del->close();

    echo json_encode([
        'success' => true,
        'liked' => false,
        'message' => 'Like eliminado'
    ]);
    exit;
} else {
    // 3. Si no existe → insertar (toggle on)
    $fecha = date('Y-m-d H:i:s');
    $sql_insert = "INSERT INTO likes (id_usuario, tipo, id_referencia, fecha) VALUES (?, ?, ?, ?)";
    $stmt_ins = $conn->prepare($sql_insert);
    $stmt_ins->bind_param("isis", $id_usuario, $tipo, $id_ref, $fecha);
    $stmt_ins->execute();
    $stmt_ins->close();

    echo json_encode([
        'success' => true,
        'liked' => true,
        'message' => 'Like agregado'
    ]);
    exit;
}

?>
