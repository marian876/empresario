// Vista previa del avatar: el mismo personaje que ven los compañeros en la ciudad.
import * as THREE from './vendor/three.module.js';
import {createPerson,posePerson} from './neighborhood-people.mjs?v=figuras-1';
import {avatarLook,STARTS,suggested} from './avatar-look.mjs?v=2';

const {avatar,options}=JSON.parse(document.querySelector('#avatar-data').textContent);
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

let people=[],turn=.35,dragging=null,greetUntil=0;
const read=()=>Object.fromEntries(Object.keys(options).map(part=>{const field=form.elements[part];return [part,options[part].together?(field.checked?'yes':'no'):field.value];}));
function fill(choice){for(const part of Object.keys(options)){const field=form.elements[part];if(options[part].together)field.checked=choice[part]==='yes';else field.value=choice[part];}}
const worn=()=>form.elements.figure.value;
/** Antes de elegir se ven los dos personajes; después, solo el propio. */
function dress(){
  const old=people,looks=worn()?[read()]:[STARTS.boy,STARTS.girl];
  people=looks.map((look,i)=>{
    const person=createPerson(turntable,avatarLook(look,options));if(looks.length>1)person.group.position.x=i?.36:-.36;
    person.group.traverse(mesh=>{if(mesh.isMesh)mesh.castShadow=true;});return person;
  });
  for(const person of old)person.group.removeFromParent();
  stand.scale.x=looks.length>1?1.35:1;offer();
}
const open=new Set();
/** Muestra lo que corresponde a la figura y a la ropa elegidas. */
function offer(){
  const figure=worn();form.classList.toggle('is-starting',!figure);
  document.querySelector('#avatar-title').textContent=figure?'¿Cómo te van a ver tus compañeros?':'Primero elegí tu personaje';
  document.querySelector('#avatar-random').hidden=!figure;
  for(const field of form.querySelectorAll('fieldset')){
    const part=field.dataset.part,more=field.querySelector('.more');let others=0;
    for(const input of field.querySelectorAll('input')){
      const other=!suggested(input.type==='checkbox'?options[input.name]:options[part].options[input.value],figure);if(other&&!input.checked)others++;
      input.parentElement.hidden=other&&!input.checked&&!open.has(part);
    }
    if(more){more.hidden=!others;more.textContent=open.has(part)?'Ver menos':'Ver más';more.setAttribute('aria-expanded',String(open.has(part)));}
  }
  const whole=form.elements.outfit.value==='dress';
  // El vestido ocupa el lugar de la ropa de abajo.
  for(const part of ['legs','bottom'])form.querySelector(`[data-part=${part}]`).hidden=whole;
  form.querySelector('[data-part=top] legend').textContent=whole?'Color del vestido':options.top.label;
}
// Al cambiar de figura se conservan los colores y se recuerda lo que tenía puesto cada una.
const wardrobe={};
function changeFigure(figure,before){
  if(before)wardrobe[before]={...read(),figure:before};
  const start=wardrobe[figure]??STARTS[figure];
  if(!before||wardrobe[figure])fill(start);
  else fill({...start,...Object.fromEntries(['hairColor','skin','eyes','face','freckles','top','bottom','glasses'].map(part=>[part,wardrobe[before][part]]))});
  open.clear();
}
let figureBefore='';
form.addEventListener('click',event=>{
  const more=event.target.closest('.more');if(!more)return;
  const part=more.closest('fieldset').dataset.part;if(!open.delete(part))open.add(part);offer();
});
const dirty=()=>{status.textContent='Todavía no guardaste este cambio.';status.className='';};
form.addEventListener('change',event=>{
  if(event.target.name==='figure'){changeFigure(worn(),figureBefore);figureBefore=worn();}
  dress();dirty();
});
document.querySelector('#avatar-random').addEventListener('click',()=>{
  fill(Object.fromEntries(Object.entries(options).map(([part,group])=>{if(group.together)return [part,suggested(group,worn())&&Math.random()<.3?'yes':'no'];const keys=part==='figure'?[worn()]:Object.keys(group.options).filter(key=>suggested(group.options[key],worn()));return [part,keys[Math.floor(Math.random()*keys.length)]];})));
  dress();dirty();
});
form.addEventListener('submit',async event=>{
  event.preventDefault();const button=form.querySelector('[type=submit]');button.disabled=true;status.textContent='Guardando…';status.className='';
  try{
    const response=await fetch('avatar.php',{method:'POST',body:new URLSearchParams({csrf:form.elements.csrf.value,...read()})}),result=await response.json();
    if(!response.ok)throw Error(result.error);
    status.textContent='¡Listo! Así te van a ver tus compañeros.';status.className='is-saved';greetUntil=performance.now()+2600;
  }catch(error){status.textContent=error instanceof SyntaxError||error instanceof TypeError?'No se pudo guardar. Revisá tu conexión y probá de nuevo.':error.message;status.className='is-error';}
  button.disabled=false;
});
canvas.addEventListener('pointerdown',event=>{dragging=event.clientX;canvas.setPointerCapture(event.pointerId);});
canvas.addEventListener('pointermove',event=>{if(dragging===null)return;turn+=(event.clientX-dragging)*.012;dragging=event.clientX;});
for(const name of ['pointerup','pointercancel'])canvas.addEventListener(name,()=>{dragging=null;});

fill(avatar??STARTS.boy);
if(avatar)figureBefore=avatar.figure;else for(const input of form.elements.figure)input.checked=false;
dress();
function frame(now){
  const {clientWidth:w,clientHeight:h}=canvas;
  if(w&&h){
    if(canvas.width!==Math.floor(w*renderer.getPixelRatio())||canvas.height!==Math.floor(h*renderer.getPixelRatio())){renderer.setSize(w,h,false);camera.aspect=w/h;const away=Math.max(4.8,(people.length>1?3.9:3.1)/camera.aspect);camera.position.set(0,1.2,away);camera.lookAt(0,.95,0);camera.updateProjectionMatrix();}
    turntable.rotation.y=turn;for(const person of people)posePerson(person,now/1000,0,0,now<greetUntil?'wave':'');renderer.render(scene,camera);
  }
  requestAnimationFrame(frame);
}
requestAnimationFrame(frame);
