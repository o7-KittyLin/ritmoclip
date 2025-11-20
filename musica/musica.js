document.addEventListener('DOMContentLoaded', () => {
  // ==========================
  // 1. Aviso inicial
  // ==========================
  const avisoBox = document.getElementById('avisoBox');
  const btnAceptar = document.getElementById('btnAceptar');

  if (!avisoBox || !btnAceptar) return;

  const AVISO_KEY = 'avisoMusicaVisto';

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
  // 3. Detalles de cada canción
  // ==========================
  const cards = document.querySelectorAll('.musica-card');

  cards.forEach(card => {
    const titulo = card.querySelector('.titulo-card');
    const detalles = card.querySelector('.detalles-card');
    const btnCerrar = card.querySelector('.cerrar-card');

    if (titulo && detalles) {
      titulo.addEventListener('click', () => {
        // Cerrar las demás
        cards.forEach(c => {
          if (c !== card) c.classList.remove('active');
        });
        card.classList.toggle('active');

        if (card.classList.contains('active')) {
          setTimeout(() => {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }, 150);
        }
      });
    }

    if (btnCerrar) {
      btnCerrar.addEventListener('click', e => {
        e.stopPropagation();
        card.classList.remove('active');
      });
    }
  });

  // ESC para cerrar
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      cards.forEach(card => card.classList.remove('active'));
    }
  });

  // ==========================
  // 4. Filtro por género (case-insensitive)
  // ==========================
  const selectGenero = document.getElementById('generoFiltro');
  const btnLimpiar = document.getElementById('btnLimpiar');
  const gridMusica = document.querySelector('.musica-grid');

  function aplicarFiltro() {
    if (!selectGenero || !gridMusica) return;

    // Normalizamos el valor del select
    const generoSeleccionado = (selectGenero.value || '').trim().toLowerCase();
    let visibles = 0;

    cards.forEach(card => {
      // Normalizamos el género de la card
      const genCard = (card.dataset.genero || '').trim().toLowerCase();

      if (generoSeleccionado === 'todos' || genCard === generoSeleccionado) {
        card.style.display = '';
        visibles++;
      } else {
        card.style.display = 'none';
        card.classList.remove('active');
      }
    });

    let noResultados = document.querySelector('.no-resultados');

    if (!noResultados) {
      noResultados = document.createElement('div');
      noResultados.className = 'no-resultados';
      noResultados.innerHTML = `
        <i class="fas fa-search"></i>
        <p>No se encontró música con el filtro seleccionado.</p>
      `;
      gridMusica.appendChild(noResultados);
    }

    noResultados.style.display = visibles === 0 ? 'block' : 'none';
  }

  if (selectGenero) {
    selectGenero.addEventListener('change', aplicarFiltro);
  }

  if (btnLimpiar && selectGenero) {
    btnLimpiar.addEventListener('click', () => {
      selectGenero.value = 'todos';
      aplicarFiltro();
    });
  }

  // Aplicar filtro al cargar
  aplicarFiltro();

  // ==========================
  // 5. Notificaciones (bottom center)
  // ==========================
  let notifTimeout;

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

    clearTimeout(notifTimeout);
    notifTimeout = setTimeout(() => {
      notif.classList.remove('show');
    }, 3000);
  }

  // ==========================
  // 6. Likes (favoritos) SOLO usuario
  // ==========================
  const btnLikes = document.querySelectorAll('.btn-like');

  btnLikes.forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();

      const id = this.dataset.id;
      const tipo = this.dataset.tipo || 'musica';
      if (!id) return;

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
              mostrarNotificacion('Canción agregada a favoritos correctamente 💖', 'success');
            } else {
              this.classList.remove('liked');
              if (icon) {
                icon.classList.remove('fas');
                icon.classList.add('far');
              }
              this.title = 'Agregar a favoritos';
              mostrarNotificacion('Canción eliminada de favoritos 💔', 'success');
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
