<?php
session_start();
require_once 'conexion.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión']);
    exit;
}

// Verificar método POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener datos
$id_usuario = $_SESSION['usuario_id'];
$id_referencia = isset($_POST['id_referencia']) ? intval($_POST['id_referencia']) : 0;
$tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';
$accion = isset($_POST['accion']) ? $_POST['accion'] : ''; // 'add' o 'remove'

// Validar datos
if ($id_referencia <= 0 || !in_array($tipo, ['pelicula', 'musica']) || !in_array($accion, ['add', 'remove'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

// Verificar que la película/música existe
$tabla = ($tipo === 'pelicula') ? 'peliculas' : 'musica';
$sql_verificar = "SELECT id FROM $tabla WHERE id = ?";
$stmt_verificar = $conn->prepare($sql_verificar);
$stmt_verificar->bind_param("i", $id_referencia);
$stmt_verificar->execute();
$resultado_verificar = $stmt_verificar->get_result();

if ($resultado_verificar->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Contenido no encontrado']);
    $stmt_verificar->close();
    $conn->close();
    exit;
}
$stmt_verificar->close();

// Procesar según acción
if ($accion === 'add') {
    // Verificar si ya existe el like
    $sql_check = "SELECT id FROM likes WHERE id_usuario = ? AND tipo = ? AND id_referencia = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("isi", $id_usuario, $tipo, $id_referencia);
    $stmt_check->execute();
    $resultado_check = $stmt_check->get_result();
    
    if ($resultado_check->num_rows > 0) {
        // Ya existe el like
        echo json_encode(['success' => true, 'message' => 'Ya está en favoritos', 'liked' => true]);
        $stmt_check->close();
        $conn->close();
        exit;
    }
    $stmt_check->close();
    
    // Agregar like
    $sql_insert = "INSERT INTO likes (id_usuario, tipo, id_referencia) VALUES (?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("isi", $id_usuario, $tipo, $id_referencia);
    
    if ($stmt_insert->execute()) {
        echo json_encode(['success' => true, 'message' => 'Agregado a favoritos', 'liked' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al agregar a favoritos']);
    }
    $stmt_insert->close();
    
} elseif ($accion === 'remove') {
    // Quitar like
    $sql_delete = "DELETE FROM likes WHERE id_usuario = ? AND tipo = ? AND id_referencia = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("isi", $id_usuario, $tipo, $id_referencia);
    
    if ($stmt_delete->execute()) {
        echo json_encode(['success' => true, 'message' => 'Quitado de favoritos', 'liked' => false]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al quitar de favoritos']);
    }
    $stmt_delete->close();
}

$conn->close();
?>