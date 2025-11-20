<?php
session_start();

// SOLO ADMIN PUEDE ENTRAR A ESTE PANEL
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
  header("Location: login/login.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Registro de Contenido | RitmoClip</title>
  <link rel="stylesheet" href="registro.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="icon" type="image/png" href="./img/cinta2.png">
</head>
<body>

  <div class="pagina">

    <!-- HEADER -->
    <header class="titulo-principal">
      <h1>🎬 RitmoClip 🎶</h1>
      <p class="subtitulo">Panel de registro para tus películas y canciones</p>
    </header>

    <!-- BARRA SUPERIOR (tabs + volver) -->
    <div class="cambio-contenido">
      <div class="cambio-tabs">
        <button id="btn-peliculas" class="activo">
          <i class="fas fa-film"></i>
          <span>Registrar Películas</span>
        </button>
        <button id="btn-musica">
          <i class="fas fa-music"></i>
          <span>Registrar Música</span>
        </button>
      </div>

      <a href="./panel_admin.php" class="atras" title="Volver al panel">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Volver</span>
      </a>
    </div>

    <!-- CONTENEDOR PRINCIPAL -->
    <section class="registro-container">

      <!-- ALERTA ERROR -->
      <div id="alerta-error" class="alerta-error" style="display: none;">
        <i class="fas fa-exclamation-circle"></i>
        <span id="mensaje-error"></span>
      </div>

      <!-- ALERTA EXITO -->
      <div id="alerta-success" class="alerta-success" style="display: none;">
        <i class="fas fa-check-circle"></i>
        <span id="mensaje-success"></span>
      </div>

      <!-- FORM PELÍCULAS -->
      <div id="form-peliculas" class="registro-box visible">

        <div class="registro-header">
          <span class="registro-chip">
            <i class="fas fa-film"></i> Módulo de Películas
          </span>
          <h2>Registro de Películas</h2>
          <p class="registro-descripcion">
            Agrega nuevos títulos, completa sus datos y carga una imagen de portada y el enlace del trailer.
          </p>
        </div>

        <!-- Toggle múltiple -->
        <div class="modo-registro">
          <label>
            <input type="checkbox" id="multiple-peliculas">
            Registrar múltiples películas en un solo envío
          </label>
        </div>

        <form action="pelicula/subir_pelicula.php" method="POST" enctype="multipart/form-data" id="formPeliculas">
          <div id="contenedor-peliculas">
            <!-- Item inicial -->
            <div class="item-registro" data-index="0">
              <div class="item-header">
                <h3>Película #1</h3>
              </div>

              <input type="text" name="titulo[]" placeholder="Título de la película *" required>
              <input type="text" name="categoria[]" placeholder="Categoría (acción, drama, comedia...)">
              <input type="text" name="director[]" placeholder="Director">

              <label>Calificación (1 a 5):</label>
              <div class="calificacion-stars">
                <span class="star" data-value="1">&#9733;</span>
                <span class="star" data-value="2">&#9733;</span>
                <span class="star" data-value="3">&#9733;</span>
                <span class="star" data-value="4">&#9733;</span>
                <span class="star" data-value="5">&#9733;</span>
                <input type="hidden" name="rating_promedio[]" value="0">
              </div>

              <textarea name="descripcion[]" placeholder="Breve descripción o sinopsis..." rows="3"></textarea>

              <label>📸 Imagen de portada:</label>
              <input type="file" name="imagen[]" accept="image/*" required>

              <label>🎬 Enlace del trailer (YouTube):</label>
              <input type="url" name="video_url[]" placeholder="https://www.youtube.com/embed/...">
            </div>
          </div>

          <!-- Botón agregar más -->
          <button type="button" id="agregar-pelicula" class="btn-agregar" style="display: none;">
            <i class="fas fa-plus"></i> Agregar otra película
          </button>

          <button type="submit" class="btn-enviar">
            <i class="fas fa-upload"></i> Subir Película(s)
          </button>
        </form>
      </div>

      <!-- FORM MÚSICA -->
      <div id="form-musica" class="registro-box oculto">

        <div class="registro-header">
          <span class="registro-chip registro-chip-musica">
            <i class="fas fa-music"></i> Módulo de Música
          </span>
          <h2>Registro de Música</h2>
          <p class="registro-descripcion">
            Crea nuevas entradas musicales con portada, artista, género y enlace al video o audio.
          </p>
        </div>

        <!-- Toggle múltiple -->
        <div class="modo-registro">
          <label>
            <input type="checkbox" id="multiple-musica">
            Registrar múltiples canciones en un solo envío
          </label>
        </div>

        <form action="musica/subir_musica.php" method="POST" enctype="multipart/form-data" id="formMusica">
          <div id="contenedor-musica">
            <!-- Item inicial -->
            <div class="item-registro" data-index="0">
              <div class="item-header">
                <h3>Canción #1</h3>
              </div>

              <input type="text" name="titulo[]" placeholder="Título de la canción *" required>
              <input type="text" name="genero[]" placeholder="Género (pop, rock, balada...)">
              <input type="text" name="artista[]" placeholder="Artista o banda">

              <textarea name="descripcion[]" placeholder="Breve descripción o notas..." rows="3"></textarea>

              <label>📸 Imagen de portada:</label>
              <input type="file" name="imagen[]" accept="image/*" required>

              <label>🎵 Enlace del video (YouTube):</label>
              <input type="url" name="video_url[]" placeholder="https://www.youtube.com/embed/...">
            </div>
          </div>

          <!-- Botón agregar más -->
          <button type="button" id="agregar-musica" class="btn-agregar" style="display: none;">
            <i class="fas fa-plus"></i> Agregar otra canción
          </button>

          <button type="submit" class="btn-enviar">
            <i class="fas fa-upload"></i> Subir Canción(es)
          </button>
        </form>
      </div>
    </section>

    <!-- FOOTER -->
    <footer class="site-footer">
      <p>😼 Panel de registro RitmoClip — gatos cinéfilos & melómanos desde 2025 😼</p>
    </footer>

  </div>

  <script>
    // ==== CAMBIO ENTRE FORMULARIOS ====
    const btnPeliculas   = document.getElementById("btn-peliculas");
    const btnMusica      = document.getElementById("btn-musica");
    const formPeliculas  = document.getElementById("form-peliculas");
    const formMusica     = document.getElementById("form-musica");

    btnPeliculas.onclick = () => {
      formPeliculas.classList.replace("oculto", "visible");
      formMusica.classList.replace("visible", "oculto");
      btnPeliculas.classList.add("activo");
      btnMusica.classList.remove("activo");
    };

    btnMusica.onclick = () => {
      formMusica.classList.replace("oculto", "visible");
      formPeliculas.classList.replace("visible", "oculto");
      btnMusica.classList.add("activo");
      btnPeliculas.classList.remove("activo");
    };

    // ==== ALERTAS (leer ?error & ?success) ====
    function mostrarAlerta(tipo, mensaje) {
      const alertaError   = document.getElementById('alerta-error');
      const alertaSuccess = document.getElementById('alerta-success');
      const mensajeError   = document.getElementById('mensaje-error');
      const mensajeSuccess = document.getElementById('mensaje-success');

      if (tipo === 'error') {
        mensajeError.textContent = mensaje;
        alertaError.style.display = 'flex';
        alertaSuccess.style.display = 'none';
        setTimeout(() => {
          alertaError.style.display = 'none';
        }, 5000);
      } else if (tipo === 'success') {
        mensajeSuccess.textContent = mensaje;
        alertaSuccess.style.display = 'flex';
        alertaError.style.display = 'none';
        setTimeout(() => {
          alertaSuccess.style.display = 'none';
        }, 5000);
      }
    }

    window.addEventListener('DOMContentLoaded', () => {
      const params  = new URLSearchParams(window.location.search);
      const error   = params.get('error');
      const success = params.get('success');

      if (error) {
        mostrarAlerta('error', decodeURIComponent(error));
        window.history.replaceState({}, document.title, 'registro.php');
      }
      if (success) {
        mostrarAlerta('success', decodeURIComponent(success));
        window.history.replaceState({}, document.title, 'registro.php');
      }
    });

    // ==== MODO MULTIPLE - PELÍCULAS ====
    const checkboxPeliculas   = document.getElementById('multiple-peliculas');
    const btnAgregarPelicula  = document.getElementById('agregar-pelicula');
    const contenedorPeliculas = document.getElementById('contenedor-peliculas');
    let   contadorPeliculas   = 1;

    checkboxPeliculas.addEventListener('change', function () {
      if (this.checked) {
        btnAgregarPelicula.style.display = 'flex';
      } else {
        btnAgregarPelicula.style.display = 'none';
        const items = contenedorPeliculas.querySelectorAll('.item-registro');
        items.forEach((item, index) => {
          if (index > 0) item.remove();
        });
        contadorPeliculas = 1;
      }
    });

    btnAgregarPelicula.addEventListener('click', function () {
      contadorPeliculas++;
      const nuevoItem = document.createElement('div');
      nuevoItem.className = 'item-registro';
      nuevoItem.dataset.index = contadorPeliculas - 1;
      nuevoItem.innerHTML = `
        <div class="item-header">
          <h3>Película #${contadorPeliculas}</h3>
          <button type="button" class="btn-eliminar" onclick="eliminarItem(this)">
            <i class="fas fa-trash"></i>
          </button>
        </div>
        <input type="text" name="titulo[]" placeholder="Título de la película *" required>
        <input type="text" name="categoria[]" placeholder="Categoría (acción, drama, comedia...)">
        <input type="text" name="director[]" placeholder="Director">
        <label>Calificación (1 a 5):</label>
        <div class="calificacion-stars">
          <span class="star" data-value="1">&#9733;</span>
          <span class="star" data-value="2">&#9733;</span>
          <span class="star" data-value="3">&#9733;</span>
          <span class="star" data-value="4">&#9733;</span>
          <span class="star" data-value="5">&#9733;</span>
          <input type="hidden" name="rating_promedio[]" value="0">
        </div>
        <textarea name="descripcion[]" placeholder="Breve descripción o sinopsis..." rows="3"></textarea>
        <label>📸 Imagen de portada:</label>
        <input type="file" name="imagen[]" accept="image/*" required>
        <label>🎬 Enlace del trailer (YouTube):</label>
        <input type="url" name="video_url[]" placeholder="https://www.youtube.com/embed/...">
      `;
      contenedorPeliculas.appendChild(nuevoItem);
      inicializarEstrellas(nuevoItem.querySelector('.calificacion-stars'));
    });

    // ==== MODO MULTIPLE - MÚSICA ====
    const checkboxMusica   = document.getElementById('multiple-musica');
    const btnAgregarMusica = document.getElementById('agregar-musica');
    const contenedorMusica = document.getElementById('contenedor-musica');
    let   contadorMusica   = 1;

    checkboxMusica.addEventListener('change', function () {
      if (this.checked) {
        btnAgregarMusica.style.display = 'flex';
      } else {
        btnAgregarMusica.style.display = 'none';
        const items = contenedorMusica.querySelectorAll('.item-registro');
        items.forEach((item, index) => {
          if (index > 0) item.remove();
        });
        contadorMusica = 1;
      }
    });

    btnAgregarMusica.addEventListener('click', function () {
      contadorMusica++;
      const nuevoItem = document.createElement('div');
      nuevoItem.className = 'item-registro';
      nuevoItem.dataset.index = contadorMusica - 1;
      nuevoItem.innerHTML = `
        <div class="item-header">
          <h3>Canción #${contadorMusica}</h3>
          <button type="button" class="btn-eliminar" onclick="eliminarItem(this)">
            <i class="fas fa-trash"></i>
          </button>
        </div>
        <input type="text" name="titulo[]" placeholder="Título de la canción *" required>
        <input type="text" name="genero[]" placeholder="Género (pop, rock, balada...)">
        <input type="text" name="artista[]" placeholder="Artista o banda">
        <textarea name="descripcion[]" placeholder="Breve descripción o notas..." rows="3"></textarea>
        <label>📸 Imagen de portada:</label>
        <input type="file" name="imagen[]" accept="image/*" required>
        <label>🎵 Enlace del video (YouTube):</label>
        <input type="url" name="video_url[]" placeholder="https://www.youtube.com/embed/...">
      `;
      contenedorMusica.appendChild(nuevoItem);
    });

    // Eliminar item (película o canción)
    function eliminarItem(btn) {
      const item = btn.closest('.item-registro');
      const contenedor = item.parentElement;
      item.remove();

      const h3s = contenedor.querySelectorAll('.item-registro h3');
      h3s.forEach((h3, index) => {
        if (h3.textContent.includes('Película')) {
          h3.textContent = `Película #${index + 1}`;
        } else {
          h3.textContent = `Canción #${index + 1}`;
        }
      });
    }

    // ==== ESTRELLAS DE RATING ====
    function inicializarEstrellas(container) {
      const stars = container.querySelectorAll('.star');
      const input = container.querySelector('input[type="hidden"]');

      stars.forEach(star => {
        star.addEventListener('click', () => {
          const value = parseInt(star.getAttribute('data-value'));
          input.value = value;

          stars.forEach(s => s.classList.remove('filled'));
          for (let i = 0; i < value; i++) {
            stars[i].classList.add('filled');
          }
        });
      });
    }

    // Inicializar estrellas del primer item
    document.querySelectorAll('.calificacion-stars').forEach(inicializarEstrellas);
  </script>

</body>
</html>
