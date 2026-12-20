import assert from 'node:assert/strict';
import * as THREE from 'three';
import {applyFoodInventory,projectFoodInventory} from '../public/food_inventory.mjs';
const scene=new THREE.Scene();
const shelf=new THREE.Group();shelf.name='shop-food-inventory';scene.add(shelf);
for(let i=0;i<4;i++){const item=new THREE.Group();item.userData.stockIndex=i;item.visible=false;shelf.add(item);}
const kitchen=new THREE.Group();kitchen.name='kitchen-food-inventory';scene.add(kitchen);
for(const ingredient of ['harina_basica','harina_selecta','azucar_basica'])for(let i=0;i<3;i++){const item=new THREE.Group();item.userData={ingredient,stockIndex:i};item.visible=false;kitchen.add(item);}
for(const name of ['bowl','mixer']){const item=new THREE.Group();item.name='kitchen-equipment-'+name;item.visible=false;scene.add(item);}
for(const name of ['basic','efficient']){const oven=new THREE.Group();oven.name='kitchen-oven-'+name;oven.visible=false;scene.add(oven);}
const exterior=scene.clone(true);
function update(state){for(const root of [scene,exterior])applyFoodInventory(root,state);}
function visible(root,name){return root.getObjectByName(name).children.filter(o=>o.visible).length;}
update({units:0,materials:{},oven:null});
for(const root of [scene,exterior]){assert.equal(visible(root,'shop-food-inventory'),0);assert.equal(visible(root,'kitchen-food-inventory'),0);assert.equal(root.getObjectByName('kitchen-oven-basic').visible,false);assert.equal(root.getObjectByName('kitchen-oven-efficient').visible,false);}
update({units:3,materials:{harina_basica:2,harina_selecta:1,azucar_basica:{quantity:1}},oven:'efficient',equipment:{bowl:true,mixer:true}});
for(const root of [scene,exterior]){assert.equal(visible(root,'shop-food-inventory'),3);assert.equal(visible(root,'kitchen-food-inventory'),4);assert.equal(root.getObjectByName('kitchen-oven-basic').visible,false);assert.equal(root.getObjectByName('kitchen-oven-efficient').visible,true);assert.equal(root.getObjectByName('kitchen-equipment-bowl').visible,true);assert.equal(root.getObjectByName('kitchen-equipment-mixer').visible,true);}
update({units:1,materials:{harina_basica:0,harina_selecta:1,azucar_basica:0},oven:'basic'});
for(const root of [scene,exterior]){assert.equal(visible(root,'shop-food-inventory'),1);assert.equal(visible(root,'kitchen-food-inventory'),1);assert.equal(root.getObjectByName('kitchen-oven-basic').visible,true);assert.equal(root.getObjectByName('kitchen-oven-efficient').visible,false);assert.equal(root.getObjectByName('kitchen-equipment-bowl').visible,false);}
update({units:0,materials:{},oven:null});assert.equal(visible(scene,'shop-food-inventory'),0);assert.equal(visible(exterior,'kitchen-food-inventory'),0);
const sanitized=projectFoodInventory({units:-5,materials:{harina_basica:-1,azucar_basica:'2'},oven:'inventado'});assert.equal(sanitized.units,0);assert.equal(sanitized.materials.harina_basica,0);assert.equal(sanitized.materials.azucar_basica,2);assert.equal(sanitized.oven,null);
console.log('Inventario visual de puesto y cocina, interior y vidrieras: correcto');
