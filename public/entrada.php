<?php
session_start();
header('Cache-Control: no-store');
if (!empty($_SESSION['student_id']) && !empty($_SESSION['student_class_id'])) {
    header('Location: world.php', true, 302);
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Bienvenidos · Empresario SIL</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico?v=1">
    <link rel="stylesheet" href="entrada.css?v=recepcion-2">
</head>
<body class="welcome-page">
    <main class="welcome">
        <div class="welcome-view">
            <img class="welcome-scene" src="assets/bienvenida-recepcion.webp" width="1660" height="948"
                 alt="Una recepcionista te espera en el local de bienvenida del barrio" fetchpriority="high">
        </div>
        <button id="welcome-counter" type="button" aria-label="Acercarme a la recepcionista" aria-controls="entry-room" hidden>↓</button>
        <div id="welcome-controls" class="welcome-walk" hidden>
            <span>Acercate al mostrador<span class="welcome-keys"> con <kbd>W</kbd> o <kbd>↑</kbd></span>.</span>
            <button id="enter-welcome" type="button" aria-controls="entry-room">Caminar al mostrador <span aria-hidden="true">→</span></button>
        </div>
        <noscript><a class="welcome-walk" href="group.php">Ir al acceso de alumnos</a></noscript>
        <section id="entry-room" class="entry-room" aria-labelledby="entry-title" role="dialog" aria-modal="true" hidden>
            <header class="room-head">
                <div>
                    <span class="room-label">Local de bienvenida</span>
                    <h1 id="entry-title">Tu lugar en el barrio</h1>
                </div>
                <button id="close-welcome" type="button" aria-label="Ocultar el acceso">×</button>
            </header>
            <p class="room-message">Iniciá sesión o creá tu cuenta para entrar al barrio y guardar tu progreso.</p>
            <iframe title="Acceso de alumnos" data-src="group.php?entry=1"></iframe>
        </section>
    </main>
    <script src="entrada.js?v=recepcion-2"></script>
</body>
</html>
