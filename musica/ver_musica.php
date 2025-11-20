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

// 🎵 Música más popular (top 4 para el carrusel, solo si tienen > 20 likes)
$sql_carrusel = "SELECT m.*, COUNT(l.id) AS total_likes
                 FROM musica m
                 LEFT JOIN likes l 
                    ON m.id = l.id_referencia 
                   AND l.tipo = 'musica'
                 GROUP BY m.id
                 HAVING total_likes > 20
                 ORDER BY total_likes DESC, m.fecha_subida DESC
                 LIMIT 4";
$resultado_carrusel = $conn->query($sql_carrusel);

// 🎵 Catálogo completo
$sql_catalogo = "SELECT * FROM musica ORDER BY titulo ASC";
$resultado_catalogo = $conn->query($sql_catalogo);

// Total de canciones para el contador
$total_musica = $resultado_catalogo ? $resultado_catalogo->num_rows : 0;

// Likes del usuario (solo si NO es admin)
$likes_usuario = [];
if (isset($_SESSION['usuario_id']) && $rol !== 'admin') {
    $sql_likes = "SELECT id_referencia 
                  FROM likes 
                  WHERE id_usuario = ? 
                    AND tipo = 'musica'";
    $stmt_likes = $conn->prepare($sql_likes);
    $stmt_likes->bind_param("i", $_SESSION['usuario_id']);
    $stmt_likes->execute();
    $resultado_likes = $stmt_likes->get_result();
    while ($like = $resultado_likes->fetch_assoc()) {
        $likes_usuario[] = $like['id_referencia'];
    }
    $stmt_likes->close();
}

// Géneros para el filtro
$sql_generos = "SELECT DISTINCT genero 
                FROM musica 
                WHERE genero IS NOT NULL 
                  AND genero != '' 
                ORDER BY genero";
$resultado_generos = $conn->query($sql_generos);

$cancionesArray = [];

