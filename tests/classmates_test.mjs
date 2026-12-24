// Los compañeros recorren la calle, entran por la puerta y se ven dentro de la misma tienda.
import assert from 'node:assert/strict';
import * as THREE from '../public/vendor/three.module.js';
const pen=new Proxy({},{get:()=>()=>({}),set:()=>true});
globalThis.document={createElement:()=>({getContext:()=>pen})};
import fs from 'node:fs';
const options=JSON.parse(fs.readFileSync(new URL('../public/avatar-options.json',import.meta.url)));
let avatars={},asked=0;
globalThis.fetch=async url=>({ok:true,json:async()=>String(url).startsWith('avatar.php')?(asked++,{avatars}):options});
const settled=()=>new Promise(resolve=>setTimeout(resolve,5));
let clock=0;performance.now=()=>clock;
const {createClassmates,lineSlot,counterSlot}=await import('../public/classmates.mjs');
const streetScene=new THREE.Scene(),interiorScenes={market:new THREE.Scene(),bakery:new THREE.Scene()};
const shops=[{place:'market',side:1,z:12},{place:'bakery',side:-1,z:24}];
const mates=createClassmates({streetScene,interiorScenes,shops});
const ana={id:7,name:'Ana P.',place:'street',x:3,z:10,yaw:0},run=(s,at,place)=>{for(let i=0;i<s*20;i++){clock+=50;mates.update(at,place);}};
const street=streetScene.children[0],here={x:0,z:0};
await settled();
mates.sync([ana]);run(1,here,'street');
const person=street.children[0];
assert.ok(person.visible,'se la ve en la calle');
mates.sync([{...ana,x:3,z:14}]);run(4,here,'street');assert.ok(Math.abs(person.position.z-14)<.1,'camina hasta su lugar');
mates.sync([{...ana,place:'market',x:0,z:.9}]);run(.7,here,'street');
assert.equal(person.parent,street,'primero camina hasta la puerta');
run(4,here,'street');assert.equal(person.parent,interiorScenes.market,'entra al mercado');assert.ok(!person.visible);
run(3,{x:0,z:-3},'market');assert.ok(person.visible&&Math.abs(person.position.z-.9)<.1,'se la ve en la fila');
mates.sync([ana]);assert.equal(person.parent,street);assert.equal(person.position.x,7.4,'sale por la puerta');
mates.sync([{...ana,place:'market',x:0,z:.9}]);run(.05,{x:0,z:-3},'market');assert.equal(person.parent,interiorScenes.market,'si la miro desde adentro ya está adentro');
mates.sync([{...ana,place:'bakery',x:0,z:0}]);run(6,{x:0,z:1},'bakery');assert.ok(!person.visible,'su cocina es privada');
mates.sync(Array.from({length:35},(_,i)=>({...ana,id:i+1,x:(i%7)-3,z:i%9})));run(1,{x:0,z:-9},'street');
assert.equal(street.children.filter(p=>p.visible).length,16,'se limita la cantidad de personajes');
mates.sync([]);assert.equal(mates.count,0);assert.equal(street.children.length,0);
assert.ok(new Set(Array.from({length:14},(_,i)=>JSON.stringify(lineSlot(i)))).size===14,'cada uno tiene su lugar en la fila');
assert.ok(Math.abs(counterSlot([0]).x)>=.7);
console.log('Compañeros en la calle y en las tiendas: correcto');
// Un compañero que cambia su avatar se ve distinto en el mismo lugar.
{
  const before=interiorScenes.market.children.find(child=>child.visible!==undefined);
  avatars={7:{hair:'braids',hairColor:'blue',skin:'dark',face:'freckles',eyes:'green',outfit:'dress',top:'pink',bottom:'navy',extra:'bow'}};
  clock+=31000;const last={...ana,place:'street',x:3,z:12};mates.sync([last]);await settled();mates.sync([last]);run(1,here,'street');
  assert.ok(asked>=1);assert.equal(mates.count,1);assert.equal(street.children.length,1,'no queda duplicado');
  let green=false;street.children[0].traverse(m=>{if(m.name==='eyeL')green=true;});assert.ok(green&&street.children[0]!==before);
  console.log('Cambio de avatar de un compañero: correcto');
}
