<?php
declare(strict_types=1);
// Entrada para despliegues Git que colocan el repositorio completo en public_html.
header('Location: public/', true, 302);
exit;
