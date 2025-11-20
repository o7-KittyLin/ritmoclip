<?php
session_start();

require_once '../conexion.php';

$usuario_id      = $_SESSION['usuario_id'] ?? null;
$nombre_usuario  = $_SESSION['usuario']    ?? '';
$rol             = $_SESSION['rol']        ?? ($usuario_id ? 'Usuario' : 'Visitante');
$esAdmin         = ($usuario_id && $rol === 'admin');

// mensajes para la vista (se usarán en el modal)
$errorMsg   = '';
$successMsg = '';

// ⚠️ función para limpiar emojis / caracteres fuera de BMP (que rompen utf8mb3)
function limpiar_emojis($texto) {
    // elimina caracteres desde U+10000 hacia arriba (emojis, etc.)
    return preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $texto);
}

// 🐱 misma lógica de gatos, pero sólo si está logeado
$gatos = [
    '😺' => 'Gato Feliz',
    '😸' => 'Gato Risueño',
    '😹' => 'Gato Carcajadas',
    '😻' => 'Gato Enamorado',
    '😼' => 'Gato Sospechoso',
    '😽' => 'Gato Besito',
    '🙀' => 'Gato Asustado',
    '😿' => 'Gato Triste',
    '😾' => 'Gato Gruñón'
];

if ($usuario_id) {
    if (!isset($_SESSION['gato_emoji'])) {
        $emoji_keys = array_keys($gatos);
        $_SESSION['gato_emoji'] = $emoji_keys[array_rand($emoji_keys)];
    }
    $gato_emoji  = $_SESSION['gato_emoji'];
    $gato_nombre = $gatos[$gato_emoji];
}

