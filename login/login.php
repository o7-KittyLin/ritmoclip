<?php
session_start();

 //Si ya está logueado, redirigir según su rol
if (isset($_SESSION['usuario_id'])) {
    if ($_SESSION['rol'] === 'admin') {
        header("Location: ../panel_admin.php");
    } else {
        header("Location: ../panel_usuario.php");
    }
    exit;
}

// Obtener mensaje de error si existe
$error = isset($_GET['error']) ? $_GET['error'] : '';
$success = isset($_GET['success']) ? $_GET['success'] : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Iniciar sesión | RitmoClip</title>
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="icon" type="image/png" href="../img/cinta2.png">
</head>
<body>
    <div class="pagina">
        
        <!-- HEADER -->
        <header class="titulo-principal">
            <h1>🎬 RitmoClip 🎶</h1>
            <p class="subtitulo">✨ Tu dosis de cine y música 🙃</p>
        </header>
        
        <!-- NAV -->
        <nav class="menu">
            <ul class="menu-izq">
                <li><a href="../inicio.html">Inicio</a></li>
                <li><a href="../pelicula/ver_peliculas.php">Películas</a></li>
                <li><a href="../musica/ver_musica.php">Música</a></li>
                <li><a href="../muro/muro.php">Muro</a></li>
            </ul>
            
            <a href="login.php" class="icono-login" title="Iniciar sesión">
                <i class="fa-regular fa-circle-user"></i>
            </a>
        </nav>
        
        <!-- LOGIN -->
        <section class="login-container">
            
            <!-- Alerta de error (oculta por defecto) -->
            <div id="alerta-error" class="alerta-error" style="display:none;">
                <i class="fas fa-exclamation-circle"></i>
                <span id="mensaje-error"></span>
            </div>

            <div id="alerta-success" class="alerta-success" style="display:none;">
                <i class="fas fa-check-circle"></i>
                <span id="mensaje-success"></span>
            </div>

            <div class="login-box">
                <h2>Iniciar sesión</h2>
                <form action="procesar_login.php" method="POST" autocomplete="off" id="loginForm">
                    <input type="text" name="correo" id="correo" placeholder="Correo electrónico" >
                    <input type="password" name="contrasena" id="contrasena" placeholder="Contraseña" >
                    <button type="submit">Entrar</button>
                </form>
                <p>¿No tienes cuenta? <a href="../registro/registro.php">Regístrate aquí</a></p>
            </div>
        </section>
        
        <!-- FOOTER -->
        <footer class="site-footer">
            <p>😼 Powered by gatos cinéfilos & melómanos desde 2025 😼</p>
        </footer>
        
    </div>

    <script>
        // Función para mostrar alertas
        function mostrarAlerta(tipo, mensaje) {
            const alertaError = document.getElementById('alerta-error');
            const alertaSuccess = document.getElementById('alerta-success');
            const mensajeError = document.getElementById('mensaje-error');
            const mensajeSuccess = document.getElementById('mensaje-success');
            
            if (tipo === 'error') {
                mensajeError.textContent = mensaje;
                alertaError.style.display = 'block';
                alertaSuccess.style.display = 'none';
                
                // Ocultar después de 5 segundos
                setTimeout(() => {
                    alertaError.style.display = 'none';
                }, 5000);
            } else if (tipo === 'success') {
                mensajeSuccess.textContent = mensaje;
                alertaSuccess.style.display = 'block';
                alertaError.style.display = 'none';
                
                setTimeout(() => {
                    alertaSuccess.style.display = 'none';
                }, 5000);
            }
        }
        
        // Leer parámetros de la URL al cargar la página
        // window.addEventListener('DOMContentLoaded', function() {
        //     const params = new URLSearchParams(window.location.search);
        //     const error = params.get('error');
        //     const success = params.get('success');
        //
        //     if (error) {
        //         mostrarAlerta('error', decodeURIComponent(error));
        //         // Limpiar la URL sin recargar
        //         window.history.replaceState({}, document.title, 'login.php');
        //     }
        //
        //     if (success) {
        //         mostrarAlerta('success', decodeURIComponent(success));
        //         window.history.replaceState({}, document.title, 'login.php');
        //     }
        // });
        
        // Validación del formulario en tiempo real (opcional)
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const correo = document.getElementById('correo').value.trim();
            const contrasena = document.getElementById('contrasena').value;

            if (correo === '' || contrasena === '') {
                e.preventDefault();
                mostrarAlerta('error', 'Por favor completa todos los campos');
                return false;
            }

            // Validar formato de correo básico
            const regexCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!regexCorreo.test(correo)) {
                e.preventDefault();
                mostrarAlerta('error', 'Por favor ingresa un correo electrónico válido');
                return false;
            }
        });


        document.addEventListener('DOMContentLoaded', () => {
            const params = new URLSearchParams(window.location.search);
            const error = params.get('error');
            const success = params.get('success');

            const alertaError = document.getElementById('alerta-error');
            const alertaSuccess = document.getElementById('alerta-success');

            if (error) {
                document.getElementById('mensaje-error').textContent = decodeURIComponent(error);
                alertaError.style.display = 'block';
                alertaSuccess.style.display = 'none';

                setTimeout(() => {
                    alertaError.style.display = 'none';
                }, 5000);

                // limpiar URL
                history.replaceState({}, '', 'login.php');
            }

            if (success) {
                document.getElementById('mensaje-success').textContent = decodeURIComponent(success);
                alertaSuccess.style.display = 'block';
                alertaError.style.display = 'none';

                setTimeout(() => {
                    alertaSuccess.style.display = 'none';
                }, 5000);

                // limpiar URL
                history.replaceState({}, '', 'login.php');
            }
        });

    </script>
</body>
</html>