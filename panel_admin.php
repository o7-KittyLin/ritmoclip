<?php
session_start();

// Verificar que el usuario esté logueado y sea admin
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ./login/login.php?error=" . urlencode('Acceso denegado. Solo administradores'));
    exit;
}

$nombre_usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Panel del Admin 😈 | RitmoClip</title>

  <!-- CSS -->
  <link rel="stylesheet" href="panel_admin.css">

  <!-- Iconos -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" type="image/png" href="./img/cinta2.png">
</head>
<body>
  <!-- HEADER -->
  <header class="titulo-principal">
    <h1>🎬 RitmoClip Admin</h1>
    <p class="subtitulo">Control central de pelis, música y caos organizado 😈</p>
  </header>

  <!-- NAV -->
  <nav class="menu">
    <ul class="menu-izq">
      <li><a href="./panel_admin.php" class="activo">Panel</a></li>
      <li><a href="registro.php">Registrar contenido</a></li>
      <li><a href="./pelicula/ver_peliculas.php">Películas</a></li>
      <li><a href="./musica/ver_musica.php">Música</a></li>
      <li><a href="./muro/muro.php">Muro</a></li>
    </ul>

    <div class="usuario-info">
      <div class="usuario-avatar admin-avatar">
        <i class="fas fa-user-shield"></i>
      </div>
      <div class="usuario-texto">
        <span class="usuario-nombre"><?php echo htmlspecialchars($nombre_usuario); ?></span>
        <span class="usuario-rol">Administrador</span>
      </div>
      <a href="logout.php" class="btn-logout" title="Cerrar sesión">
        <i class="fas fa-sign-out-alt"></i>
      </a>
    </div>
  </nav>

  <!-- MAIN -->
  <main class="main-wrapper">

    <!-- Tarjeta principal -->
    <section class="panel-admin">
      <div class="panel-info">
        <h2>✨ Bienvenido al centro de mando ✨</h2>
        <p class="panel-texto">
          Desde aquí puedes mantener a RitmoClip en orden: registrar nuevo contenido,
          revisar el catálogo y asegurarte de que todo siga <strong>purr-fectamente</strong> estable. 🐾
        </p>

        <div class="panel-tags">
          <span class="tag"><i class="fas fa-database"></i> Gestión de datos</span>
          <span class="tag"><i class="fas fa-shield-cat"></i> Control total</span>
          <span class="tag"><i class="fas fa-bug-slash"></i> Sin errores (ojalá)</span>
        </div>
      </div>

      <div class="panel-side">
        <div class="admin-icon-bubble">
          <span class="admin-emoji">😼</span>
        </div>
        <p class="admin-texto">
          “Tengo acceso root... pero solo si tú me lo das.” 👀
        </p>
        <div class="admin-alert">
          <i class="fas fa-triangle-exclamation"></i>
          <span>Recuerda cerrar sesión cuando termines. Los gatos curiosos abundan.</span>
        </div>
      </div>
    </section>

    <!-- Acciones rápidas -->
    <section class="acciones">
      <h3>Acciones rápidas</h3>
      <div class="acciones-grid">
        <a href="registro.php" class="accion-card accion-registro">
          <div class="accion-icono">
            <i class="fas fa-plus-circle"></i>
          </div>
          <div class="accion-contenido">
            <h4>Registrar contenido</h4>
            <p>Agrega nuevas películas o canciones al catálogo.</p>
          </div>
        </a>

        <a href="./pelicula/ver_peliculas.php" class="accion-card accion-peliculas">
          <div class="accion-icono">
            <i class="fas fa-film"></i>
          </div>
          <div class="accion-contenido">
            <h4>Gestionar películas</h4>
            <p>Revisa la lista de películas disponibles en la plataforma.</p>
          </div>
        </a>

        <a href="./musica/ver_musica.php" class="accion-card accion-musica">
          <div class="accion-icono">
            <i class="fas fa-music"></i>
          </div>
          <div class="accion-contenido">
            <h4>Gestionar música</h4>
            <p>Comprueba que tus playlists sigan sonando afinadas.</p>
          </div>
        </a>

        <a href="logout.php" class="accion-card accion-logout">
          <div class="accion-icono">
            <i class="fas fa-door-open"></i>
          </div>
          <div class="accion-contenido">
            <h4>Cerrar sesión</h4>
            <p>Desconéctate con estilo y vuelve cuando el caos te necesite.</p>
          </div>
        </a>
      </div>
    </section>

  </main>

  <!-- FOOTER -->
  <footer class="site-footer">
    <p>😈 Powered by un gato maligno con acceso root desde 2025 😈</p>
  </footer>
</body>
</html>
