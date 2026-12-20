import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
import * as THREE from 'three';

// Prueba el modelo real del juego en sus posiciones extremas de caminar.
const source=fs.readFileSync(new URL('../public/city.js',import.meta.url),'utf8');
const start=source.indexOf('function shopPerson('),end=source.indexOf('\nfunction makeInterior(',start);
assert.ok(start>=0&&end>start);
const material=(color,extra={})=>new THREE.MeshStandardMaterial({color,...extra});
const context={THREE,material,mats:{warm:material('#fff0bf'),dark:material('#374d49')}};
const create=vm.runInNewContext('('+source.slice(start,end)+')',context);
const scene=new THREE.Scene(),person=create(scene,'#bc765d');
const hips=person.group.getObjectByName('hips'),torso=person.group.getObjectByName('torso');
assert.ok(hips&&torso);
for(const swing of [-.3,0,.3]){
  person.left.rotation.x=swing;person.right.rotation.x=-swing;scene.updateMatrixWorld(true);
  const hipBox=new THREE.Box3().setFromObject(hips),torsoBox=new THREE.Box3().setFromObject(torso);
  assert.ok(hipBox.intersectsBox(torsoBox),'el torso debe tocar la cadera');
  for(const leg of [person.left,person.right]){
    assert.ok(hipBox.intersectsBox(new THREE.Box3().setFromObject(leg)),'la pierna debe tocar la cadera mientras camina');
  }
}
person.left.rotation.x=0;person.right.rotation.x=0;scene.updateMatrixWorld(true);
for(const leg of [person.left,person.right]){
  const sole=leg.getObjectByName('sole'),bottom=new THREE.Box3().setFromObject(sole).min.y;
  assert.ok(bottom>=0&&bottom<.03,'el pie debe apoyar junto al suelo');
}
console.log('Pruebas de geometría y animación de personajes: correctas');
