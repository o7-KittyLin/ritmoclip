<?php
session_start();
require_once '../conexion.php';

// Datos básicos de sesión
$nombre_usuario = $_SESSION['usuario'] ?? '';
$rol = $_SESSION['rol'] ?? 'Usuario';

// 🐱 Emojis de gato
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

$gato_emoji = '';
$gato_nombre = '';

// Solo usuarios normales tienen guardián gato
if (isset($_SESSION['usuario_id']) && $rol !== 'admin') {
    if (!isset($_SESSION['gato_emoji'])) {
        $emoji_keys = array_keys($gatos);
        $_SESSION['gato_emoji'] = $emoji_keys[array_rand($emoji_keys)];
    }

    $gato_emoji = $_SESSION['gato_emoji'];
    $gato_nombre = $gatos[$gato_emoji];
}

// Películas más populares (top 4, solo si tienen > 20 likes)
$sql_carrusel = "SELECT p.*, COUNT(l.id) AS total_likes 
                 FROM peliculas p 
                 LEFT JOIN likes l 
                    ON p.id = l.id_referencia 
                   AND l.tipo = 'pelicula'
                 GROUP BY p.id
                 HAVING total_likes > 20
                 ORDER BY total_likes DESC, p.fecha_subida DESC 
                 LIMIT 4";
$resultado_carrusel = $conn->query($sql_carrusel);

// Catálogo completo
$sql_catalogo = "SELECT * FROM peliculas ORDER BY titulo ASC";
$resultado_catalogo = $conn->query($sql_catalogo);

// Total de pelis para el contador
$total_peliculas = $resultado_catalogo ? $resultado_catalogo->num_rows : 0;

// Likes del usuario (solo si NO es admin)
$likes_usuario = [];
if (isset($_SESSION['usuario_id']) && $rol !== 'admin') {
    $sql_likes = "SELECT id_referencia 
                  FROM likes 
                  WHERE id_usuario = ? 
                    AND tipo = 'pelicula'";
    $stmt_likes = $conn->prepare($sql_likes);
    $stmt_likes->bind_param("i", $_SESSION['usuario_id']);
    $stmt_likes->execute();
    $resultado_likes = $stmt_likes->get_result();
    while ($like = $resultado_likes->fetch_assoc()) {
        $likes_usuario[] = $like['id_referencia'];
    }
    $stmt_likes->close();
}

// Categorías para el filtro (se normalizan en minúscula pero se muestran con el texto original)
$sql_categorias = "SELECT DISTINCT categoria 
                   FROM peliculas 
                   WHERE categoria IS NOT NULL 
                     AND categoria != '' 
                   ORDER BY categoria";
$resultado_categorias = $conn->query($sql_categorias);

// Array con todas las pelis + comentarios, para el modal
$peliculasArray = [];

