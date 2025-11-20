document.addEventListener('DOMContentLoaded', () => {
  const botonesQuitar = document.querySelectorAll('.btn-quitar');

  // Notificación reutilizable (como en pelis/música)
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

  botonesQuitar.forEach(btn => {
    btn.addEventListener('click', function () {
      const id   = this.dataset.id;
      const tipo = this.dataset.tipo;
      const card = this.closest('.card-favorito');

      if (!id || !tipo || !card) return;

      if (!confirm('¿Quieres quitar este elemento de tus favoritos?')) {
        return;
      }

      fetch('procesar_like.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: `id_referencia=${encodeURIComponent(id)}&tipo=${encodeURIComponent(tipo)}&accion=remove`
      })
        .then(res => res.json())
        .then(data => {
          if (!data || !data.success) {
            mostrarNotificacion(data?.message || 'Error al quitar de favoritos.', 'error');
            return;
          }

          // Animación y eliminación visual
          card.style.animation = 'fadeOut 0.3s ease forwards';
          setTimeout(() => {
            const seccion = card.closest('.seccion-favoritos');
            const grid = seccion.querySelector('.grid-favoritos');

            card.remove();

            // Actualizar contador del título
            const badge = seccion.querySelector('.badge-contador');
            if (badge) {
              const actual = parseInt(badge.textContent.trim(), 10) || 0;
              badge.textContent = Math.max(actual - 1, 0);
            }

            // Si ya no quedan tarjetas, mostrar estado vacío
            if (grid && grid.children.length === 0) {
              const isPeli = tipo === 'pelicula';
              const icono = isPeli ? 'film' : 'music';
              const textoTipo = isPeli ? 'películas' : 'música';
              const href = isPeli 
                ? '../pelicula/ver_peliculas.php' 
                : '../musica/ver_musica.php';

              grid.parentElement.innerHTML = `
                <div class="vacio">
                  <i class="fas fa-${icono} fa-3x"></i>
                  <p>No tienes ${textoTipo} favoritas aún</p>
                  <a href="${href}" class="btn-ir">Explorar ${textoTipo}</a>
                </div>
              `;
            }

            mostrarNotificacion('Eliminado de tus favoritos 💔', 'success');
          }, 280);
        })
        .catch(err => {
          console.error(err);
          mostrarNotificacion('Error de conexión. Intenta nuevamente.', 'error');
        });
    });
  });

  console.log('💖 RitmoClip - Favoritos listo');
});
