<?php
session_start();

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ./login/login.php?error=" . urlencode('Debes iniciar sesión'));
    exit;
}

$nombre_usuario = $_SESSION['usuario'];
$rol = $_SESSION['rol'] ?? 'Usuario';

// 🐱 emojis de gato a nombres bonitos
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

// 🐱 Elegir emojis de gato aleatorio por sesión
if (!isset($_SESSION['gato_emoji'])) {
    $emoji_keys = array_keys($gatos);
    $_SESSION['gato_emoji'] = $emoji_keys[array_rand($emoji_keys)];
}

$gato_emoji  = $_SESSION['gato_emoji'];
$gato_nombre = $gatos[$gato_emoji];
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Panel de Usuario 😼 | RitmoClip</title>

  <!-- Estilos -->
  <link rel="stylesheet" href="panel_usuario.css">

  <!-- Iconos -->
  <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" type="image/png" href="./img/cinta2.png">
</head>
<body>
  <!-- HEADER -->
  <header class="titulo-principal">
    <h1>🎬 RitmoClip 🎶</h1>
    <p class="subtitulo">Tu rincón de pelis, música y gatos vigilantes 😼</p>
  </header>

  <!-- NAV -->
  <nav class="menu">
    <ul class="menu-izq">
      <li><a href="panel_usuario.php">Panel</a></li>
      <li><a href="./pelicula/ver_peliculas.php">Películas</a></li>
      <li><a href="./musica/ver_musica.php">Música</a></li>
      <li><a href="./favoritos/favoritos.php">Favoritos</a></li>
      <li><a href="./muro/muro.php">Muro</a></li>
    </ul>

    <div class="usuario-info">
      <div class="usuario-avatar">
        <span class="emoji-gato"><?php echo $gato_emoji; ?></span>
      </div>
      <div class="usuario-texto">
        <span class="usuario-nombre"><?php echo htmlspecialchars($nombre_usuario); ?></span>
        <span class="usuario-rol"><?php echo htmlspecialchars($rol); ?></span>
      </div>
      <a href="logout.php" class="btn-logout" title="Cerrar sesión">
        <i class="fas fa-sign-out-alt"></i>
      </a>
    </div>
  </nav>

  <!-- CONTENIDO PRINCIPAL -->
  <main class="main-wrapper">
    <section class="panel-card">
      <div class="panel-info">
        <h2>✨ Bienvenido/a de nuevo ✨</h2>
        <p class="panel-texto">
          Todo está en orden, tu sesión está protegida por la <strong>Orden del Gato Vigilante</strong>. 🐾 <br>
          Desde aquí puedes:
        </p>
        <ul class="panel-lista">
          <li><i class="fas fa-check-circle"></i> Explorar nuevas <strong>películas</strong></li>
          <li><i class="fas fa-check-circle"></i> Descubrir tu <strong>música favorita</strong></li>
          <li><i class="fas fa-check-circle"></i> Revisar tus <strong>favoritos</strong></li>
        </ul>
      </div>

      <div class="panel-gato">

        <!-- 🔥 Nuevo mensaje -->
        <p class="gato-guardian">
          Hoy tu guardián es: <strong><?php echo $gato_emoji; ?> <?php echo $gato_nombre; ?></strong> 🐾
        </p>

        <!-- Burbuja del gato -->
        <div class="gato-bubble">
          <span class="gato-emoji"><?php echo $gato_emoji; ?></span>
        </div>

        <!-- Texto original -->
        <p class="gato-texto">
          Estoy vigilando que no cierres sesión por accidente... 👀
        </p>

      </div>

    </section>

    <!-- ACCIONES RÁPIDAS -->
    <section class="acciones">
      <h3>Acciones rápidas</h3>
      <div class="acciones-grid">
        <a href="./pelicula/ver_peliculas.php" class="accion-card accion-peliculas">
          <div class="accion-icono"><i class="fas fa-film"></i></div>
          <div class="accion-contenido">
            <h4>Ver Películas</h4>
            <p>Explora el catálogo y encuentra tu próxima maratón.</p>
          </div>
        </a>

        <a href="./musica/ver_musica.php" class="accion-card accion-musica">
          <div class="accion-icono"><i class="fas fa-music"></i></div>
          <div class="accion-contenido">
            <h4>Ver Música</h4>
            <p>Sube el volumen y deja que el ritmo te acompañe.</p>
          </div>
        </a>

        <a href="./favoritos/favoritos.php" class="accion-card accion-favoritos">
          <div class="accion-icono"><i class="fas fa-heart"></i></div>
          <div class="accion-contenido">
            <h4>Mis Favoritos</h4>
            <p>Revisa todo lo que has marcado con 💖.</p>
          </div>
        </a>

        <a href="logout.php" class="accion-card accion-logout">
          <div class="accion-icono"><i class="fas fa-door-open"></i></div>
          <div class="accion-contenido">
            <h4>Cerrar Sesión</h4>
            <p>Nos vemos pronto, humano responsable. 🐾</p>
          </div>
        </a>
      </div>
    </section>
  </main>

  <!-- FOOTER -->
  <footer class="site-footer">
    <p>😼 Panel protegido por la Orden del Gato Vigilante desde 2025 😼</p>
  </footer>
</body>
</html>
