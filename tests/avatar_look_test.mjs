// Cada opción de la lista produce un personaje, y los avatares iniciales son válidos.
import assert from 'node:assert/strict';
import fs from 'node:fs';
import * as THREE from '../public/vendor/three.module.js';
import {createPerson,posePerson} from '../public/neighborhood-people.mjs';
import {FALLBACKS,avatarFor,avatarLook} from '../public/avatar-look.mjs';
const options=JSON.parse(fs.readFileSync(new URL('../public/avatar-options.json',import.meta.url)));
for(const avatar of FALLBACKS)for(const [part,group] of Object.entries(options))assert.ok(avatar[part] in group.options,part);
assert.equal(avatarFor(3,null),FALLBACKS[3]);
const scene=new THREE.Scene(),shapes=new Set(),base=FALLBACKS[0];
const outline=group=>{let n=0;const c=[];group.traverse(m=>{if(m.isMesh){n+=m.geometry.attributes.position.count;c.push(m.geometry.attributes.color.array.reduce((a,b)=>a+b,0).toFixed(1));}});return n+'|'+c.join();};
let total=0;
for(const [part,group] of Object.entries(options)){
  const seen=new Set();
  for(const key of Object.keys(group.options)){
    const person=createPerson(scene,avatarLook({...base,[part]:key},options));posePerson(person,1,1);
    const box=new THREE.Box3().setFromObject(person.group);
    assert.ok(box.min.y>-.05&&box.max.y<2.3&&[box.min.x,box.max.z].every(Number.isFinite),part+' '+key);
    seen.add(outline(person.group));total++;
  }
  assert.equal(seen.size,Object.keys(group.options).length,'cada opción de «'+group.label+'» se nota');
}
// Al caminar, la rodilla se dobla y se estira, y el codo acompaña.
const walker=createPerson(scene,avatarLook(base,options)),knee=[],elbow=[];
for(let i=0;i<90;i++){walker.group.position.z=i/30*1.1;posePerson(walker,i/30,1);if(i>20){knee.push(walker.rig.shinL.rotation.x);elbow.push(walker.rig.elbowL.rotation.x);}}
assert.ok(Math.max(...knee)>.8&&Math.min(...knee)<.3&&Math.min(...knee)>=0,'rodilla '+Math.min(...knee)+' a '+Math.max(...knee));
assert.ok(Math.max(...elbow)-Math.min(...elbow)>.4,'codo');
console.log('Avatares ('+total+' opciones) y caminata: correctos');