// Obtener todas las canciones
$stmt = $conn->prepare("SELECT * FROM musica ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();

while ($fila = $result->fetch_assoc()) {

    $stmt2 = $conn->prepare("
        SELECT c.*, u.nombre_usuario 
        FROM comentarios c
        LEFT JOIN usuarios u ON c.id_usuario = u.id
        WHERE tipo = 'musica' AND id_referencia = ?
        ORDER BY fecha DESC
    ");
    $stmt2->bind_param("i", $fila['id']);
    $stmt2->execute();
    $resComentarios = $stmt2->get_result();

    $comentarios = [];

    while ($c = $resComentarios->fetch_assoc()) {
        $comentarios[] = [
            'id'          => $c['id'],
            'usuario'     => $c['nombre_usuario'] ?? $c['nombre_anonimo'] ?? 'Anónimo',
            'contenido'   => $c['contenido'],
            'fecha'       => $c['fecha'],
            'id_usuario'  => $c['id_usuario']
        ];
    }

    $fila['comentarios'] = $comentarios;

    $cancionesArray[] = $fila;
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width,initial-scale=1"/>
    <title>RitmoClip - Música</title>
    <link rel="stylesheet" href="ver_musica.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/png" href="../img/cinta2.png">
    <script src="musica.js" defer></script>
</head>
<body>
<div class="pagina">

    <!-- HEADER -->
    <header class="titulo-principal">
        <h1>🎬 RitmoClip 🎶</h1>
        <p class="subtitulo">Explora el catálogo musical y arma tu próxima playlist</p>
    </header>

    <!-- NAV -->
    <nav class="menu">
        <ul class="menu-izq">
            <?php if (isset($_SESSION['usuario_id']) && isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                <!-- ADMIN: vuelve al panel admin -->
                <li><a href="../panel_admin.php">Panel admin</a></li>
                <li><a href="../registro.php">Registrar contenido</a></li>
                <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
                <li><a href="../musica/ver_musica.php" class="activo">Música</a></li>
                <li><a href="../muro/muro.php">Muro</a></li>

            <?php elseif (isset($_SESSION['usuario_id'])): ?>
                <!-- USUARIO NORMAL -->
                <li><a href="../panel_usuario.php">Panel</a></li>
                <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
                <li><a href="../musica/ver_musica.php" class="activo">Música</a></li>
                <li><a href="../favoritos/favoritos.php">Favoritos</a></li>
                <li><a href="../muro/muro.php">Muro</a></li>

            <?php else: ?>
                <!-- Invitado -->
                <li><a href="../inicio.html">Inicio</a></li>
                <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
                <li><a href="../musica/ver_musica.php" class="activo">Música</a></li>
                <li><a href="../muro/muro.php">Muro</a></li>

            <?php endif; ?>
        </ul>

        <?php if (isset($_SESSION['usuario_id'])): ?>

            <?php if ($rol === 'admin'): ?>
                <!-- ADMIN - igual que panel_admin -->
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
                <!-- USUARIO NORMAL - con gatito y acceso a favoritos -->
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
    <section class="seccion-musica">
        <div class="seccion-musica-card">
            <div class="seccion-header">
                <div class="seccion-titulos">
            <span class="seccion-chip">
              <i class="fas fa-music"></i> Catálogo musical
            </span>
                    <h2>Música</h2>
                    <p class="seccion-descripcion">
                        Explora por género, descubre nuevos artistas y guarda tus canciones favoritas con un solo clic.
                    </p>
                </div>
                <div class="contador-peliculas">
                    <span class="contador-label">En catálogo</span>
                    <span class="contador-pill">
              <i class="fas fa-headphones"></i>
              <strong><?php echo $total_musica; ?></strong>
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
                        <?php while ($cancion = $resultado_carrusel->fetch_assoc()): ?>
                            <article class="slide">
                                <img src="<?php echo htmlspecialchars($cancion['imagen_url'] ?: '../img/music-placeholder.jpg'); ?>"
                                     alt="<?php echo htmlspecialchars($cancion['titulo']); ?>"
                                     onerror="this.src='../img/music-placeholder.jpg'">

                                <div class="slide-info">
                                    <h3><?php echo htmlspecialchars($cancion['titulo']); ?></h3>
                                    <p class="meta">
                                        <span><strong>Género:</strong> <?php echo htmlspecialchars($cancion['genero'] ?? 'Sin género'); ?></span>
                                        <span><strong>Artista:</strong> <?php echo htmlspecialchars($cancion['artista'] ?? 'Desconocido'); ?></span>
                                    </p>
                                    <p class="slide-descripcion">
                                        <?php echo htmlspecialchars(substr($cancion['descripcion'] ?? 'Sin descripción', 0, 200)) . '...'; ?>
                                    </p>
                                    <?php if (isset($cancion['total_likes']) && $cancion['total_likes'] > 0): ?>
                                        <p class="likes-count">
                                            <i class="fas fa-heart"></i> <?php echo $cancion['total_likes']; ?> likes
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <article class="slide">
                            <div class="no-data">
                                <i class="fas fa-music"></i>
                                <p>Aún no hay música popular. Dale like a tus canciones favoritas para que aparezcan
                                    aquí.</p>
                                <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                                    <a href="../registro.php" class="btn-agregar">Agregar música</a>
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
            <label for="generoFiltro">Filtrar por género:</label>
            <select id="generoFiltro">
                <option value="todos">Todos</option>
                <?php
                if ($resultado_generos && $resultado_generos->num_rows > 0) {
                    $vistos = []; // evitar duplicados por mayúsculas/minúsculas
                    while ($gen = $resultado_generos->fetch_assoc()) {
                        if (!empty($gen['genero'])) {
                            $original = trim($gen['genero']);
                            $key = strtolower($original); // clave normalizada

                            if (in_array($key, $vistos, true)) {
                                continue; // ya se mostró este género (Rap/RAP/etc)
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
    <section class="musica">
        <div class="seccion-titulo-wrap">
            <h2 class="seccion-titulo">📚 Catálogo musical</h2>
            <p class="seccion-sub">Haz clic en el título de cada canción para ver más detalles y el video.</p>
        </div>

        <div class="musica-grid">
            <?php
            if ($resultado_catalogo && $resultado_catalogo->num_rows > 0) {
                while ($cancion = $resultado_catalogo->fetch_assoc()) {
                    $generoNormalizado = strtolower(trim($cancion['genero'] ?? ''));
                    ?>
                    <div class="musica-card"
                         data-genero="<?php echo htmlspecialchars($generoNormalizado); ?>"
                         data-id="<?php echo $cancion['id']; ?>">

                        <!-- Título -->
                        <h3 class="titulo-card"><?php echo htmlspecialchars($cancion['titulo']); ?></h3>

                        <!-- Botón editar SOLO admin -->
                        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                            <a href="../musica/editar_musica.php?id=<?php echo $cancion['id']; ?>"
                               class="btn-edit"
                               title="Editar canción">
                                <i class="fas fa-pen"></i>
                            </a>
                        <?php endif; ?>

                        <!-- Botón like SOLO usuario normal logueado -->
                        <?php if (isset($_SESSION['usuario_id']) && (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin')): ?>
                            <button class="btn-like <?php echo in_array($cancion['id'], $likes_usuario) ? 'liked' : ''; ?>"
                                    data-id="<?php echo $cancion['id']; ?>"
                                    data-tipo="musica"
                                    title="<?php echo in_array($cancion['id'], $likes_usuario) ? 'Quitar de favoritos' : 'Agregar a favoritos'; ?>">
                                <i class="<?php echo in_array($cancion['id'], $likes_usuario) ? 'fas' : 'far'; ?> fa-heart"></i>
                            </button>
                        <?php endif; ?>

                        <!-- Detalles -->
                        <div class="detalles-card">
                            <button class="cerrar-card" aria-label="Cerrar">✖</button>

                            <img src="<?php echo htmlspecialchars($cancion['imagen_url'] ?: '../img/music-placeholder.jpg'); ?>"
                                 alt="<?php echo htmlspecialchars($cancion['titulo']); ?>"
                                 onerror="this.src='../img/music-placeholder.jpg'">

                            <p>
                                <strong>Género:</strong> <?php echo htmlspecialchars($cancion['genero'] ?? 'Sin género'); ?>
                            </p>
                            <p>
                                <strong>Artista:</strong> <?php echo htmlspecialchars($cancion['artista'] ?? 'Desconocido'); ?>
                            </p>
                            <p><?php echo htmlspecialchars($cancion['descripcion'] ?? 'Sin descripción'); ?></p>

                            <?php if (!empty($cancion['video_url'])): ?>
                                <div class="video-container">
                                    <a href="<?php echo htmlspecialchars($cancion['video_url']); ?>"
                                       target="_blank"
                                       class="btn-ver-video">
                                        <i class="fas fa-play-circle"></i> Ver video
                                    </a>
                                </div>
                            <?php endif; ?>
                            <a href="javascript:void(0);" class="btn-comentar" data-id="<?php echo $cancion['id']; ?>">
                                <i class="fas fa-comment-dots"></i> Comentar
                            </a>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<div class="no-musica">';
                echo '<i class="fas fa-music fa-3x"></i>';
                echo '<p>No hay música en el catálogo</p>';
                if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin') {
                    echo '<a href="../registro.php" class="btn-agregar">Agregar música</a>';
                }
                echo '</div>';
            }
            ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="site-footer">
        <p>😼 Powered by gatos cinéfilos & melómanos desde 2025 😼</p>
    </footer>

    <!-- AVISO -->
    <div class="aviso" id="avisoBox" role="dialog" aria-modal="true" aria-labelledby="avisoTitle">
        <div class="aviso-content">
            <p id="avisoTitle">👉 Haz clic en el título de cada canción para ver más información.</p>
            <button id="btnAceptar" class="btn-aceptar">Entendido</button>
        </div>
    </div>

</div>


<div id="modal-comentarios" class="modal">
    <div class="modal-contenido">
        <span class="cerrar" onclick="cerrarModal()">&times;</span>

        <!-- Aquí se cargará la musica y comentarios dinámicamente -->
        <div id="modal-dinamico"></div>
    </div>
</div>

<script>
    document.querySelectorAll('.btn-comentar').forEach(btn => {
        btn.addEventListener('click', () => {
            const idCancion = btn.dataset.id;
            abrirModal(idCancion);
        });
    });

    function abrirModal(idCancion) {
        const modal = document.getElementById('modal-comentarios');
        modal.style.display = 'block';

        const canciones = <?php echo json_encode($cancionesArray); ?>;
        const cancion = canciones.find(p => p.id == idCancion);

        fetch('../obtener_comentarios.php?tipo=musica&id=' + idCancion)
            .then(res => res.json())
            .then(data => {

                if (!data.ok) { console.error('Error en API'); return; }
                cancion.comentarios = data.comentarios;

                renderModal(cancion);
            })
            .catch(err => console.error('Error obteniendo comentarios: ', err));
    }


    function renderModal(cancion) {
        let html = `
        <h2 class="modal-titulo" >${cancion.titulo}</h2>
        <img class="modal-imagen" src="${cancion.imagen_url}" alt="${cancion.titulo}" style="width:100%;max-height:250px;object-fit:cover;">
        <p class="modal-genero"><strong>Género:</strong> ${cancion.genero}</p>
        <p class="modal-artista"><strong>Artista:</strong> ${cancion.artista}</p>
        <p class="modal-descripcion">${cancion.descripcion}</p>
            <hr>
            <div id="modal-comentarios-lista" class="modal-comentarios-lista">
            `;

        const usuarioLogueadoId = <?php echo $_SESSION['usuario_id'] ?? 'null'; ?>;
        if (cancion.comentarios.length > 0) {
            cancion.comentarios.forEach(c => {
                html += `
                <div class="modal-div-comentario">
                    <strong class="modal-usuario-comentario" >${c.usuario}</strong> <small class="modal-fecha-comentario">${c.fecha}</small>
                    <p class="modal-texto-comentario">${c.contenido}</p>
                ${c.id_usuario == usuarioLogueadoId ? `
                    <div class="modal-comentario-botones" style="margin-top:8px; display:flex; gap:6px;">
                        <button class="modal-boton-editar" data-id="${c.id}">✏️ Editar</button>
                        <button class="modal-boton-borrar" data-id="${c.id}">🗑️ Borrar</button>
                    </div>` : ''
                }
                </div>
            `;

            });
        } else {
            html += '<p class="modal-no-comentarios" >No hay comentarios aún.</p>';
        }

        if (usuarioLogueadoId !== null) {
            html += `
        <hr>
        <div id="modal-comentario-form" class="modal-formulario-comentarios">
            <form id="form-comentario">
                <input type="hidden" name="tipo" value="musica">
                <input type="hidden" name="id_referencia" value="${cancion.id}">
                <textarea name="contenido" placeholder="Escribe tu comentario..." required class="modal-textarea-contenido-comentario"></textarea>
                <button type="submit" class="modal-boton-enviar-comentario">Enviar comentario</button>
            </form>
        </div>
    `;
        }

        document.getElementById('modal-dinamico').innerHTML = html;


        // Evitar listeners múltiples
        const form = document.getElementById('form-comentario');
        form.onsubmit = function (e) {
            e.preventDefault();
            const formData = new FormData(form);
            fetch('../procesar_comentario.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const lista = document.getElementById('modal-comentarios-lista');
                        const noComentarios = lista.querySelector('.modal-no-comentarios');
                        if (noComentarios) noComentarios.remove();

                        const nuevoComentario = document.createElement('div');
                        nuevoComentario.className = 'modal-div-comentario';
                        nuevoComentario.innerHTML = `
                <div class="modal-usuario-comentario">
                    ${data.usuario} <span class="modal-fecha-comentario">${data.fecha}</span>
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
                })
                .catch(err => console.error(err));
        };


    }

    function cerrarModal() {
        document.getElementById('modal-comentarios').style.display = 'none';
    }

    window.onclick = function (event) {
        const modal = document.getElementById('modal-comentarios');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }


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
                const res = await fetch('../editar_comentario.php', {method: 'POST', body: formData});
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
                const res = await fetch('../borrar_comentario.php', {method: 'POST', body: formData});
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
