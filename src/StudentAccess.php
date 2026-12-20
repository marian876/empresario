<?php
declare(strict_types=1);

// El acceso al juego requiere una partida identificada. Las vistas docentes
// y los puntos de entrada de autenticación no incluyen este archivo.
if (empty($_SESSION['student_id']) || empty($_SESSION['student_class_id'])) {
    header('Cache-Control: no-store');
    $api = isset($_GET['state']) || in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['makerworld.php','model3d.php','model3d_auto.php'], true);
    if ($api) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>false,'error'=>'Iniciá sesión para continuar jugando.'], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: group.php?acceso=1', true, 302);
    }
    exit;
}
