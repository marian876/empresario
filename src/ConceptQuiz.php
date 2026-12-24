<?php
declare(strict_types=1);
namespace BusinessTycoon;
use DomainException;

/** Tres preguntas al azar sobre costos antes de cada producción. El sorteo y la corrección ocurren en el servidor. */
final class ConceptQuiz
{
    public const SIZE=3;

    /** Definiciones breves que se muestran antes de preguntar. */
    public static function concepts(): array{return [
        'costo'=>['🍪','Costo','Lo que usás para producir: ingredientes, mano de obra, electricidad, depreciación. Forma parte del valor de cada paquete.'],
        'gasto'=>['🏪','Gasto','Lo que hace falta para vender y administrar, no para producir. Ejemplo: pagar a quien atiende el puesto.'],
        'inversion'=>['🛠️','Inversión en equipos','Comprar algo que te sirve para muchas tandas, como el horno.'],
        'depreciacion'=>['⏳','Depreciación','El precio de un equipo, repartido entre todas las tandas que dura. Es un costo, pero no se paga otra vez.'],
        'directo'=>['🥣','Costo directo e indirecto','Directo: se puede medir en cada producto, como la harina o el envase. Indirecto: ayuda a producir todo junto, como la electricidad, la limpieza o la depreciación.'],
        'mano'=>['👩‍🍳','Mano de obra','El pago a quien cocina: es un costo de producción. No es depreciación.'],
        'unitario'=>['➗','Costo por paquete','El costo de la tanda repartido entre los paquetes que salieron.'],
        'ganancia'=>['💰','Ingreso y ganancia','Ingreso: lo que cobrás por tus ventas. Ganancia: lo que queda después de restar el costo de lo vendido y los gastos. Si da negativo, es pérdida.'],
        'equilibrio'=>['⚖️','Punto de equilibrio','Cuando los ingresos cubren justo los costos y los gastos: no ganás ni perdés.'],
        'inventario'=>['📦','Inventario','Los ingredientes y paquetes que todavía tenés. Su costo se resta recién cuando vendés los paquetes.'],
    ];}

