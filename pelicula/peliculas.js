document.addEventListener('DOMContentLoaded', () => {
  // ==========================
  // 1. Aviso inicial "Haz clic en el título..."
  // ==========================
  const avisoBox = document.getElementById('avisoBox');
  const btnAceptar = document.getElementById('btnAceptar');

  if (!avisoBox || !btnAceptar) return;

  const AVISO_KEY = 'avisoPeliculasVisto';

  // Si NO lo ha visto, mostrarlo
  if (!localStorage.getItem(AVISO_KEY)) {
    avisoBox.style.display = 'flex';
  }

  btnAceptar.addEventListener('click', () => {
    avisoBox.style.display = 'none';
    localStorage.setItem(AVISO_KEY, '1');
  });



  // ==========================
  // 2. Carrusel "Más populares"
  // ==========================
  const track = document.querySelector('.carrusel-track');
  const slides = track ? Array.from(track.children) : [];
  const prevBtn = document.querySelector('.carrusel .prev');
  const nextBtn = document.querySelector('.carrusel .next');

  let currentIndex = 0;

  function actualizarCarrusel() {
    if (!track || slides.length === 0) return;
    const offset = -currentIndex * 100;
    track.style.transform = `translateX(${offset}%)`;
  }

  if (track && slides.length > 0) {
    // Asegurar que el primer slide se vea
    actualizarCarrusel();
  }

  if (prevBtn && nextBtn && slides.length > 1) {
    prevBtn.addEventListener('click', () => {
      currentIndex = (currentIndex - 1 + slides.length) % slides.length;
      actualizarCarrusel();
    });

    nextBtn.addEventListener('click', () => {
      currentIndex = (currentIndex + 1) % slides.length;
      actualizarCarrusel();
    });
  }

  // ==========================
  // 3. Detalles de película (acordeón)
  // ==========================
  const tarjetas = document.querySelectorAll('.pelicula-card');

  tarjetas.forEach(card => {
    const titulo = card.querySelector('.titulo-card');
    const detalles = card.querySelector('.detalles-card');
    const btnCerrar = card.querySelector('.cerrar-card');

    if (titulo && detalles) {
      titulo.addEventListener('click', () => {
        // Cerrar cualquier otra tarjeta abierta
        tarjetas.forEach(c => {
          if (c !== card) c.classList.remove('active');
        });

        // Alternar esta
        card.classList.toggle('active');
      });
    }

    if (btnCerrar) {
      btnCerrar.addEventListener('click', (e) => {
        e.stopPropagation();
        card.classList.remove('active');
      });
    }
  });

  // ==========================
  // 4. Filtro por categoría (case-insensitive)
  // ==========================
  const selectCategoria = document.getElementById('categoriaFiltro');
  const btnLimpiar = document.getElementById('btnLimpiar');
  const gridPeliculas = document.querySelector('.peliculas-grid');

  function aplicarFiltro() {
    if (!selectCategoria || !gridPeliculas) return;

    const categoriaSel = (selectCategoria.value || '').trim().toLowerCase();
    let visibles = 0;

    tarjetas.forEach(card => {
      const catCard = (card.dataset.categoria || '').trim().toLowerCase();

      if (categoriaSel === 'todas' || catCard === categoriaSel) {
        card.style.display = '';
        visibles++;
      } else {
        card.style.display = 'none';
      }
    });

    // Manejar mensaje "sin resultados"
    let noResultados = document.querySelector('.no-resultados');

    if (!noResultados) {
      noResultados = document.createElement('div');
      noResultados.className = 'no-resultados';
      noResultados.innerHTML = `
        <i class="fas fa-search"></i>
        <p>No se encontraron películas para este filtro.</p>
      `;
      gridPeliculas.appendChild(noResultados);
    }

    noResultados.style.display = visibles === 0 ? 'block' : 'none';
  }

  if (selectCategoria) {
    selectCategoria.addEventListener('change', aplicarFiltro);
  }

  if (btnLimpiar && selectCategoria) {
    btnLimpiar.addEventListener('click', () => {
      selectCategoria.value = 'todas';
      aplicarFiltro();
    });
  }

  // Aplicar una vez por si acaso
  aplicarFiltro();

  // ==========================
  // 5. Notificaciones (bottom center)
  // ==========================
  let notificacionTimeout;

  function mostrarNotificacion(mensaje, tipo = 'success') {
    let notif = document.querySelector('.notificacion');
    if (!notif) {
      notif = document.createElement('div');
      notif.className = 'notificacion';
      document.body.appendChild(notif);
    }

    notif.className = `notificacion ${tipo === 'error' ? 'notif-error' : 'notif-success'}`;
    notif.innerHTML = `
      <i class="fas ${tipo === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'}"></i>
      <span>${mensaje}</span>
    `;

    notif.classList.add('show');

    clearTimeout(notificacionTimeout);
    notificacionTimeout = setTimeout(() => {
      notif.classList.remove('show');
    }, 3000);
  }

  // ==========================
  // 6. Likes (favoritos)
  // ==========================
  const btnLikes = document.querySelectorAll('.btn-like');

  btnLikes.forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.stopPropagation(); // evitar abrir/cerrar card al dar like

      const id = this.dataset.id;
      const tipo = this.dataset.tipo;

      if (!id || !tipo) return;

      fetch('toggle_like.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ id, tipo })
      })
        .then(res => {
          if (!res.ok) {
            if (res.status === 401) {
              mostrarNotificacion('Debes iniciar sesión para guardar favoritos.', 'error');
            } else {
              mostrarNotificacion('Ocurrió un error al procesar la solicitud.', 'error');
            }
            return null;
          }
          return res.json();
        })
        .then(data => {
          if (!data) return;

          if (data.success) {
            const icon = this.querySelector('i');

            if (data.liked) {
              this.classList.add('liked');
              if (icon) {
                icon.classList.remove('far');
                icon.classList.add('fas');
              }
              this.title = 'Quitar de favoritos';
              mostrarNotificacion('Película agregada a favoritos correctamente 💖', 'success');
            } else {
              this.classList.remove('liked');
              if (icon) {
                icon.classList.remove('fas');
                icon.classList.add('far');
              }
              this.title = 'Agregar a favoritos';
              mostrarNotificacion('Película eliminada de favoritos 💔', 'success');
            }
          } else {
            mostrarNotificacion(data.message || 'Ocurrió un error al procesar la solicitud.', 'error');
          }
        })
        .catch(() => {
          mostrarNotificacion('Error de conexión. Intenta de nuevo.', 'error');
        });
    });
  });
});
