<?php
session_start();
require_once '../conexion.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../login/login.php?error=" . urlencode('Debes iniciar sesión'));
    exit;
}

$usuario_id     = $_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['usuario'] ?? '';
$rol            = $_SESSION['rol']     ?? 'Usuario';

// 🐱 Emojis de gato (solo para usuario normal, no admin)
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

$gato_emoji  = '';
$gato_nombre = '';

if ($rol !== 'admin') {
    if (!isset($_SESSION['gato_emoji'])) {
        $emoji_keys = array_keys($gatos);
        $_SESSION['gato_emoji'] = $emoji_keys[array_rand($emoji_keys)];
    }
    $gato_emoji  = $_SESSION['gato_emoji'];
    $gato_nombre = $gatos[$gato_emoji];
}

// Obtener películas favoritas
$sql_peliculas = "SELECT p.* 
                  FROM peliculas p 
                  INNER JOIN likes l ON p.id = l.id_referencia 
                  WHERE l.id_usuario = ? 
                    AND l.tipo = 'pelicula' 
                  ORDER BY l.fecha DESC";
$stmt_peliculas = $conn->prepare($sql_peliculas);
$stmt_peliculas->bind_param("i", $usuario_id);
$stmt_peliculas->execute();
$resultado_peliculas = $stmt_peliculas->get_result();
$total_peliculas_fav = $resultado_peliculas->num_rows;

// Obtener música favorita
$sql_musica = "SELECT m.* 
               FROM musica m 
               INNER JOIN likes l ON m.id = l.id_referencia 
               WHERE l.id_usuario = ? 
                 AND l.tipo = 'musica' 
               ORDER BY l.fecha DESC";
$stmt_musica = $conn->prepare($sql_musica);
$stmt_musica->bind_param("i", $usuario_id);
$stmt_musica->execute();
$resultado_musica = $stmt_musica->get_result();
$total_musica_fav = $resultado_musica->num_rows;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Mis Favoritos 💖 | RitmoClip</title>
  <link rel="stylesheet" href="favoritos.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" type="image/png" href="../img/cinta2.png">
