import assert from 'node:assert/strict';
import * as THREE from 'three';
import {createPerson,posePerson,syncPerson} from '../public/neighborhood-people.mjs';

const scene=new THREE.Scene();
const workerLook={apron:true,style:'bob',phase:1.4};
const person=createPerson(scene,workerLook);
const hips=person.group.getObjectByName('hips'),torso=person.group.getObjectByName('torso');
const mirror=person.group.clone(true);
scene.add(mirror);

for(const time of [0,.196,.589,1.1]){
  posePerson(person,time,1);
  syncPerson(mirror,person);
  scene.updateMatrixWorld(true);
  const hipBox=new THREE.Box3().setFromObject(hips);
  assert.ok(hipBox.intersectsBox(new THREE.Box3().setFromObject(torso)),'el torso debe tocar la cadera');
  for(const leg of [person.left,person.right]){
    assert.ok(hipBox.intersectsBox(new THREE.Box3().setFromObject(leg)),'la pierna debe tocar la cadera mientras camina');
  }
  for(const name of ['head','left','right','armL','elbowR','shinL','eyeR']){
    const limb=person.rig[name],reflection=mirror.getObjectByName(name);
    assert.ok(reflection.quaternion.equals(limb.quaternion),'la vidriera debe repetir la pose del personaje');
    assert.ok(reflection.scale.equals(limb.scale),'la vidriera debe repetir el parpadeo');
  }
}

posePerson(person,4.7-.6-workerLook.phase*.23+.08);
scene.updateMatrixWorld(true);
assert.ok(person.rig.eyeL.scale.y<.2,'los ojos pueden parpadear sin deformar la cara');
for(const leg of [person.left,person.right]){
  const sole=leg.getObjectByName('sole'),bottom=new THREE.Box3().setFromObject(sole).min.y;
  assert.ok(bottom>=0&&bottom<.03,'el pie debe apoyar junto al suelo');
}
person.group.traverse(part=>{
  if(part.isMesh)assert.ok(part.geometry.attributes.position.array.every(Number.isFinite),'los detalles deben tener geometría válida');
});
console.log('Pruebas de geometría, animación y poses de vidriera: correctas');
