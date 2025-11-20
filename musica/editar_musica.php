<?php
session_start();
require_once '../conexion.php';

// Solo admin
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../registro.php?error=" . urlencode("No tienes permisos para editar música."));
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: ../registro.php?error=" . urlencode("Canción no válida."));
    exit;
}

// Obtener datos
$stmt = $conn->prepare("SELECT * FROM musica WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$mus = $result->fetch_assoc();
$stmt->close();

if (!$mus) {
    header("Location: ../registro.php?error=" . urlencode("Canción no encontrada."));
    exit;
}


// Si viene POST, actualizar o eliminar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'actualizar';

    if ($accion === 'eliminar') {
        $stmt = $conn->prepare("DELETE FROM musica WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        header("Location: ver_musica.php?success=" . urlencode("Cancion eliminada correctamente."));
        exit;
    }

    $titulo      = trim($_POST['titulo']);
    $genero      = trim($_POST['genero']);
    $artista     = trim($_POST['artista']);
    $descripcion = trim($_POST['descripcion']);
    $video_url   = trim($_POST['video_url']);

    if ($titulo === '') {
        $msg = "El titulo es obligatorio.";
        header("Location: editar_musica.php?id=$id&error=" . urlencode($msg));
        exit;
    }

    $sql = "UPDATE musica\n            SET titulo = ?, genero = ?, artista = ?, descripcion = ?, video_url = ?\n            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssi", $titulo, $genero, $artista, $descripcion, $video_url, $id);
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: ver_musica.php?success=" . urlencode("Cancion actualizada correctamente."));
        exit;
    } else {
        $stmt->close();
        $conn->close();
        header("Location: editar_musica.php?id=$id&error=" . urlencode("Error al actualizar la cancion."));
        exit;
    }
}

$conn->close();

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Musica</title>
  <link rel="stylesheet" href="../registro.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
  <div class="pagina">
    <header class="titulo-principal">
      <h1>Editar Canción</h1>
    </header>

    <section class="registro-container">
      <?php if (isset($_GET['error'])): ?>
        <div class="alerta-error" style="display:flex;">
          <i class="fas fa-exclamation-circle"></i>
          <span><?php echo htmlspecialchars($_GET['error']); ?></span>
        </div>
      <?php endif; ?>

      <div class="registro-box visible">
        <form method="POST">
          <input type="hidden" name="accion" value="actualizar">
          <input type="text" name="titulo" value="<?php echo htmlspecialchars($mus['titulo']); ?>" required>
          <input type="text" name="genero" value="<?php echo htmlspecialchars($mus['genero']); ?>">
          <input type="text" name="artista" value="<?php echo htmlspecialchars($mus['artista']); ?>">
          <textarea name="descripcion" rows="4"><?php echo htmlspecialchars($mus['descripcion']); ?></textarea>
          <input type="url" name="video_url" value="<?php echo htmlspecialchars($mus['video_url']); ?>">

          <button type="submit" class="btn-enviar">Guardar cambios</button>
        </form>

        <form method="POST" onsubmit="return confirmarEliminacion();" style="margin-top:12px;">
          <input type="hidden" name="accion" value="eliminar">
          <button type="submit" class="btn-agregar" style="background:#c0392b; display:inline-flex; align-items:center; gap:8px;">
            <i class="fas fa-trash"></i> Eliminar cancion
          </button>
        </form>
      </div>
    </section>
  </div>
  <script>
    function confirmarEliminacion() {
      return confirm('¿Seguro que quieres eliminar esta cancion?');
    }
  </script>
</body>
</html>