    /** En cada pregunta la primera opción es la correcta; el sorteo cambia el orden. */
    public static function bank(): array{return [
        'costo1'=>['costo','¿Cuál de estos es un costo de producir galletitas?',['La harina que usás en la tanda','El pago a quien atiende el puesto','El dinero que cobrás a un cliente'],'La harina se usa para producir: es un costo. Atender es un gasto de venta y lo que cobrás es un ingreso.'],
        'costo2'=>['costo','¿Qué se suma para saber cuánto cuesta una tanda?',['Ingredientes, mano de obra, electricidad, envases, limpieza y depreciación','Solamente los ingredientes','Ingredientes y el precio completo del horno'],'El costo de la tanda incluye todo lo que se usa para producirla. Del horno se suma solo la depreciación.'],
        'costo3'=>['costo','Olvidaste sumar la electricidad en tu planilla. ¿Qué pasa?',['Creés que la tanda cuesta menos de lo que cuesta','Tu tanda pasa a costar menos','No cambia nada, porque la electricidad no es un costo'],'El costo existe aunque no lo anotes. Si te falta uno, podés poner un precio que no alcanza.'],
        'gasto1'=>['gasto','¿Cuál de estos es un gasto de venta?',['El pago a quien atiende el puesto','El azúcar de las galletitas','El pago a quien cocina'],'Atender el puesto sirve para vender. El azúcar y cocinar sirven para producir: son costos.'],
        'gasto2'=>['gasto','Abriste el puesto y no vendiste nada. ¿Qué pasa con el pago por atender?',['Es un gasto igual: se paga vendas o no','No se paga, porque no hubo ventas','Se suma al costo de cocinar la próxima tanda'],'La atención se paga por cada apertura. Es un gasto de ese momento, aunque no haya ventas.'],
        'gasto3'=>['gasto','¿En qué se diferencian un costo de producción y un gasto de venta?',['El costo sirve para producir; el gasto, para vender','El costo siempre es más grande que el gasto','El costo se paga y el gasto no'],'La diferencia está en para qué se usa, no en el importe: producir o vender.'],
        'inversion1'=>['inversion','¿Por qué el horno es una inversión?',['Porque se usa durante muchas tandas','Porque es lo más caro de la tienda','Porque se gasta entero en la primera tanda'],'Un equipo es una inversión porque te sirve por mucho tiempo, no por su precio.'],
        'inversion2'=>['inversion','¿Cuál de estas compras es una inversión en equipos?',['Una bandeja para hornear','La manteca de hoy','La electricidad de la tanda'],'La bandeja se usa en muchas tandas. La manteca y la electricidad se consumen al producir.'],
        'inversion3'=>['inversion','Compraste el horno y te queda menos dinero. ¿Ya perdiste ese importe?',['No: ahora tenés un equipo que vale dinero','Sí: todo el precio es una pérdida de hoy','Sí: comprar equipos siempre es una pérdida'],'Cambiaste dinero por un equipo. Su costo se reparte de a poco, con la depreciación.'],
        'depreciacion1'=>['depreciacion','¿Qué es la depreciación del horno en cada tanda?',['La parte de su precio que le toca a esa tanda','El dinero que le pagás otra vez a la tienda','La electricidad que consume el horno'],'El precio se reparte entre todas las tandas que dura el horno. No sale dinero otra vez.'],
        'depreciacion2'=>['depreciacion','Un equipo cuesta G. 200.000 y dura 100 tandas, sin valor al final. ¿Cuánto se deprecia por tanda?',['G. 2.000','G. 200.000','G. 20.000'],'Se divide el precio entre las tandas que dura: 200.000 ÷ 100 = 2.000.'],
        'depreciacion3'=>['depreciacion','¿Cuál de estos se deprecia?',['El batidor','El azúcar','El sueldo de quien cocina'],'Se deprecian los equipos, porque se usan muchas veces. El azúcar se consume y el sueldo es mano de obra.'],
        'depreciacion4'=>['depreciacion','¿Qué pasa con tu dinero cuando sumás la depreciación en la planilla?',['Nada: el equipo ya se pagó al comprarlo','Baja otra vez por el importe de la depreciación','Sube, porque recuperás el horno'],'La depreciación es un costo sin salida de dinero: el pago fue cuando compraste el equipo.'],
        'directo1'=>['directo','¿Cuál es un costo directo de las galletitas?',['La manteca','La limpieza de la cocina','La electricidad del horno'],'Se puede medir cuánta manteca lleva cada paquete. La limpieza y la electricidad son para toda la tanda.'],
        'directo2'=>['directo','¿Por qué la electricidad se trata como costo indirecto?',['Porque no se mide cuánto usó cada paquete','Porque no hace falta para producir','Porque se paga después de vender'],'Hace falta para producir, pero no se mide paquete por paquete: se reparte.'],
        'directo3'=>['directo','¿Cuál de estos es un costo indirecto de producción?',['La limpieza de la cocina','La harina','El azúcar'],'La limpieza sirve a toda la producción. La harina y el azúcar se miden en cada producto.'],
        'mano1'=>['mano','El pago a la persona que cocina es…',['Mano de obra: un costo de producción','Depreciación: un costo de los equipos','Un gasto de venta'],'Cocinar es producir, y el pago a quien cocina es mano de obra. La depreciación es solo de los equipos.'],
        'mano2'=>['mano','Sin espátula, cocinar lleva más minutos. ¿Qué pasa con el costo?',['Sube, porque pagás más tiempo de trabajo','Baja, porque no usás la espátula','Queda igual, porque el tiempo no cuesta'],'En el juego la mano de obra se paga por minuto: más tiempo es más costo.'],
        'mano3'=>['mano','La misma persona cocina y después atiende. ¿Cómo se registra su pago?',['Cocinar es costo de producción y atender es gasto de venta','Todo es costo de producción','Todo es depreciación'],'Son dos trabajos distintos: uno produce las galletitas y el otro las vende.'],
        'unitario1'=>['unitario','Una tanda cuesta G. 60.000 y salen 10 paquetes. ¿Cuánto cuesta producir cada uno?',['G. 6.000','G. 60.000','G. 600'],'Se reparte el costo entre los paquetes: 60.000 ÷ 10 = 6.000.'],
        'unitario2'=>['unitario','¿Para qué te sirve saber el costo por paquete?',['Para poner un precio que lo cubra','Para saber cuántos clientes van a venir','Para conocer el dinero que tenés'],'Si no sabés cuánto te cuesta, podés vender por debajo del costo sin darte cuenta.'],
        'unitario3'=>['unitario','Pagaste una harina a G. 8.000 y otra igual a G. 10.000. ¿Qué costo promedio usás por cada una?',['G. 9.000','G. 18.000','G. 8.000'],'Es el costo promedio: (8.000 + 10.000) ÷ 2 = 9.000.'],
        'ganancia1'=>['ganancia','Cobraste G. 100.000 por tus ventas. ¿Esa es tu ganancia?',['No: falta restar el costo de lo vendido y los gastos','Sí: todo lo que cobrás es ganancia','Sí, si el cliente quedó contento'],'Lo que cobrás es el ingreso. La ganancia es lo que queda después de restar costos y gastos.'],
        'ganancia2'=>['ganancia','Ingresos G. 90.000, costo de lo vendido G. 50.000 y gastos G. 15.000. ¿Cuál es la ganancia?',['G. 25.000','G. 40.000','G. 90.000'],'90.000 − 50.000 − 15.000 = 25.000. No te olvides de los gastos.'],
        'ganancia3'=>['ganancia','El dinero con el que empezás el juego es…',['Capital inicial: no es una venta ni una ganancia','Un ingreso por ventas','Tu primera ganancia'],'Es lo que se aporta para comenzar. La ganancia aparece cuando vendés por más de lo que te costó.'],
        'equilibrio1'=>['equilibrio','¿Qué pasa en el punto de equilibrio?',['No ganás ni perdés','Ganás lo máximo posible','Te quedás sin dinero'],'Los ingresos cubren justo los costos y los gastos.'],
        'equilibrio2'=>['equilibrio','Producir y vender 10 paquetes cuesta G. 80.000 en total. ¿Desde qué precio no perdés, si vendés todos?',['G. 8.000 por paquete','G. 800 por paquete','G. 4.000 por paquete'],'80.000 ÷ 10 = 8.000. A ese precio quedás en equilibrio; por encima, ganás.'],
        'equilibrio3'=>['equilibrio','Tu precio cubre justo el costo de producir cada paquete. ¿Ya ganás?',['No: todavía falta cubrir el gasto de atender','Sí: con cubrir la producción alcanza','Sí: el precio siempre deja ganancia'],'También hay que recuperar los gastos de venta. Recién después empieza la ganancia.'],
        'inventario1'=>['inventario','Hiciste 10 paquetes y vendiste 6. ¿Qué pasa con los otros 4?',['Siguen en tu inventario','Son una pérdida','Son ingresos'],'Todavía los tenés y los podés vender. Su costo se resta recién cuando se venden.'],
        'inventario2'=>['inventario','Vendiste 6 de 10 paquetes. ¿Qué costo restás para saber tu ganancia?',['El de los 6 vendidos','El de los 10 producidos','El de los 4 que quedaron'],'Es el costo de lo vendido. El de los otros 4 sigue en tu inventario.'],
        'inventario3'=>['inventario','Compraste harina y todavía no la usaste. ¿Dónde está su valor?',['En tu inventario de ingredientes','En tus ingresos','En la depreciación'],'Es un ingrediente que todavía tenés. Pasa al costo de la tanda cuando lo usás.'],
    ];}