// ---------------------- ACCIONES POST (crear / editar / eliminar / responder) ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $usuario_id) {
    $accion = $_POST['accion'] ?? 'crear';

    // CREAR POST
    if ($accion === 'crear') {
        $mensaje   = trim($_POST['mensaje'] ?? '');
        $categoria = $_POST['categoria'] ?? 'otro';

        if ($mensaje !== '') {
            $mensaje  = limpiar_emojis($mensaje);
            $permitidas = ['pelicula', 'musica', 'otro'];
            if (!in_array($categoria, $permitidas)) {
                $categoria = 'otro';
            }

            try {
                $stmt = $conn->prepare("
                    INSERT INTO muro_recomendaciones (id_usuario, mensaje, categoria)
                    VALUES (?, ?, ?)
                ");
                $stmt->bind_param("iss", $usuario_id, $mensaje, $categoria);
                $stmt->execute();
                $stmt->close();

                $successMsg = 'Publicación creada correctamente.';
            } catch (mysqli_sql_exception $e) {
                $errorMsg = 'Error al publicar la recomendación. Intenta quitar emojis o caracteres especiales.';
            }
        } else {
            $errorMsg = 'El mensaje no puede estar vacío.';
        }
    }

    // EDITAR POST
    if ($accion === 'editar') {
        $muroId    = (int)($_POST['muro_id'] ?? 0);
        $mensaje   = trim($_POST['mensaje'] ?? '');
        $categoria = $_POST['categoria'] ?? 'otro';

        if ($muroId > 0 && $mensaje !== '') {
            $mensaje = limpiar_emojis($mensaje);

            $stmt = $conn->prepare("SELECT id_usuario FROM muro_recomendaciones WHERE id = ?");
            $stmt->bind_param("i", $muroId);
            $stmt->execute();
            $stmt->bind_result($idDueno);
            $encontro = $stmt->fetch();
            $stmt->close();

            if ($encontro && ($esAdmin || $idDueno == $usuario_id)) {
                $permitidas = ['pelicula', 'musica', 'otro'];
                if (!in_array($categoria, $permitidas)) {
                    $categoria = 'otro';
                }

                try {
                    $stmt = $conn->prepare("
                        UPDATE muro_recomendaciones
                        SET mensaje = ?, categoria = ?
                        WHERE id = ?
                    ");
                    $stmt->bind_param("ssi", $mensaje, $categoria, $muroId);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: muro.php");
                    exit;
                } catch (mysqli_sql_exception $e) {
                    $errorMsg = 'Error al actualizar la publicación. Intenta quitar emojis o caracteres especiales.';
                }
            } else {
                $errorMsg = 'No tienes permiso para editar esta publicación.';
            }
        } else {
            $errorMsg = 'El mensaje no puede estar vacío.';
        }
    }

    // ELIMINAR POST
    if ($accion === 'eliminar') {
        $muroId = (int)($_POST['muro_id'] ?? 0);

        if ($muroId > 0) {
            $stmt = $conn->prepare("SELECT id_usuario FROM muro_recomendaciones WHERE id = ?");
            $stmt->bind_param("i", $muroId);
            $stmt->execute();
            $stmt->bind_result($idDueno);
            $encontro = $stmt->fetch();
            $stmt->close();

            if ($encontro && ($esAdmin || $idDueno == $usuario_id)) {
                try {
                    $stmt = $conn->prepare("DELETE FROM muro_recomendaciones WHERE id = ?");
                    $stmt->bind_param("i", $muroId);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: muro.php");
                    exit;
                } catch (mysqli_sql_exception $e) {
                    $errorMsg = 'Error al eliminar la publicación.';
                }
            } else {
                $errorMsg = 'No tienes permiso para eliminar esta publicación.';
            }
        }
    }

    // RESPONDER A UN POST
    if ($accion === 'responder') {
        $muroId  = (int)($_POST['muro_id'] ?? 0);
        $mensaje = trim($_POST['mensaje_respuesta'] ?? '');

        if ($muroId > 0 && $mensaje !== '') {
            $mensaje = limpiar_emojis($mensaje);

            $stmt = $conn->prepare("SELECT id FROM muro_recomendaciones WHERE id = ?");
            $stmt->bind_param("i", $muroId);
            $stmt->execute();
            $stmt->bind_result($dummy);
            $existe = $stmt->fetch();
            $stmt->close();

            if ($existe) {
                try {
                    $stmt = $conn->prepare("
                        INSERT INTO muro_respuestas (muro_id, id_usuario, mensaje)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->bind_param("iis", $muroId, $usuario_id, $mensaje);
                    $stmt->execute();
                    $stmt->close();

                    $successMsg = 'Respuesta publicada correctamente.';
                } catch (mysqli_sql_exception $e) {
                    $errorMsg = 'Error al publicar la respuesta. Intenta quitar emojis o caracteres especiales.';
                }
            } else {
                $errorMsg = 'La publicación a la que intentas responder no existe.';
            }
        } else {
            $errorMsg = 'La respuesta no puede estar vacía.';
        }
    }

    // ELIMINAR RESPUESTA
    if ($accion === 'eliminar_respuesta') {
        $respuestaId = (int)($_POST['respuesta_id'] ?? 0);

        if ($respuestaId > 0) {
            $stmt = $conn->prepare("
                SELECT r.id_usuario
                FROM muro_respuestas r
                WHERE r.id = ?
            ");
            $stmt->bind_param("i", $respuestaId);
            $stmt->execute();
            $stmt->bind_result($idDueno);
            $encontro = $stmt->fetch();
            $stmt->close();

            if ($encontro && ($esAdmin || $idDueno == $usuario_id)) {
                try {
                    $stmt = $conn->prepare("DELETE FROM muro_respuestas WHERE id = ?");
                    $stmt->bind_param("i", $respuestaId);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: muro.php");
                    exit;
                } catch (mysqli_sql_exception $e) {
                    $errorMsg = 'Error al eliminar la respuesta.';
                }
            } else {
                $errorMsg = 'No tienes permiso para eliminar esta respuesta.';
            }
        }
    }
}

// ---------------------- DAR / QUITAR LIKE (GET TOGGLE) ----------------------
if (isset($_GET['like_id'])) {
    if (!$usuario_id) {
        header("Location: ../login/login.php?error=" . urlencode('Debes iniciar sesión para dar Me gusta'));
        exit;
    }

    $likeId = (int) $_GET['like_id'];

    // Verificar que la publicación existe
    $stmt = $conn->prepare("SELECT id FROM muro_recomendaciones WHERE id = ?");
    $stmt->bind_param("i", $likeId);
    $stmt->execute();
    $stmt->store_result();
    $existe = $stmt->num_rows > 0;
    $stmt->close();

    if ($existe) {
        // ¿Ya estaba likeada por este usuario?
        $stmtCheck = $conn->prepare("
            SELECT id FROM likes 
            WHERE id_usuario = ? AND tipo = 'muro' AND id_referencia = ?
        ");
        $stmtCheck->bind_param("ii", $usuario_id, $likeId);
        $stmtCheck->execute();
        $stmtCheck->store_result();
        $yaLikeado = $stmtCheck->num_rows > 0;
        $stmtCheck->close();

        if ($yaLikeado) {
            // Quitar like
            $stmtDel = $conn->prepare("
                DELETE FROM likes 
                WHERE id_usuario = ? AND tipo = 'muro' AND id_referencia = ?
            ");
            $stmtDel->bind_param("ii", $usuario_id, $likeId);
            $stmtDel->execute();
            $stmtDel->close();
        } else {
            // Agregar like
            $fecha = date('Y-m-d H:i:s');
            $stmtIns = $conn->prepare("
                INSERT INTO likes (id_usuario, tipo, id_referencia, fecha)
                VALUES (?, 'muro', ?, ?)
            ");
            $stmtIns->bind_param("iis", $usuario_id, $likeId, $fecha);
            $stmtIns->execute();
            $stmtIns->close();
        }
    }

    header("Location: muro.php");
    exit;
}

// ---------------------- MODO EDICIÓN (cargar post a editar) ----------------------
$editPost = null;
if ($usuario_id && isset($_GET['edit_id'])) {
    $editId = (int) $_GET['edit_id'];

    $stmt = $conn->prepare("
        SELECT m.*, u.nombre_usuario
        FROM muro_recomendaciones m
        JOIN usuarios u ON m.id_usuario = u.id
        WHERE m.id = ?
    ");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $resultadoEdicion = $stmt->get_result();
    $editPost = $resultadoEdicion->fetch_assoc();
    $stmt->close();

    // Seguridad: solo dueño o admin pueden editar
    if (!$editPost || (!$esAdmin && $editPost['id_usuario'] != $usuario_id)) {
        $editPost = null;
        $errorMsg = 'No tienes permiso para editar esa publicación.';
    }
}

// ---------------------- OBTENER PUBLICACIONES ----------------------
$sql = "
    SELECT m.*, u.nombre_usuario,
           COALESCE(l.total_likes, 0) AS total_likes,
           CASE WHEN ul.id IS NULL THEN 0 ELSE 1 END AS liked_by_user
    FROM muro_recomendaciones m
    JOIN usuarios u ON m.id_usuario = u.id
    LEFT JOIN (
        SELECT id_referencia, COUNT(*) AS total_likes
        FROM likes
        WHERE tipo IN ('muro','m')
        GROUP BY id_referencia
    ) l ON l.id_referencia = m.id
    LEFT JOIN likes ul
        ON ul.id_referencia = m.id
       AND ul.tipo IN ('muro','m')
       AND ul.id_usuario = ?
    ORDER BY m.fecha DESC
";
$stmtListado = $conn->prepare($sql);
$usuarioParaLike = $usuario_id ?: 0;
$stmtListado->bind_param("i", $usuarioParaLike);
$stmtListado->execute();
$resultado = $stmtListado->get_result();

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Buzón de recomendaciones | RitmoClip</title>

  <!-- Estilos -->
  <link rel="stylesheet" href="../panel_usuario.css">
  <link rel="stylesheet" href="muro.css">

  <!-- Iconos -->
  <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" type="image/png" href="../img/cinta2.png">
</head>
<body>
  <!-- HEADER -->
  <header class="titulo-principal">
    <h1>🎬 RitmoClip 🎶</h1>
    <p class="subtitulo">Tu rincón de pelis, música y gatos vigilantes</p>
  </header>

  <!-- NAV -->
  <nav class="menu">
    <ul class="menu-izq">
      <?php if (isset($_SESSION['usuario_id']) && isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
        <!-- ADMIN -->
        <li><a href="../panel_admin.php">Panel admin</a></li>
        <li><a href="../registro.php">Registrar contenido</a></li>
        <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
        <li><a href="../musica/ver_musica.php">Música</a></li>
        <li><a href="../muro/muro.php" class="activo">Muro</a></li>
      <?php elseif (isset($_SESSION['usuario_id'])): ?>
        <!-- USUARIO NORMAL -->
        <li><a href="../panel_usuario.php">Panel</a></li>
        <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
        <li><a href="../musica/ver_musica.php">Música</a></li>
        <li><a href="../favoritos/favoritos.php">Favoritos</a></li>
        <li><a href="../muro/muro.php" class="activo">Muro</a></li>
      <?php else: ?>
        <!-- INVITADO -->
        <li><a href="../inicio.html">Inicio</a></li>
        <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
        <li><a href="../musica/ver_musica.php">Música</a></li>
        <li><a href="../muro/muro.php" class="activo">Muro</a></li>
      <?php endif; ?>
    </ul>

    <?php if ($usuario_id): ?>
      <div class="usuario-info">
        <div class="usuario-avatar">
          <span class="emoji-gato"><?php echo $gato_emoji; ?></span>
        </div>
        <div class="usuario-texto">
          <span class="usuario-nombre"><?php echo htmlspecialchars($nombre_usuario); ?></span>
          <span class="usuario-rol"><?php echo htmlspecialchars($rol); ?></span>
        </div>
        <a href="../logout.php" class="btn-logout" title="Cerrar sesión">
          <i class="fas fa-sign-out-alt"></i>
        </a>
      </div>
    <?php else: ?>
      <div class="usuario-info">
        <div class="usuario-avatar">
          <span class="emoji-gato">😺</span>
        </div>
        <div class="usuario-texto">
          <span class="usuario-nombre">Invitado</span>
          <span class="usuario-rol">Visitante</span>
        </div>
        <a href="../login/login.php" class="btn-logout" title="Iniciar sesión">
          <i class="fas fa-sign-in-alt"></i>
        </a>
      </div>
    <?php endif; ?>
  </nav>

  <!-- CONTENIDO PRINCIPAL -->
  <main class="main-wrapper">
    <section class="panel-card">
      <div class="panel-info">
        <h2>📝 Buzón de recomendaciones</h2>
        <p class="panel-texto">
          Aquí puedes ver lo que otros usuarios recomiendan o buscan:
          <strong>“Busco pelis estilo X”</strong>, <strong>“Recomiendo esta playlist”</strong>, etc.
        </p>
        <ul class="panel-lista">
          <li><i class="fas fa-check-circle"></i> Comparte tus gustos de <strong>películas</strong> y <strong>música</strong>.</li>
          <li><i class="fas fa-check-circle"></i> Descubre nuevas ideas gracias a la comunidad.</li>
          <li><i class="fas fa-check-circle"></i> Usa los <strong>likes</strong> para destacar las mejores recomendaciones.</li>
        </ul>
      </div>

      <div class="panel-gato">
        <?php if ($usuario_id): ?>
          <p class="gato-guardian">
            Tu guardián del buzón está atento a lo que publicas.
          </p>
          <div class="gato-bubble">
            <span class="gato-emoji"><?php echo $gato_emoji; ?></span>
          </div>
          <p class="gato-texto">
            Publica algo interesante, yo me encargo de vigilar el buzón.
          </p>
        <?php else: ?>
          <p class="gato-guardian">
            Para publicar en el buzón, inicia sesión.
          </p>
          <div class="gato-bubble">
            <span class="gato-emoji">😼</span>
          </div>
          <p class="gato-texto">
            Mientras tanto, puedes ver todo lo que los demás han recomendado.
          </p>
        <?php endif; ?>
      </div>
    </section>

    <!-- SECCIÓN DEL MURO -->
    <section class="muro-section">
      <div class="muro-header">
        <div>
          <h3 class="muro-titulo-sec">Buzón de recomendaciones</h3>
          <p class="muro-subtitulo">
            Publica mensajes como <strong>“Busco pelis estilo X”</strong> o <strong>“Recomiendo esta playlist”</strong>.
          </p>
        </div>

        <?php if ($usuario_id): ?>
          <span class="muro-chip-usuario">
            <i class="fas fa-user"></i>
            <?php echo htmlspecialchars($nombre_usuario); ?>
            <?php if ($esAdmin): ?>
              <span class="muro-chip-rol">ADMIN</span>
            <?php endif; ?>
          </span>
        <?php else: ?>
          <span class="muro-chip-visitante">
            <i class="fas fa-eye"></i> Modo visitante
          </span>
        <?php endif; ?>
      </div>

      <!-- FORMULARIO (solo si está logeado) -->
      <?php if ($usuario_id): ?>
        <div class="muro-compose">
          <div class="muro-compose-avatar">
            <span><?php echo $esAdmin ? '👑' : '😺'; ?></span>
          </div>
          <div class="muro-compose-body">
            <form method="POST" action="muro.php">
              <input type="hidden" name="accion"
                     value="<?php echo $editPost ? 'editar' : 'crear'; ?>">
              <?php if ($editPost): ?>
                <input type="hidden" name="muro_id" value="<?php echo $editPost['id']; ?>">
              <?php endif; ?>

              <label for="mensaje" class="muro-label">
                <?php echo $editPost ? 'Edita tu publicación' : '¿Qué quieres compartir hoy?'; ?>
              </label>
              <textarea name="mensaje" id="mensaje"
                placeholder="Ej: Busco pelis de terror estilo X... o Recomiendo esta playlist para estudiar."><?php 
                  echo $editPost ? htmlspecialchars($editPost['mensaje']) : ''; 
                ?></textarea>

              <div class="muro-form-footer">
                <div>
                  <label for="categoria" class="muro-label-small">Categoría:</label>
                  <select name="categoria" id="categoria">
                    <?php
                      $catActual = $editPost['categoria'] ?? 'pelicula';
                    ?>
                    <option value="pelicula" <?php echo $catActual === 'pelicula' ? 'selected' : ''; ?>>Película</option>
                    <option value="musica"  <?php echo $catActual === 'musica'  ? 'selected' : ''; ?>>Música</option>
                    <option value="otro"    <?php echo $catActual === 'otro'    ? 'selected' : ''; ?>>Otro</option>
                  </select>
                </div>
                <div class="muro-form-botones">
                  <?php if ($editPost): ?>
                    <a href="muro.php" class="btn-secundario">Cancelar</a>
                    <button type="submit" class="btn-primary">
                      Guardar cambios
                    </button>
                  <?php else: ?>
                    <button type="submit" class="btn-primary">
                      Publicar
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </form>
          </div>
        </div>
      <?php else: ?>
        <div class="muro-info-visitante">
          <p>
            Estás en modo <strong>visitante</strong>. Puedes leer todas las recomendaciones,
            pero para publicar o dar Me gusta debes 
            <a href="../login/login.php">iniciar sesión</a>.
          </p>
        </div>
      <?php endif; ?>

      <!-- LISTA DE PUBLICACIONES (visible para todos) -->
      <div class="muro-list">
        <?php if ($resultado->num_rows === 0): ?>
          <p class="muro-empty">
            Todavía no hay publicaciones. Sé la primera persona en recomendar algo.
          </p>
        <?php else: ?>
          <?php while ($fila = $resultado->fetch_assoc()): ?>
            <?php
              $autor    = $fila['nombre_usuario'] ?? 'Usuario';
              $cat      = $fila['categoria'] ?: 'otro';
              $esPropio = ($usuario_id && $fila['id_usuario'] == $usuario_id);
            ?>
            <article class="muro-item">
              <div class="muro-item-header">
                <div class="muro-item-header-izq">
                  <span class="muro-avatar-mini">
                    <?php echo $esPropio ? '😺' : '😼'; ?>
                  </span>
                  <div class="muro-author-wrapper">
                    <span class="muro-item-author">
                      <?php echo htmlspecialchars($autor); ?>
                    </span>
                    <span class="muro-item-meta">
                      <?php echo date('d/m/Y H:i', strtotime($fila['fecha'])); ?>
                    </span>
                  </div>
                </div>

                <div class="muro-item-header-der">
                  <span class="muro-item-category <?php echo htmlspecialchars($cat); ?>">
                    <?php echo strtoupper($cat); ?>
                  </span>
                  <?php if ($esAdmin): ?>
                    <span class="muro-badge-admin">ADMIN</span>
                  <?php elseif ($esPropio): ?>
                    <span class="muro-badge-propio">TÚ</span>
                  <?php endif; ?>
                </div>
              </div>

              <p class="muro-item-message">
                <?php echo nl2br(htmlspecialchars($fila['mensaje'])); ?>
              </p>

              <div class="muro-item-footer">
                <div class="muro-footer-izq">
                  <?php if ($usuario_id): ?>
                    <button
                      class="btn-like js-like-muro<?php echo $fila['liked_by_user'] ? ' liked' : ''; ?>"
                      data-id="<?php echo $fila['id']; ?>"
                      data-liked="<?php echo $fila['liked_by_user']; ?>"
                      aria-label="Me gusta">
                      Me gusta (<span class="js-like-count"><?php echo (int)$fila['total_likes']; ?></span>)
                    </button>
                  <?php else: ?>
                    <span class="btn-like btn-like-disabled">
                      Me gusta (<?php echo (int)$fila['total_likes']; ?>)
                    </span>
                  <?php endif; ?>
                </div>

                <div class="muro-footer-der">
                  <?php if ($usuario_id && ($esAdmin || $esPropio)): ?>
                    <a href="muro.php?edit_id=<?php echo $fila['id']; ?>" class="muro-accion-link">
                      Editar
                    </a>

                    <form method="POST" action="muro.php" class="muro-accion-form js-form-eliminar-post">
                      <input type="hidden" name="accion" value="eliminar">
                      <input type="hidden" name="muro_id" value="<?php echo $fila['id']; ?>">
                      <button type="button" class="muro-accion-link btn-link-peligro js-btn-eliminar-post">
                        Eliminar
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>

              <!-- RESPUESTAS DEL POST -->
              <?php
                $stmtResp = $conn->prepare("
                    SELECT r.*, u.nombre_usuario
                    FROM muro_respuestas r
                    JOIN usuarios u ON r.id_usuario = u.id
                    WHERE r.muro_id = ?
                    ORDER BY r.fecha ASC
                ");
                $stmtResp->bind_param("i", $fila['id']);
                $stmtResp->execute();
                $respuestas = $stmtResp->get_result();
              ?>

              <div class="muro-respuestas">
                <?php if ($respuestas->num_rows > 0): ?>
                  <div class="muro-respuestas-lista">
                    <?php while ($resp = $respuestas->fetch_assoc()): ?>
                      <?php
                        $esRespuestaPropia = ($usuario_id && $resp['id_usuario'] == $usuario_id);
                      ?>
                      <div class="muro-respuesta-item">
                        <div class="muro-respuesta-header">
                          <span class="muro-respuesta-autor">
                            <?php echo htmlspecialchars($resp['nombre_usuario']); ?>
                          </span>
                          <span class="muro-respuesta-fecha">
                            <?php echo date('d/m/Y H:i', strtotime($resp['fecha'])); ?>
                          </span>
                        </div>
                        <p class="muro-respuesta-mensaje">
                          <?php echo nl2br(htmlspecialchars($resp['mensaje'])); ?>
                        </p>
                        <?php if ($usuario_id && ($esAdmin || $esRespuestaPropia)): ?>
                          <form method="POST" action="muro.php"
                                class="muro-respuesta-acciones js-form-eliminar-respuesta">
                            <input type="hidden" name="accion" value="eliminar_respuesta">
                            <input type="hidden" name="respuesta_id" value="<?php echo $resp['id']; ?>">
                            <button type="button" class="muro-respuesta-eliminar js-btn-eliminar-respuesta">
                              Eliminar
                            </button>
                          </form>
                        <?php endif; ?>
                      </div>
                    <?php endwhile; ?>
                  </div>
                <?php endif; ?>

                <!-- FORMULARIO DE RESPUESTA -->
                <?php if ($usuario_id): ?>
                  <form method="POST" action="muro.php" class="muro-responder-form">
                    <input type="hidden" name="accion" value="responder">
                    <input type="hidden" name="muro_id" value="<?php echo $fila['id']; ?>">
                    <div class="muro-responder-inner">
                      <input type="text"
                             name="mensaje_respuesta"
                             class="muro-responder-input"
                             placeholder="Responder a <?php echo htmlspecialchars($autor); ?>...">
                      <button type="submit" class="muro-responder-btn">
                        →
                      </button>
                    </div>
                  </form>
                <?php else: ?>
                  <p class="muro-responder-hint">
                    <a href="../login/login.php">Inicia sesión</a> para responder a esta publicación.
                  </p>
                <?php endif; ?>
              </div>

              <?php
                $stmtResp->close();
              ?>
            </article>
          <?php endwhile; ?>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <!-- MODAL GENÉRICO -->
  <div id="modal-overlay" class="modal-overlay" style="display:none;">
    <div class="modal-dialog">
      <div class="modal-header">
        <h3 id="modal-title">Confirmación</h3>
      </div>
      <div class="modal-body">
        <p id="modal-message">Mensaje de ejemplo</p>
      </div>
      <div class="modal-footer" id="modal-footer-buttons">
        <!-- botones se inyectan por JS -->
      </div>
    </div>
  </div>

  <!-- FOOTER -->
  <footer class="site-footer">
    <p>Buzón protegido por la Orden del Gato Vigilante desde 2025</p>
  </footer>

  <script>
    (function() {
      // Like en muro sin recargar
      const likeButtons = document.querySelectorAll('.js-like-muro');
      likeButtons.forEach(btn => {
        btn.addEventListener('click', async () => {
          const id = btn.dataset.id;
          if (!id) return;

          const liked = btn.dataset.liked === '1' || btn.classList.contains('liked');
          const countEl = btn.querySelector('.js-like-count');
          const current = countEl ? parseInt(countEl.textContent || '0', 10) : 0;

          try {
            const res = await fetch(`muro.php?like_id=${encodeURIComponent(id)}`, {
              method: 'GET',
              headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (!res.ok) return; // fallback silencioso

            // Toggle visual
            const newLiked = !liked;
            btn.dataset.liked = newLiked ? '1' : '0';
            btn.classList.toggle('liked', newLiked);
            if (countEl) {
              countEl.textContent = String(Math.max(0, current + (newLiked ? 1 : -1)));
            }
          } catch (e) {
            console.error('Error toggle like muro', e);
          }
        });
      });

      const overlay   = document.getElementById('modal-overlay');
      const titleEl   = document.getElementById('modal-title');
      const msgEl     = document.getElementById('modal-message');
      const footerEl  = document.getElementById('modal-footer-buttons');
      let confirmCallback = null;

      function openConfirmModal(message, onConfirm) {
        confirmCallback = onConfirm;
        titleEl.textContent = 'Confirmar eliminación';
        msgEl.textContent   = message;

        footerEl.innerHTML = '';

        const btnCancel = document.createElement('button');
        btnCancel.className = 'modal-btn modal-btn-secondary';
        btnCancel.textContent = 'Cancelar';
        btnCancel.addEventListener('click', closeModal);

        const btnOk = document.createElement('button');
        btnOk.className = 'modal-btn modal-btn-danger';
        btnOk.textContent = 'Sí, eliminar';
        btnOk.addEventListener('click', function() {
          if (typeof confirmCallback === 'function') {
            confirmCallback();
          }
          closeModal();
        });

        footerEl.appendChild(btnCancel);
        footerEl.appendChild(btnOk);

        overlay.style.display = 'flex';
      }

      function openInfoModal(message) {
        titleEl.textContent = 'Información';
        msgEl.textContent   = message;

        footerEl.innerHTML = '';
        const btnOk = document.createElement('button');
        btnOk.className = 'modal-btn modal-btn-primary';
        btnOk.textContent = 'Aceptar';
        btnOk.addEventListener('click', closeModal);
        footerEl.appendChild(btnOk);

        overlay.style.display = 'flex';
      }

      function openErrorModal(message) {
        titleEl.textContent = 'Ocurrió un problema';
        msgEl.textContent   = message;

        footerEl.innerHTML = '';
        const btnOk = document.createElement('button');
        btnOk.className = 'modal-btn modal-btn-danger';
        btnOk.textContent = 'Aceptar';
        btnOk.addEventListener('click', closeModal);
        footerEl.appendChild(btnOk);

        overlay.style.display = 'flex';
      }

      function closeModal() {
        overlay.style.display = 'none';
        confirmCallback = null;
      }

      overlay.addEventListener('click', function(e) {
        if (e.target === overlay) {
          closeModal();
        }
      });

      window.RitmoClipModal = {
        openConfirmModal,
        openErrorModal,
        openInfoModal
      };

      // Conectar botones de eliminar post
      document.querySelectorAll('.js-btn-eliminar-post').forEach(function(btn) {
        btn.addEventListener('click', function() {
          const form = this.closest('.js-form-eliminar-post');
          if (!form) return;
          window.RitmoClipModal.openConfirmModal(
            '¿Seguro que quieres eliminar esta publicación?',
            function() { form.submit(); }
          );
        });
      });

      // Conectar botones de eliminar respuesta
      document.querySelectorAll('.js-btn-eliminar-respuesta').forEach(function(btn) {
        btn.addEventListener('click', function() {
          const form = this.closest('.js-form-eliminar-respuesta');
          if (!form) return;
          window.RitmoClipModal.openConfirmModal(
            '¿Seguro que quieres eliminar esta respuesta?',
            function() { form.submit(); }
          );
        });
      });

      // Mostrar errores / éxito desde PHP como modal al cargar
      <?php if (!empty($errorMsg)): ?>
      window.addEventListener('load', function() {
        window.RitmoClipModal.openErrorModal('<?php echo addslashes($errorMsg); ?>');
      });
      <?php endif; ?>

      <?php if (!empty($successMsg)): ?>
      window.addEventListener('load', function() {
        window.RitmoClipModal.openInfoModal('<?php echo addslashes($successMsg); ?>');
      });
      <?php endif; ?>
    })();
  </script>
<?php
// Cerrar recursos principales del muro
if (isset($stmtListado) && $stmtListado instanceof mysqli_stmt) {
    $stmtListado->close();
}
$conn->close();
?>
</body>
</html>
