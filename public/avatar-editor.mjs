// Vista previa del avatar: el mismo personaje que ven los compañeros en la ciudad.
import * as THREE from './vendor/three.module.js';
import {createPerson,posePerson} from './neighborhood-people.mjs?v=pelicula-2';
import {avatarFor,avatarLook} from './avatar-look.mjs?v=1';

const {student,avatar,options}=JSON.parse(document.querySelector('#avatar-data').textContent);
const form=document.querySelector('#avatar-form'),status=document.querySelector('#avatar-status'),canvas=document.querySelector('#avatar-view');
const renderer=new THREE.WebGLRenderer({canvas,antialias:true,alpha:true});
renderer.setPixelRatio(Math.min(devicePixelRatio,2));renderer.toneMapping=THREE.NeutralToneMapping;renderer.toneMappingExposure=1.05;
renderer.shadowMap.enabled=true;
const scene=new THREE.Scene(),camera=new THREE.PerspectiveCamera(27,1,.1,20),turntable=new THREE.Group();scene.add(turntable);
scene.add(new THREE.HemisphereLight('#fff4e0','#e0a878',1.7));
const sun=new THREE.DirectionalLight('#ffe2b0',2.6);sun.position.set(2.2,3.4,3.2);sun.castShadow=true;sun.shadow.mapSize.set(1024,1024);sun.shadow.radius=6;
Object.assign(sun.shadow.camera,{left:-1.4,right:1.4,top:2.2,bottom:-1});scene.add(sun);
const rim=new THREE.DirectionalLight('#9fd4ff',1.6);rim.position.set(-2.5,2.5,-2.5);scene.add(rim);
const stand=new THREE.Mesh(new THREE.CylinderGeometry(.62,.68,.09,48),new THREE.MeshStandardMaterial({color:'#ffd36b',roughness:.7}));stand.position.y=-.045;stand.receiveShadow=true;scene.add(stand);

let person=null,turn=.35,dragging=null,greetUntil=0;
const read=()=>Object.fromEntries(Object.keys(options).map(part=>[part,form.elements[part].value]));
function fill(choice){for(const part of Object.keys(options))form.elements[part].value=choice[part];}
function dress(){
  const old=person;person=createPerson(turntable,avatarLook(read(),options));
  person.group.traverse(mesh=>{if(mesh.isMesh)mesh.castShadow=true;});
  old?.group.removeFromParent();
}
const dirty=()=>{status.textContent='Todavía no guardaste este cambio.';status.className='';};
form.addEventListener('change',()=>{dress();dirty();});
document.querySelector('#avatar-random').addEventListener('click',()=>{
  fill(Object.fromEntries(Object.entries(options).map(([part,group])=>{const keys=Object.keys(group.options);return [part,keys[Math.floor(Math.random()*keys.length)]];})));
  dress();dirty();
});
form.addEventListener('submit',async event=>{
  event.preventDefault();const button=form.querySelector('[type=submit]');button.disabled=true;status.textContent='Guardando…';status.className='';
  try{
    const response=await fetch('avatar.php',{method:'POST',body:new URLSearchParams(new FormData(form))}),result=await response.json();
    if(!response.ok)throw Error(result.error);
    status.textContent='¡Listo! Así te van a ver tus compañeros.';status.className='is-saved';greetUntil=performance.now()+2600;
  }catch(error){status.textContent=error instanceof SyntaxError||error instanceof TypeError?'No se pudo guardar. Revisá tu conexión y probá de nuevo.':error.message;status.className='is-error';}
  button.disabled=false;
});
canvas.addEventListener('pointerdown',event=>{dragging=event.clientX;canvas.setPointerCapture(event.pointerId);});
canvas.addEventListener('pointermove',event=>{if(dragging===null)return;turn+=(event.clientX-dragging)*.012;dragging=event.clientX;});
for(const name of ['pointerup','pointercancel'])canvas.addEventListener(name,()=>{dragging=null;});

fill(avatarFor(student,avatar));dress();
function frame(now){
  const {clientWidth:w,clientHeight:h}=canvas;
  if(w&&h){
    if(canvas.width!==Math.floor(w*renderer.getPixelRatio())||canvas.height!==Math.floor(h*renderer.getPixelRatio())){renderer.setSize(w,h,false);camera.aspect=w/h;const away=Math.max(4.6,2.9/camera.aspect);camera.position.set(0,1.2,away);camera.lookAt(0,.90,0);camera.updateProjectionMatrix();}
    turntable.rotation.y=turn;posePerson(person,now/1000,0,0,now<greetUntil?'wave':'');renderer.render(scene,camera);
  }
  requestAnimationFrame(frame);
}
requestAnimationFrame(frame);
