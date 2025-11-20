<?php
session_start();
require_once '../conexion.php';

// Solo admin
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../registro.php?error=" . urlencode("No tienes permisos para editar peliculas."));
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: ../registro.php?error=" . urlencode("Pelicula no valida."));
    exit;
}

// Obtener datos
$stmt = $conn->prepare("SELECT * FROM peliculas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$peli = $result->fetch_assoc();
$stmt->close();

if (!$peli) {
    header("Location: ../registro.php?error=" . urlencode("Pelicula no encontrada."));
    exit;
}

// Si viene POST, actualizar o eliminar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'actualizar';

    if ($accion === 'eliminar') {
        $stmt = $conn->prepare("DELETE FROM peliculas WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        header("Location: ver_peliculas.php?success=" . urlencode("Pelicula eliminada correctamente."));
        exit;
    }

    $titulo      = trim($_POST['titulo']);
    $categoria   = trim($_POST['categoria']);
    $director    = trim($_POST['director']);
    $descripcion = trim($_POST['descripcion']);
    $video_url   = trim($_POST['video_url']);
    $rating = isset($_POST['rating']) ? (float)$_POST['rating'] : 0;

    if ($titulo === '') {
        $msg = "El titulo es obligatorio.";
        header("Location: editar_pelicula.php?id=$id&error=" . urlencode($msg));
        exit;
    }

    $sql = "UPDATE peliculas\n            SET titulo = ?, categoria = ?, director = ?, descripcion = ?, video_url = ?, rating_promedio = ?\n            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssdi", $titulo, $categoria, $director, $descripcion, $video_url, $rating, $id);
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: editar_pelicula.php?id=$id&success=" . urlencode("Pelicula actualizada correctamente."));
        exit;
    } else {
        $stmt->close();
        $conn->close();
        header("Location: editar_pelicula.php?id=$id&error=" . urlencode("Error al actualizar la pelicula."));
        exit;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Pelicula</title>
  <link rel="stylesheet" href="../registro.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
  <div class="pagina">
    <header class="titulo-principal">
      <h1>Editar Pelicula</h1>
    </header>

    <section class="registro-container">
      <?php if (isset($_GET['success'])): ?>
        <div class="alerta-success" id="alerta-success" style="display:flex;">
          <i class="fas fa-check-circle"></i>
          <span><?php echo htmlspecialchars($_GET['success']); ?></span>
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['error'])): ?>
        <div class="alerta-error" style="display:flex;">
          <i class="fas fa-exclamation-circle"></i>
          <span><?php echo htmlspecialchars($_GET['error']); ?></span>
        </div>
      <?php endif; ?>

      <div class="registro-box visible">
        <form method="POST">
          <input type="hidden" name="accion" value="actualizar">
          <input type="text" name="titulo" value="<?php echo htmlspecialchars($peli['titulo']); ?>" required>
          <input type="text" name="categoria" value="<?php echo htmlspecialchars($peli['categoria']); ?>">
          <input type="text" name="director" value="<?php echo htmlspecialchars($peli['director']); ?>">
          <textarea name="descripcion" rows="4"><?php echo htmlspecialchars($peli['descripcion']); ?></textarea>
          <input type="url" name="video_url" value="<?php echo htmlspecialchars($peli['video_url']); ?>">
          <label>Rating (0-5)</label>
          <input type="number" name="rating" min="0" max="5" step="0.5" value="<?php echo (float)$peli['rating_promedio']; ?>">

          <button type="submit" class="btn-enviar">Guardar cambios</button>
        </form>

        <form method="POST" onsubmit="return confirmarEliminacion();" style="margin-top:12px;">
          <input type="hidden" name="accion" value="eliminar">
          <button type="submit" class="btn-agregar" style="background:#c0392b; display:inline-flex; align-items:center; gap:8px;">
            <i class="fas fa-trash"></i> Eliminar pelicula
          </button>
        </form>
      </div>
    </section>
  </div>

  <script>
    function confirmarEliminacion() {
      return confirm('¿Seguro que quieres eliminar esta pelicula?');
    }

    // Ocultar alertas success después de 2s y redirigir a ver_peliculas
    (function() {
      const alerta = document.getElementById('alerta-success');
      if (alerta) {
        setTimeout(() => { alerta.style.display = 'none'; }, 2000);
        setTimeout(() => { window.location.href = 'ver_peliculas.php'; }, 2200);
      }
    })();
  </script>
</body>
</html>
