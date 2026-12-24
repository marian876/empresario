import assert from 'node:assert/strict';
import {createApproach,firstName,counterSpeech,FIRST_GREETING,NEXT_GREETING,REARM} from '../public/approach-talk.mjs';

assert.equal(firstName('Pérez, Ana María'),'Ana');assert.equal(firstName('GÓMEZ, BETO'),'Beto');
assert.equal(firstName('Ana'),'Ana');assert.equal(firstName(''),'');assert.equal(firstName('Pérez,'),'');
assert.match(counterSpeech({place:'market',name:'Ana'}),/^¡Hola, Ana! /);
assert.match(counterSpeech({place:'market',again:true}),/^¡Hola de nuevo! /);
assert.doesNotMatch(counterSpeech({place:'shop',staffed:false}),/Hola/);

const talk=createApproach();let t=1000;const at='market';
assert.equal(talk.update(t,{at}),'greet','primero saluda');
assert.equal(talk.update(t+500,{at}),'','todavía no ofrece');
assert.equal(talk.update(t+=FIRST_GREETING,{at,speed:8.5}),'','si sigue de largo no abre nada');
assert.equal(talk.update(t+=50,{at,speed:0}),'offer','ofrece al detenerse');
assert.equal(talk.update(t+=60000,{at}),'','no se reabre después de cerrar');
assert.equal(talk.update(t+=10,{}),'');assert.equal(talk.update(t+=REARM/2,{at}),'','un paso atrás no alcanza');
talk.update(t+=10,{});talk.update(t+=REARM,{});
assert.equal(talk.update(t+=10,{at}),'greet','al volver saluda otra vez');assert.ok(talk.again);
assert.equal(talk.update(t+=NEXT_GREETING,{at}),'offer');

const passing=createApproach();
assert.equal(passing.update(0,{at,speed:8.5}),'greet');passing.update(400,{});
assert.equal(passing.update(500,{at}),'','pasar corriendo no abre opciones');
const busy=createApproach();
assert.equal(busy.update(0,{at,busy:true}),'');busy.update(1,{at});busy.update(2,{at,busy:true});
assert.equal(busy.update(9000,{at}),'','otra ventana cancela el ofrecimiento');
const key=createApproach();key.update(0,{at});key.finish();
assert.equal(key.update(9000,{at}),'','la tecla E no abre dos veces');
console.log('Conversación al acercarse: correcta');