    public static function passed(array $session): bool{return !empty($session['concept_quiz']['passed']);}
    /** La planilla se abre con la primera ronda; quien ya la había usado no la pierde. */
    public static function sheetOpen(array $session): bool{return ($session['concept_quiz']['rounds']??0)>0||!empty($session['plan_worksheet']);}
    public static function current(array $session): array
    {
        $items=$session['concept_quiz']['current']??[];
        return count($items)===self::SIZE&&!array_diff(array_column($items,'id'),array_keys(self::bank()))?$items:[];
    }

    /** Sortea una ronda; si ya hay una sin terminar, la conserva para que no se pueda elegir recargando. */
    public static function start(array &$session): void
    {
        if(self::passed($session)||self::current($session))return;
        $quiz=$session['concept_quiz']??[];$seen=$quiz['seen']??[];$bank=self::bank();$picked=[];
        foreach([array_diff(array_keys($bank),$seen),array_keys($bank)] as $pool){
            foreach(self::shuffled(array_values($pool)) as $id){
                if(count($picked)<self::SIZE&&!isset($picked[$bank[$id][0]]))$picked[$bank[$id][0]]=$id;
            }
            if(count($picked)===self::SIZE)break;
            $seen=[]; // Se terminaron las nuevas: el banco vuelve a empezar.
        }
        $quiz['current']=array_map([self::class,'item'],array_values($picked));
        $quiz['seen']=array_values(array_unique([...$seen,...array_values($picked)]));$quiz['passed']=false;
        $session['concept_quiz']=$quiz;
    }

