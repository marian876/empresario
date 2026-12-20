<?php
declare(strict_types=1);
require __DIR__.'/../src/EconomicEngine.php';require __DIR__.'/../src/GameConfig.php';require __DIR__.'/../src/MarketRules.php';require __DIR__.'/../src/ProductionPlanning.php';
use BusinessTycoon\{EconomicEngine,GameConfig,MarketRules,ProductionPlanning};
function qt($v,$why){if(!$v)throw new RuntimeException($why);}
$plan=GameConfig::defaultPlan();$catalog=MarketRules::catalog();$ovens=GameConfig::ovens();$state=['materials'=>[]];
$manual=ProductionPlanning::describe($plan,$catalog,$ovens,$state);qt($manual['minutes']===110&&$manual['productionLabor']===44000,'sin accesorios opcionales toma más tiempo');
$plan['use_spatula']=true;$spatula=ProductionPlanning::describe($plan,$catalog,$ovens,$state);qt($spatula['minutes']===95&&$spatula['productionLabor']===38000,'espátula ahorra 15 minutos');
$plan['use_mitts']=true;$mitts=ProductionPlanning::describe($plan,$catalog,$ovens,$state);qt($mitts['minutes']===75&&$mitts['productionLabor']===30000,'guantes ahorran espera segura');
$plan['method']='mixer';$mixed=ProductionPlanning::describe($plan,$catalog,$ovens,$state);qt($mixed['minutes']===45&&$mixed['productionLabor']===18000,'la batidora reduce el tiempo');
$plan['use_scale']=true;$measured=ProductionPlanning::describe($plan,$catalog,$ovens,$state);qt($measured['minutes']===$mixed['minutes']&&$measured['signature']!==$mixed['signature'],'balanza cambia plan y requiere nueva revisión');
$minimal=['bowl'=>true,'tray'=>true,'whisk'=>true];qt(GameConfig::missingEquipment($minimal,'manual')===[],'sin balanza, espátula ni guantes puede cocinar');
qt(in_array('Bol para mezclar',GameConfig::missingEquipment(['tray'=>true,'whisk'=>true],'manual'),true),'bol obligatorio');qt(in_array('Bandeja para horno',GameConfig::missingEquipment(['bowl'=>true,'whisk'=>true],'manual'),true),'bandeja obligatoria');qt(in_array('Batidor manual',GameConfig::missingEquipment(['bowl'=>true,'tray'=>true],'manual'),true),'necesita batidor');
for($quality=1;$quality<=3;$quality++){ $plain=MarketRules::demand(14000,$quality,false);$precise=MarketRules::demand(14000,$quality,true);qt($precise['likes_percent']===$plain['likes_percent']+10,'balanza mejora gusto estimado');}
$g=new EconomicEngine('a','b','c');$g->contribute('capital',1000000);$g->purchaseMaterial('m','harina_basica',1,5000);$result=$g->produce('p','Galletitas',10,['harina_basica'=>1],8000,null,18000,true,['measured'=>true,'minutes'=>45]);
qt($result['preparation']['measured']===true,'se guarda la medición en la tanda, no depende del equipo que tenga después');
echo "Utensilios, tiempos, calidad y trazabilidad: correctos\n";
