// Conversación al acercarse: la persona saluda sola y después ofrece las opciones.

/** El grupo guarda «Apellido, Nombre»; para saludar alcanza con el primer nombre. */
export function firstName(full){
  const text=String(full??'').trim();if(!text)return '';
  const word=(text.includes(',')?text.split(',')[1]:text).trim().split(/\s+/)[0]??'';
  return word&&word===word.toUpperCase()?word[0]+word.slice(1).toLowerCase():word;
}

const OFFERS={
  equipment:'¿Qué equipo necesitás?',market:'¿Qué ingredientes llevás hoy?',bakery:'¿Qué preparamos?',shop:'¿Qué hacemos en el puesto?',
  printers:'¿Qué impresora buscás?',filaments:'¿Qué filamento necesitás?',accessories:'¿Qué accesorio buscás?',workshop:'¿Qué hacemos hoy en el taller?'
};
export function counterSpeech({place,name='',staffed=true,again=false}){
  if(!staffed)return place==='bakery'?'Todavía no hay nadie en la cocina.':'Todavía no hay nadie para atender.';
  return `¡Hola${again?' de nuevo':''}${name?', '+name:''}! ${OFFERS[place]??'¿En qué te ayudo?'}`;
}
const STREET=['¡Qué lindo verte!','¿Cómo va tu negocio?','¡Suerte con las ventas!'];
export function streetSpeech(name,index){return `¡Hola${name?', '+name:''}! ${STREET[index%STREET.length]}`;}

export const FIRST_GREETING=1900,NEXT_GREETING=1300,REARM=1200,STILL_SPEED=1;

/**
 * Lleva la cuenta de una visita al mostrador: saluda al llegar, ofrece cuando el alumno
 * se detiene y no vuelve a empezar hasta que se aleja un momento.
 */
export function createApproach(){
  const visited=new Set();let state='idle',place='',since=0,awaySince=0,again=false;
  return {
    get greeting(){return state==='greeting';},
    get again(){return again;},
    /** Ya se abrieron las opciones, por la persona o por la tecla E. */
    finish(){state='done';awaySince=0;},
    /** Devuelve 'greet' o 'offer' en el momento en que ocurre; si no, ''. */
    update(now,{at='',speed=0,busy=false}){
      if(at!==place&&at){place=at;state='idle';}
      if(!at){
        if(state==='greeting'){state='done';awaySince=0;}
        if(state==='done'){awaySince||=now;if(now-awaySince>=REARM)state='idle';}
        return '';
      }
      awaySince=0;
      if(busy){if(state==='greeting')state='done';return '';}
      if(state==='idle'){state='greeting';since=now;again=visited.has(place);visited.add(place);return 'greet';}
      if(state==='greeting'&&now-since>=(again?NEXT_GREETING:FIRST_GREETING)&&speed<STILL_SPEED){state='done';return 'offer';}
      return '';
    }
  };
}
