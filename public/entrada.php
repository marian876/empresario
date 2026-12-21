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
    <link rel="stylesheet" href="entrada.css?v=recepcion-1">
</head>
<body class="welcome-page">
    <main class="welcome">
        <img class="welcome-scene" src="assets/bienvenida-recepcion.webp"
             alt="Una recepcionista te espera en el local de bienvenida del barrio" fetchpriority="high">
        <button id="enter-welcome" class="welcome-launcher" type="button"
                aria-controls="entry-room" hidden>Abrir acceso <span aria-hidden="true">→</span></button>
        <section id="entry-room" class="entry-room" aria-labelledby="entry-title">
            <header class="room-head">
                <div>
                    <span class="room-label">Local de bienvenida</span>
                    <h1 id="entry-title">Tu lugar en el barrio</h1>
                </div>
                <button id="close-welcome" type="button" aria-label="Ocultar el acceso">×</button>
            </header>
            <p class="room-message">Iniciá sesión o creá tu cuenta para entrar al barrio y guardar tu progreso.</p>
            <iframe title="Acceso de alumnos" src="group.php?entry=1"></iframe>
        </section>
    </main>
    <script src="entrada.js"></script>
</body>
</html>