$stmt = $conn->prepare("SELECT * FROM peliculas ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();

while ($fila = $result->fetch_assoc()) {

    $stmt2 = $conn->prepare("
        SELECT c.*, u.nombre_usuario 
        FROM comentarios c
        LEFT JOIN usuarios u ON c.id_usuario = u.id
        WHERE tipo = 'pelicula' AND id_referencia = ?
        ORDER BY fecha DESC
    ");
    $stmt2->bind_param("i", $fila['id']);
    $stmt2->execute();
    $resComentarios = $stmt2->get_result();

    $comentarios = [];

    while ($c = $resComentarios->fetch_assoc()) {
        $comentarios[] = [
            'id'         => $c['id'],
            'usuario'    => $c['nombre_usuario'] ?? $c['nombre_anonimo'] ?? 'Anónimo',
            'contenido'  => $c['contenido'],
            'fecha'      => $c['fecha'],
            'id_usuario' => $c['id_usuario']
        ];
    }

    $fila['comentarios'] = $comentarios;

    $peliculasArray[] = $fila;
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width,initial-scale=1"/>
    <title>RitmoClip - Películas</title>
    <link rel="stylesheet" href="ver_peliculas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/png" href="../img/cinta2.png">
    <script src="peliculas.js" defer></script>
</head>
<body>
<div class="pagina">

    <!-- HEADER -->
    <header class="titulo-principal">
        <h1>🎬 RitmoClip 🎶</h1>
        <p class="subtitulo">Explora el catálogo de películas y arma tu próxima maratón</p>
    </header>

    <!-- NAV -->
    <nav class="menu">
        <ul class="menu-izq">
            <?php if (isset($_SESSION['usuario_id']) && isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <!-- ADMIN: vuelve al panel admin -->
                <li><a href="../panel_admin.php">Panel admin</a></li>
                <li><a href="../registro.php">Registrar contenido</a></li>
                <li><a href="../pelicula/ver_peliculas.php" class="activo">Películas</a></li>
                <li><a href="../musica/ver_musica.php">Música</a></li>
                <li><a href="../muro/muro.php">Muro</a></li>

            <?php elseif (isset($_SESSION['usuario_id'])): ?>
                <!-- USUARIO NORMAL -->
                <li><a href="../panel_usuario.php">Panel</a></li>
                <li><a href="../pelicula/ver_peliculas.php" class="activo">Películas</a></li>
                <li><a href="../musica/ver_musica.php">Música</a></li>
                <li><a href="../favoritos/favoritos.php">Favoritos</a></li>
                <li><a href="../muro/muro.php">Muro</a></li>

            <?php else: ?>
                <!-- Invitado -->
                <li><a href="../inicio.html">Inicio</a></li>
                <li><a href="../pelicula/ver_peliculas.php" class="activo">Películas</a></li>
                <li><a href="../musica/ver_musica.php">Música</a></li>
                <li><a href="../muro/muro.php">Muro</a></li>

            <?php endif; ?>
        </ul>

        <?php if (isset($_SESSION['usuario_id'])): ?>

            <?php if ($rol === 'admin'): ?>
                <!-- ADMIN -->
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
                <!-- USUARIO NORMAL - con gatito y favoritos -->
                <div class="usuario-info">
                    <div class="usuario-avatar">
                        <span class="emoji-gato"><?php echo $gato_emoji; ?></span>
                    </div>
                    <div class="usuario-texto">
                        <span class="usuario-nombre"><?php echo htmlspecialchars($nombre_usuario); ?></span>
                        <span class="usuario-rol"><?php echo htmlspecialchars($rol); ?></span>
                    </div>

                    <a href="../favoritos/favoritos.php" class="btn-logout" title="Ir a favoritos">
                        <i class="fas fa-heart"></i>
                    </a>

                    <a href="../logout.php" class="btn-logout" title="Cerrar sesión">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- Invitado -->
            <a href="../login/login.php" class="icono-login" title="Iniciar sesión">
                <i class="fa-regular fa-circle-user"></i>
            </a>
        <?php endif; ?>

    </nav>

    <!-- CABECERA DE SECCIÓN -->
    <section class="seccion-peliculas">
        <div class="seccion-peliculas-card">
            <div class="seccion-header">
                <div class="seccion-titulos">
            <span class="seccion-chip">
              <i class="fas fa-film"></i> Catálogo de películas
            </span>
                    <h2>Películas</h2>
                    <p class="seccion-descripcion">
                        Explora por categoría, descubre nuevos títulos y guarda tus favoritas con un solo clic.
                    </p>
                </div>
                <div class="contador-peliculas">
                    <span class="contador-label">En catálogo</span>
                    <span class="contador-pill">
                      <i class="fas fa-ticket-alt"></i>
                      <strong><?php echo $total_peliculas; ?></strong>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN MÁS POPULARES -->
    <section class="mas-vistos">
        <div class="seccion-titulo-wrap">
            <h2 class="seccion-titulo">🔥 Más populares</h2>
            <p class="seccion-sub">Basado en los likes de la comunidad</p>
        </div>

        <div class="carrusel">
            <div class="carrusel-btn prev-btn">
                <button class="prev" aria-label="Anterior">
                    <img src="../img/tiquete.png" alt="Anterior">
                </button>
                <span class="btn-label">Atrás</span>
            </div>

            <div class="carrusel-viewport">
                <div class="carrusel-track">
                    <?php if ($resultado_carrusel && $resultado_carrusel->num_rows > 0): ?>
                        <?php while ($pelicula = $resultado_carrusel->fetch_assoc()): ?>
                            <article class="slide">
                                <img src="<?php echo htmlspecialchars($pelicula['imagen_url'] ?: '../img/placeholder.jpg'); ?>"
                                     alt="<?php echo htmlspecialchars($pelicula['titulo']); ?>"
                                     onerror="this.src='../img/placeholder.jpg'">

                                <div class="slide-info">
                                    <h3><?php echo htmlspecialchars($pelicula['titulo']); ?></h3>
                                    <p class="meta">
                                        <span><strong>Categoría:</strong> <?php echo htmlspecialchars($pelicula['categoria'] ?? 'Sin categoría'); ?></span>
                                        <span><strong>Director:</strong> <?php echo htmlspecialchars($pelicula['director'] ?? 'Desconocido'); ?></span>
                                    </p>
                                    <p class="slide-descripcion">
                                        <?php echo htmlspecialchars(substr($pelicula['descripcion'] ?? 'Sin descripción', 0, 200)) . '...'; ?>
                                    </p>
                                    <?php if (isset($pelicula['total_likes']) && $pelicula['total_likes'] > 0): ?>
                                        <p class="likes-count">
                                            <i class="fas fa-heart"></i> <?php echo $pelicula['total_likes']; ?> likes
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <article class="slide">
                            <div class="no-data">
                                <i class="fas fa-film"></i>
                                <p>Aún no hay películas populares. Dale like a tus favoritas para que aparezcan
                                    aquí.</p>
                                <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                                    <a href="../registro.php" class="btn-agregar">Agregar películas</a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endif; ?>
                </div>
            </div>

            <div class="carrusel-btn next-btn">
                <button class="next" aria-label="Siguiente">
                    <img src="../img/tiquete.png" alt="Siguiente">
                </button>
                <span class="btn-label">Siguiente</span>
            </div>
        </div>
    </section>

    <!-- FILTROS -->
    <section class="filtro">
        <div class="filtro-item">
            <label for="categoriaFiltro">Filtrar por categoría:</label>
            <select id="categoriaFiltro">
                <option value="todas">Todas</option>
                <?php
                if ($resultado_categorias && $resultado_categorias->num_rows > 0) {
                    $vistos = [];
                    while ($cat = $resultado_categorias->fetch_assoc()) {
                        if (!empty($cat['categoria'])) {
                            $original = trim($cat['categoria']);
                            $key = strtolower($original);

                            if (in_array($key, $vistos, true)) {
                                continue;
                            }
                            $vistos[] = $key;

                            echo '<option value="' . htmlspecialchars($key) . '">' .
                                    htmlspecialchars($original) .
                                 '</option>';
                        }
                    }
                }
                ?>
            </select>
        </div>

        <button id="btnLimpiar" class="btn-limpiar">
            <i class="fas fa-redo"></i> Limpiar filtros
        </button>
    </section>

    <!-- CATÁLOGO COMPLETO -->
    <section class="peliculas">
        <div class="seccion-titulo-wrap">
            <h2 class="seccion-titulo">📚 Catálogo completo</h2>
            <p class="seccion-sub">Haz clic en el título de cada película para ver más detalles y el trailer.</p>
        </div>

        <div class="peliculas-grid">
            <?php
            if ($resultado_catalogo && $resultado_catalogo->num_rows > 0) {
                while ($pelicula = $resultado_catalogo->fetch_assoc()) {
                    $categoriaNormalizada = strtolower(trim($pelicula['categoria'] ?? ''));
                    ?>
                    <div class="pelicula-card"
                         data-categoria="<?php echo htmlspecialchars($categoriaNormalizada); ?>"
                         data-id="<?php echo $pelicula['id']; ?>">

                        <!-- Título -->
                        <h3 class="titulo-card"><?php echo htmlspecialchars($pelicula['titulo']); ?></h3>

                        <!-- Botón editar SOLO admin -->
                        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                            <a href="../pelicula/editar_pelicula.php?id=<?php echo $pelicula['id']; ?>"
                               class="btn-edit"
                               title="Editar película">
                                <i class="fas fa-pen"></i>
                            </a>
                        <?php endif; ?>

                        <!-- Botón like SOLO usuario normal logueado -->
                        <?php if (isset($_SESSION['usuario_id']) && (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin')): ?>
                            <button class="btn-like <?php echo in_array($pelicula['id'], $likes_usuario) ? 'liked' : ''; ?>"
                                    data-id="<?php echo $pelicula['id']; ?>"
                                    data-tipo="pelicula"
                                    title="<?php echo in_array($pelicula['id'], $likes_usuario) ? 'Quitar de favoritos' : 'Agregar a favoritos'; ?>">
                                <i class="<?php echo in_array($pelicula['id'], $likes_usuario) ? 'fas' : 'far'; ?> fa-heart"></i>
                            </button>
                        <?php endif; ?>

                        <!-- Detalles -->
                        <div class="detalles-card">
                            <button class="cerrar-card" aria-label="Cerrar">✖</button>

                            <img src="<?php echo htmlspecialchars($pelicula['imagen_url'] ?: '../img/placeholder.jpg'); ?>"
                                 alt="<?php echo htmlspecialchars($pelicula['titulo']); ?>"
                                 onerror="this.src='../img/placeholder.jpg'">

                            <p>
                                <strong>Categoría:</strong> <?php echo htmlspecialchars($pelicula['categoria'] ?? 'Sin categoría'); ?>
                            </p>
                            <p>
                                <strong>Director:</strong> <?php echo htmlspecialchars($pelicula['director'] ?? 'Desconocido'); ?>
                            </p>
                            <p><strong>Calificación:</strong>
                                <span class="stars">
                    <?php
                    $promedio = is_numeric($pelicula['rating_promedio']) ? floatval($pelicula['rating_promedio']) : 0;
                    $promedio = max(0, min(5, $promedio)); // clamp 0-5
                    $maxEstrellas = 5;

                    $estrellasLlenas = floor($promedio);
                    $estrellasMedias = ($promedio - $estrellasLlenas) >= 0.5 ? 1 : 0;
                    $estrellasVacias = $maxEstrellas - $estrellasLlenas - $estrellasMedias;

                    for ($i = 0; $i < $estrellasLlenas; $i++) {
                        echo '<span class="star filled">&#9733;</span>';
                    }
                    if ($estrellasMedias) {
                        echo '<span class="star half">&#9733;</span>';
                    }
                    for ($i = 0; $i < $estrellasVacias; $i++) {
                        echo '<span class="star">&#9733;</span>';
                    }
                    ?>
                  </span>
                            </p>
                            <p><?php echo htmlspecialchars($pelicula['descripcion'] ?? 'Sin descripción'); ?></p>

                            <div class="detalle-botones">
                                <?php if (!empty($pelicula['video_url'])): ?>
                                    <div class="video-container">
                                        <a href="<?php echo htmlspecialchars($pelicula['video_url']); ?>"
                                           target="_blank"
                                           class="btn-ver-video">
                                            <i class="fas fa-play-circle"></i> Ver trailer
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <a href="javascript:void(0);" class="btn-comentar" data-id="<?php echo $pelicula['id']; ?>">
                                    <i class="fas fa-comment-dots"></i> Comentar
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<div class="no-peliculas">';
                echo '<i class="fas fa-film fa-3x"></i>';
                echo '<p>No hay películas en el catálogo</p>';
                if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin') {
                    echo '<a href="../registro.php" class="btn-agregar">Agregar películas</a>';
                }
                echo '</div>';
            }
            ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="site-footer">
        <p>🎬 RitmoClip - Cine y música para todos desde 2025</p>
    </footer>

    <!-- AVISO -->
    <div class="aviso" id="avisoBox" role="dialog" aria-modal="true" aria-labelledby="avisoTitle">
        <div class="aviso-content">
            <p id="avisoTitle">👉 Haz clic en el título de cada película para ver más información.</p>
            <button id="btnAceptar" class="btn-aceptar">Entendido</button>
        </div>
    </div>

</div>

<!-- Modal único -->
<div id="modal-comentarios" class="modal">
    <div class="modal-contenido">
        <span class="cerrar" onclick="cerrarModal()">&times;</span>

        <!-- Aquí se cargará la película y comentarios dinámicamente -->
        <div id="modal-dinamico"></div>
    </div>
</div>

<script>
    // Abrir modal desde los botones "Comentar"
    document.querySelectorAll('.btn-comentar').forEach(btn => {
        btn.addEventListener('click', () => {
            const idPelicula = btn.dataset.id;
            abrirModal(idPelicula);
        });
    });

    function abrirModal(idPelicula) {
        const modal = document.getElementById('modal-comentarios');
        modal.style.display = 'block';

        // Usamos el array ya construido en PHP
        const peliculas = <?php echo json_encode($peliculasArray); ?>;

        // Buscar la película específica
        const pelicula = peliculas.find(p => p.id == idPelicula);

        // Obtener comentarios ACTUALIZADOS por AJAX
        fetch('../obtener_comentarios.php?tipo=pelicula&id=' + idPelicula)
            .then(res => res.json())
            .then(data => {
                if (!data.ok) {
                    console.error('Error en la API de comentarios');
                    return;
                }

                // Reemplazar comentarios por los actualizados
                pelicula.comentarios = data.comentarios;

                renderModal(pelicula);
            })
            .catch(err => console.error('Error obteniendo comentarios: ', err));
    }

    function renderModal(pelicula) {
        let html = `
        <h2 class="modal-titulo">${pelicula.titulo}</h2>
        <img class="modal-imagen" src="${pelicula.imagen_url}" alt="${pelicula.titulo}" style="width:100%;max-height:250px;object-fit:cover;">
        <p class="modal-director"><strong>Director:</strong> ${pelicula.director || 'Desconocido'}</p>
        <p class="modal-calificacion"><strong>Calificación:</strong>
            <span class="stars modal-estrellas">
            ${(() => {
                const maxEstrellas = 5;
                const promedio = (() => {
                    const p = parseFloat(pelicula.rating_promedio);
                    if (Number.isNaN(p)) return 0;
                    return Math.min(5, Math.max(0, p));
                })();
                let estrellasLlenas = Math.floor(promedio);
                let estrellasMedias = (promedio - estrellasLlenas) >= 0.5 ? 1 : 0;
                let estrellasVacias = maxEstrellas - estrellasLlenas - estrellasMedias;
                let estrellasHTML = '';

                for (let i = 0; i < estrellasLlenas; i++) {
                    estrellasHTML += '<span class="star filled">&#9733;</span>';
                }
                if (estrellasMedias) {
                    estrellasHTML += '<span class="star half">&#9733;</span>';
                }
                for (let i = 0; i < estrellasVacias; i++) {
                    estrellasHTML += '<span class="star">&#9733;</span>';
                }
                return estrellasHTML;
            })()}
            </span>
        </p>
        <p class="modal-descripcion">${pelicula.descripcion}</p>
        <hr>
        <div id="modal-comentarios-lista" class="modal-comentarios-lista">
        `;

        const usuarioLogueadoId = <?php echo isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : 'null'; ?>;

        if (pelicula.comentarios && pelicula.comentarios.length > 0) {
            pelicula.comentarios.forEach(c => {
                html += `
                <div class="modal-div-comentario">
                    <strong class="modal-usuario-comentario">${c.usuario}</strong>
                    <small class="modal-fecha-comentario">${c.fecha}</small>
                    <p class="modal-texto-comentario">${c.contenido}</p>
                    ${c.id_usuario == usuarioLogueadoId ? `
                    <div class="modal-comentario-botones" style="margin-top:8px; display:flex; gap:6px;">
                        <button class="modal-boton-editar" data-id="${c.id}">✏️ Editar</button>
                        <button class="modal-boton-borrar" data-id="${c.id}">🗑️ Borrar</button>
                    </div>` : ''}
                </div>
            `;
            });
        } else {
            html += '<p class="modal-no-comentarios">No hay comentarios aún.</p>';
        }

        // Solo mostrar formulario si hay usuario logueado
        if (usuarioLogueadoId !== null) {
            html += `
            </div><hr>
            <div id="modal-comentario-form" class="modal-formulario-comentarios">
                <form id="form-comentario">
                    <input type="hidden" name="tipo" value="pelicula">
                    <input type="hidden" name="id_referencia" value="${pelicula.id}">
                    <textarea name="contenido" placeholder="Escribe tu comentario..." required class="modal-textarea-contenido-comentario"></textarea>
                    <button type="submit" class="modal-boton-enviar-comentario">Enviar comentario</button>
                </form>
            </div>
        `;
        } else {
            html += `</div>`;
        }

        document.getElementById('modal-dinamico').innerHTML = html;

        const form = document.getElementById('form-comentario');
        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(form);

                fetch('../procesar_comentario.php', {
                    method: 'POST',
                    body: formData
                }).then(res => res.json()).then(data => {
                    if (data.success) {
                        const lista = document.getElementById('modal-comentarios-lista');
                        const noComentarios = lista.querySelector('.modal-no-comentarios');
                        if (noComentarios) noComentarios.remove();

                        const nuevoComentario = document.createElement('div');
                        nuevoComentario.className = 'modal-div-comentario';
                        nuevoComentario.innerHTML = `
                            <div class="modal-usuario-comentario">
                                ${data.usuario}
                                <span class="modal-fecha-comentario">${data.fecha}</span>
                            </div>
                            <div class="modal-texto-comentario">
                                ${data.contenido}
                            </div>
                            <div class="modal-comentario-botones" style="margin-top:8px; display:flex; gap:6px;">
                                <button class="modal-boton-editar" data-id="${data.id_comentario}">✏️ Editar</button>
                                <button class="modal-boton-borrar" data-id="${data.id_comentario}">🗑️ Borrar</button>
                            </div>
                        `;
                        lista.prepend(nuevoComentario);
                        form.reset();
                    } else {
                        alert(data.error || 'Ocurrió un error');
                    }
                }).catch(err => console.error(err));
            });
        }
    }

    function cerrarModal() {
        document.getElementById('modal-comentarios').style.display = 'none';
    }

    window.onclick = function (event) {
        const modal = document.getElementById('modal-comentarios');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    }

    // Delegado para editar / borrar comentarios
    document.getElementById('modal-dinamico').addEventListener('click', async (e) => {
        const btn = e.target;
        const comentarioDiv = btn.closest('.modal-div-comentario');
        if (!comentarioDiv) return;

        // Editar
        if (btn.classList.contains('modal-boton-editar')) {
            const nuevoTexto = prompt("Editar comentario:", comentarioDiv.querySelector('.modal-texto-comentario').innerText);
            if (!nuevoTexto) return;

            const formData = new FormData();
            formData.append('id', btn.dataset.id);
            formData.append('contenido', nuevoTexto);

            try {
                const res = await fetch('../editar_comentario.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    comentarioDiv.querySelector('.modal-texto-comentario').innerText = data.contenido;
                } else {
                    alert(data.error || 'Error al actualizar comentario');
                }
            } catch (err) {
                console.error(err);
            }
        }

        // Borrar
        if (btn.classList.contains('modal-boton-borrar')) {
            if (!confirm("¿Seguro que quieres borrar este comentario?")) return;

            const formData = new FormData();
            formData.append('id_comentario', btn.dataset.id);

            try {
                const res = await fetch('../borrar_comentario.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    comentarioDiv.remove();
                } else {
                    alert(data.error || 'Error al borrar comentario');
                }
            } catch (err) {
                console.error(err);
            }
        }
    });
</script>

</body>
</html>

<?php
$conn->close();
?>