</head>
<body>
  <!-- HEADER -->
  <header class="titulo-principal">
    <h1>🎬 RitmoClip 🎶</h1>
    <p class="subtitulo">Tu rincón de pelis, música y favoritos guardados con cariño 💖</p>
  </header>

  <!-- NAV -->
  <nav class="menu">
    <ul class="menu-izq">
      <?php if ($rol === 'admin'): ?>
        <!-- Admin (por si entra aquí, aunque no tenga favoritos) -->
        <li><a href="../panel_admin.php">Panel admin</a></li>
        <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
        <li><a href="../musica/ver_musica.php">Música</a></li>
        <li><a href="../muro/muro.php">Muro</a></li>
      <?php else: ?>
        <!-- Usuario normal -->
        <li><a href="../panel_usuario.php">Panel</a></li>
        <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
        <li><a href="../musica/ver_musica.php">Música</a></li>
        <li><a href="favoritos.php" class="activo">Favoritos</a></li>
        <li><a href="../muro/muro.php">Muro</a></li>
      <?php endif; ?>
    </ul>

    <?php if ($rol === 'admin'): ?>
      <!-- ADMIN: igual estilo resto de vistas -->
      <div class="usuario-info">
        <div class="usuario-avatar admin-avatar">
          <i class="fas fa-user-shield"></i>
        </div>
        <div class="usuario-texto">
          <span class="usuario-nombre"><?php echo htmlspecialchars($nombre_usuario); ?></span>
          <span class="usuario-rol">Administrador</span>
        </div>
        <a href="../logout.php" class="btn-logout" title="Cerrar sesión">
          <i class="fas fa-sign-out-alt"></i>
        </a>
      </div>
    <?php else: ?>
      <!-- USUARIO NORMAL: igual que panel_usuario (con gato) -->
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
    <?php endif; ?>
  </nav>

  <main class="main-wrapper">
    <!-- CABECERA FAVORITOS -->
    <section class="favoritos-header-card">
      <div class="favoritos-header-texto">
        <span class="chip-favoritos"><i class="fas fa-heart"></i> Tu colección favorita</span>
        <h1>💖 Mis Favoritos</h1>
        <p class="descripcion">
          Aquí se guardan todas las películas y canciones que te robaron el corazón.
        </p>
      </div>
      <div class="favoritos-resumen">
        <div class="resumen-pill">
          <i class="fas fa-film"></i>
          <span><?php echo $total_peliculas_fav; ?> pelis</span>
        </div>
        <div class="resumen-pill">
          <i class="fas fa-music"></i>
          <span><?php echo $total_musica_fav; ?> canciones</span>
        </div>
      </div>
    </section>

    <div class="container">
      <!-- PELÍCULAS FAVORITAS -->
      <section class="seccion-favoritos">
        <div class="seccion-header-fav">
          <h2><i class="fas fa-film"></i> Películas favoritas</h2>
          <span class="badge-contador"><?php echo $total_peliculas_fav; ?></span>
        </div>
        
        <?php if ($resultado_peliculas->num_rows > 0): ?>
          <div class="grid-favoritos">
            <?php while ($pelicula = $resultado_peliculas->fetch_assoc()): ?>
              <article class="card-favorito">
                <button class="btn-quitar" 
                        data-id="<?php echo $pelicula['id']; ?>" 
                        data-tipo="pelicula"
                        title="Quitar de favoritos">
                  <i class="fas fa-times"></i>
                </button>

                <img src="<?php echo htmlspecialchars($pelicula['imagen_url']); ?>" 
                     alt="<?php echo htmlspecialchars($pelicula['titulo']); ?>"
                     onerror="this.src='../img/placeholder.jpg'">

                <div class="card-info">
                  <h3 class="titulo-favorito"><?php echo htmlspecialchars($pelicula['titulo']); ?></h3>
                  <p class="categoria">
                    <strong>Categoría:</strong> <?php echo htmlspecialchars($pelicula['categoria'] ?? 'Sin categoría'); ?>
                  </p>
                  <p class="director">
                    <strong>Director:</strong> <?php echo htmlspecialchars($pelicula['director'] ?? 'Desconocido'); ?>
                  </p>
                    <p><strong>Calificación:</strong>
                        <span class="stars">
                    <?php
                    $promedio = is_numeric($pelicula['rating_promedio']) ? floatval($pelicula['rating_promedio']) : 0;
                    $maxEstrellas = 5;

                    // calcular estrellas
                    $estrellasLlenas = floor($promedio / 2);
                    $estrellasMedias = ($promedio % 2) >= 1 ? 1 : 0;
                    $estrellasVacias = $maxEstrellas - $estrellasLlenas - $estrellasMedias;

                    // mostrar estrellas llenas
                    for ($i=0; $i < $estrellasLlenas; $i++) {
                        echo '<span class="star filled">&#9733;</span>';
                    }
                    // estrella media
                    if ($estrellasMedias) {
                        echo '<span class="star half">&#9733;</span>';
                    }
                    // estrellas vacías
                    for ($i=0; $i < $estrellasVacias; $i++) {
                        echo '<span class="star">&#9733;</span>';
                    }
                    ?>
                  </span>
                    </p>
                  <p class="descripcion-corta">
                    <?php echo htmlspecialchars(substr($pelicula['descripcion'] ?? '', 0, 120)) . '...'; ?>
                  </p>

                  <?php if (!empty($pelicula['video_url'])): ?>
                    <a href="<?php echo htmlspecialchars($pelicula['video_url']); ?>" 
                       target="_blank" 
                       class="btn-ver">
                      <i class="fas fa-play-circle"></i> Ver trailer
                    </a>
                  <?php endif; ?>
                </div>
              </article>
            <?php endwhile; ?>
          </div>
        <?php else: ?>
          <div class="vacio">
            <i class="fas fa-film fa-3x"></i>
            <p>No tienes películas favoritas aún</p>
            <a href="../pelicula/ver_peliculas.php" class="btn-ir">Explorar películas</a>
          </div>
        <?php endif; ?>
      </section>

      <!-- MÚSICA FAVORITA -->
      <section class="seccion-favoritos">
        <div class="seccion-header-fav">
          <h2><i class="fas fa-music"></i> Música favorita</h2>
          <span class="badge-contador"><?php echo $total_musica_fav; ?></span>
        </div>
        
        <?php if ($resultado_musica->num_rows > 0): ?>
          <div class="grid-favoritos">
            <?php while ($cancion = $resultado_musica->fetch_assoc()): ?>
              <article class="card-favorito">
                <button class="btn-quitar" 
                        data-id="<?php echo $cancion['id']; ?>" 
                        data-tipo="musica"
                        title="Quitar de favoritos">
                  <i class="fas fa-times"></i>
                </button>

                <img src="<?php echo htmlspecialchars($cancion['imagen_url']); ?>" 
                     alt="<?php echo htmlspecialchars($cancion['titulo']); ?>"
                     class="img-circular"
                     onerror="this.src='../img/music-placeholder.jpg'">

                <div class="card-info">
                  <h3 class="titulo-favorito"><?php echo htmlspecialchars($cancion['titulo']); ?></h3>
                  <p class="genero">
                    <strong>Género:</strong> <?php echo htmlspecialchars($cancion['genero'] ?? 'Sin género'); ?>
                  </p>
                  <p class="artista">
                    <strong>Artista:</strong> <?php echo htmlspecialchars($cancion['artista'] ?? 'Desconocido'); ?>
                  </p>
                  <p class="descripcion-corta">
                    <?php echo htmlspecialchars(substr($cancion['descripcion'] ?? '', 0, 120)) . '...'; ?>
                  </p>

                  <?php if (!empty($cancion['video_url'])): ?>
                    <a href="<?php echo htmlspecialchars($cancion['video_url']); ?>" 
                       target="_blank" 
                       class="btn-ver">
                      <i class="fas fa-play-circle"></i> Ver video
                    </a>
                  <?php endif; ?>
                </div>
              </article>
            <?php endwhile; ?>
          </div>
        <?php else: ?>
          <div class="vacio">
            <i class="fas fa-music fa-3x"></i>
            <p>No tienes música favorita aún</p>
            <a href="../musica/ver_musica.php" class="btn-ir">Explorar música</a>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <!-- FOOTER -->
  <footer class="site-footer">
    <p>😼 Powered by gatos cinéfilos & melómanos desde 2025 😼</p>
  </footer>

  <script src="favoritos.js"></script>
</body>
</html>
<?php
$stmt_peliculas->close();
$stmt_musica->close();
$conn->close();
?>
