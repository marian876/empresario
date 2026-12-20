<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../src/EdumegClient.php';
try{$courses=(new \BusinessTycoon\EdumegClient())->courses();echo 'Conexión EduMeg correcta; cursos disponibles: '.count($courses).".\n";}
catch(Throwable $e){fwrite(STDERR,"No se pudo verificar la conexión con EduMeg. Revisá ambos sitios y sus configuraciones privadas.\n");exit(1);}
