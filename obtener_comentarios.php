<?php
require 'conexion.php';

$tipo = $_GET['tipo'] ?? null;
$id   = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$tipo || !$id) {
    echo json_encode(['ok' => false, 'comentarios' => []]);
    exit;
}

$sql = "
    SELECT c.*, u.nombre_usuario
    FROM comentarios c
    LEFT JOIN usuarios u ON c.id_usuario = u.id
    WHERE c.tipo = ? AND c.id_referencia = ?
    ORDER BY c.fecha DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $tipo, $id);
$stmt->execute();
$res = $stmt->get_result();

$comentarios = [];

while ($c = $res->fetch_assoc()) {
    $comentarios[] = [
        'id'          => $c['id'],
        'usuario'     => $c['nombre_usuario'] ?? $c['nombre_anonimo'] ?? 'Anónimo',
        'contenido'   => $c['contenido'],
        'fecha'       => $c['fecha'],
        'id_usuario'  => $c['id_usuario']
    ];
}

echo json_encode(['ok' => true, 'comentarios' => $comentarios]);
