// Conexión con los compañeros y turno en las tiendas compartidas.
import {lineSlot,counterSlot} from './classmates.mjs?v=pelicula-2';

export const QUEUE_PLACES=new Set(['equipment','market','printers','filaments','accessories']);

/** where() informa la posición propia; onTurn(shop) abre el mostrador; onFinished() lo cierra. */
export function createShopQueue({classmates,where,ready,onTurn,onFinished,banner}){
  const text=banner.querySelector('p'),button=banner.querySelector('button');
  let gesture='',line=null,timer=0,busy=false,again=false,failures=0,online=true,notice=0;

  function draw(){
    if(!line){if(!notice)banner.hidden=true;return;}
    notice=0;button.hidden=false;
    if(line.status==='waiting'){
      banner.hidden=false;button.textContent='Salir de la fila';
      text.textContent=line.position==null?'Entrando a la fila…':line.position===0?`🧍 ${line.shop.name}: sos el próximo`:`🧍 ${line.shop.name}: ${line.position===1?'hay 1 persona':'hay '+line.position+' personas'} antes que vos en la fila`;
    }else if(line.status==='called'){
      banner.hidden=false;button.textContent='Pasar al mostrador';
      text.textContent='🔔 ¡Es tu turno en '+line.shop.name+'!';
    }else{
      banner.hidden=line.seconds==null;button.hidden=true;
      if(line.seconds!=null)text.textContent=`⏳ Hay gente esperando: te quedan ${line.seconds} segundos`;
    }
  }
  function say(message){
    text.textContent=message;button.hidden=true;banner.hidden=false;clearTimeout(notice);
    notice=setTimeout(()=>{notice=0;draw();},6000);
  }
  function apply(queue){
    if(!line)return;
    if(!queue){start();return;}
    if(queue.status==='finished'){const served=line.status==='turn';line=null;draw();if(served)onFinished();say('Terminó tu turno. Tu carrito quedó guardado: podés volver a la fila.');return;}
    if(queue.status==='waiting'){if(line.status==='waiting')line.position=queue.position;}
    else{line.seconds=queue.seconds;if(line.status==='waiting')start();}
    draw();
  }
  /** Llega el turno: se abre el mostrador, salvo que esté usando otra ventana. */
  function start(){
    if(!line||line.status==='turn')return;
    line.counter??=counterSlot(classmates.atCounter(line.shop.place));
    line.status=onTurn(line.shop)?'turn':'called';draw();
  }
  async function poll(){
    clearTimeout(timer);
    if(busy){again=true;return;}
    if(!ready()){timer=setTimeout(poll,1000);return;}
    busy=true;again=false;const asked=line,sent=gesture;gesture='';
    try{
      const response=await fetch('presence.php',{method:'POST',body:new URLSearchParams({...where(),queue:line?.shop.place??'',...(sent?{gesture:sent}:{})}),cache:'no-store'});
      if(!response.ok)throw Error('Sin conexión con la ciudad');
      const data=await response.json();failures=0;online=!data.unavailable;
      classmates.sync(data.classmates);
      if(asked&&asked===line)apply(data.queue);
    }catch{
      failures++;
      // Una falla de conexión no debe dejar a nadie sin poder comprar.
      if(line&&line.status==='waiting'&&failures>=3)start();
    }
    busy=false;
    const wait=failures?Math.min(15000,1500*2**failures):!online?30000:document.hidden?5000:line||classmates.count?1000:3000;
    timer=setTimeout(poll,again?0:wait);
  }
  function join(shop){
    if(line)return;
    line={shop,status:'waiting',position:null};
    if(!online||!classmates.count)start();
    draw();poll();
  }
  function leave(){if(!line)return;line=null;draw();poll();}
  button.addEventListener('click',()=>{if(line?.status==='called'){line.status='turn';draw();onTurn(line.shop,true);}else leave();});
  addEventListener('pagehide',()=>navigator.sendBeacon('presence.php',new URLSearchParams({leave:'1'})));
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)poll();});
  poll();
  return {
    join,leave,
    /** La acción sale enseguida, sin esperar la próxima actualización. */
    gesture(name){gesture=name;poll();},
    get waiting(){return !!line&&line.status!=='turn';},
    get serving(){return line?.status==='turn';},
    /** Lugar que ocupa el alumno en la fila o frente al mostrador. */
    get spot(){return !line?null:line.counter??(line.position==null?null:lineSlot(line.position));}
  };
}