    /** Corrige lo que falta. Cada error se explica y se cambia por otra pregunta del mismo concepto. */
    public static function answer(array &$session,array $ids,array $choices): bool
    {
        if(self::passed($session))return true;
        $items=self::current($session);if(!$items)throw new DomainException('Primero pedí tus preguntas.');
        $bank=self::bank();$pending=false;
        foreach($items as $slot=>$item){
            if($item['ok'])continue;
            // Un envío repetido de una pregunta que ya cambió no cuenta para la nueva.
            if(($ids[$slot]??null)!==$item['id'])throw new DomainException('Esas preguntas ya cambiaron. Respondé las que ves ahora.');
            $choice=$choices[$slot]??null;
            if(!is_string($choice)||!preg_match('/^[0-2]$/D',$choice))throw new DomainException('Elegí una respuesta en cada pregunta.');
        }
        $quiz=$session['concept_quiz'];
        foreach($items as $slot=>$item){
            if($item['ok'])continue;
            if($item['order'][(int)$choices[$slot]]===0){$items[$slot]['ok']=true;unset($items[$slot]['missed']);continue;}
            $pending=true;$concept=$bank[$item['id']][0];
            $same=array_filter(array_keys($bank),static fn($id)=>$bank[$id][0]===$concept&&$id!==$item['id']);
            $fresh=array_diff($same,$quiz['seen']);$next=self::shuffled(array_values($fresh?:$same))[0];
            $quiz['seen'][]=$next;$items[$slot]=self::item($next)+['missed'=>$item['id']];
        }
        $quiz['seen']=array_values(array_unique($quiz['seen']));$quiz['current']=$items;
        if(!$pending){$quiz['passed']=true;$quiz['rounds']=($quiz['rounds']??0)+1;}
        $session['concept_quiz']=$quiz;return !$pending;
    }

    /** Al empezar una tanda se usa la ronda aprobada y queda lista la siguiente. */
    public static function consume(array &$session): void
    {
        $session['concept_quiz']['passed']=false;unset($session['concept_quiz']['current']);self::start($session);
    }

    private static function item(string $id): array{return ['id'=>$id,'order'=>self::shuffled([0,1,2]),'ok'=>false];}
    private static function shuffled(array $list): array
    {
        for($i=count($list)-1;$i>0;$i--){$j=random_int(0,$i);[$list[$i],$list[$j]]=[$list[$j],$list[$i]];}
        return $list;
    }
}
