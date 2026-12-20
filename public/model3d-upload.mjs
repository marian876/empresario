import * as THREE from './vendor/three.module.js';
import {parsePrintModel} from './model3d.mjs?v=20261217-dimensiones';
const input=document.querySelector('#model3d-file'),button=document.querySelector('#model3d-upload'),status=document.querySelector('#model3d-status'),url=document.querySelector('#maker-url'),canvas=document.querySelector('#model3d-preview');
let renderer,preview,animation;
function show(model){
 if(!renderer){renderer=new THREE.WebGLRenderer({canvas,antialias:true,alpha:true});renderer.setPixelRatio(Math.min(devicePixelRatio,2));renderer.setSize(360,220,false);}
 if(animation)cancelAnimationFrame(animation);
 const scene=new THREE.Scene(),camera=new THREE.PerspectiveCamera(40,360/220,.01,100);scene.add(new THREE.HemisphereLight(0xffffff,0x8d8b83,2.3));const light=new THREE.DirectionalLight(0xffffff,2);light.position.set(3,6,4);scene.add(light);
 const [x,y,z]=model.userData.modelSize,scale=2/Math.max(x,y,z);model.scale.setScalar(scale);model.position.y=-y*scale/2;scene.add(model);camera.position.set(3,2.5,4);camera.lookAt(0,0,0);canvas.hidden=false;
 function draw(){model.rotation.y+=.007;renderer.render(scene,camera);animation=requestAnimationFrame(draw);}draw();preview=model;
}
button.addEventListener('click',async()=>{
 const file=input.files?.[0],format=file?.name.split('.').pop().toLowerCase();
 if(!file||!['stl','3mf'].includes(format)){status.textContent='Elegí un archivo STL o 3MF.';return;}
 if(file.size>8*1024*1024){status.textContent='El archivo supera los 8 MB.';return;}
 if(!/^https:\/\/(www\.)?makerworld\.com\//i.test(url.value.trim())){status.textContent='Primero pegá el enlace del diseño de MakerWorld.';return;}
 button.disabled=true;status.textContent='Abriendo y guardando el modelo…';const requestedUrl=url.value.trim();
 try{
  // El servidor comprueba el tamaño descomprimido de 3MF antes de procesarlo.
  const data=new FormData();data.append('url',url.value);data.append('model',file);
  const response=await fetch('model3d.php',{method:'POST',body:data,cache:'no-store'}),result=await response.json();if(!response.ok||!result.ok)throw new Error(result.error||'No se pudo guardar el modelo.');
  const bytes=await file.arrayBuffer(),model=parsePrintModel(bytes,format);
  if(url.value.trim()!==requestedUrl){status.textContent='El archivo quedó vinculado al enlace anterior. Si cambiaste de diseño, cargá el archivo correspondiente.';return;}
  show(model);
  status.textContent='Modelo 3D guardado. Confirmá que corresponda a la placa y al perfil elegidos.';
  const start=document.querySelector('button[value="start"]');if(start)start.disabled=true;
 }catch(error){status.textContent=error.message||'No se pudo abrir este modelo 3D.';}
 finally{button.disabled=false;}
});
url.addEventListener('input',()=>{if(preview){canvas.hidden=true;status.textContent='Si cambiaste de diseño, cargá su archivo 3D correspondiente.';}});

let automaticVersion=0,automaticController=null;
window.addEventListener('makerworld:clear',()=>{
 automaticVersion++;automaticController?.abort();canvas.hidden=true;
 status.textContent='Pegá un enlace y elegí un perfil para cargar la pieza.';
});
window.addEventListener('makerworld:profile',async(event)=>{
 const {url:link,profileId,plate,plates}=event.detail||{};const version=++automaticVersion;
 automaticController?.abort();automaticController=new AbortController();canvas.hidden=true;
 if(!profileId||!plate){status.textContent='MakerWorld no publicó el identificador del perfil 3D.';return;}
 if(plates!==1){status.textContent='Este perfil contiene varias placas; elegí uno de una sola placa para ver la pieza correcta en el taller.';return;}
 status.textContent='Cargando automáticamente el modelo 3D…';
 try{
  const fields={url:link,profile_id:profileId,plate:String(plate)};
  const request=async(action,extra={})=>{
   const response=await fetch('model3d_auto.php',{method:'POST',body:new URLSearchParams({...fields,...extra,action}),signal:automaticController.signal,cache:'no-store'});
   const result=await response.json();if(!response.ok||!result.ok)throw new Error(result.error||'No se pudo cargar el modelo 3D.');return result.model;
  };
  const pending=await request('download');if(version!==automaticVersion)return;
  const response=await fetch('model3d.php?id='+encodeURIComponent(pending.id),{signal:automaticController.signal,cache:'no-store'});
  if(!response.ok)throw new Error('No se pudo abrir el modelo descargado.');
  const model=parsePrintModel(await response.arrayBuffer(),pending.format);if(version!==automaticVersion)return;
  await request('attach',{id:pending.id});if(version!==automaticVersion)return;
  show(model);status.textContent='Modelo 3D cargado automáticamente para este perfil. Se verá en la impresora durante el trabajo.';
  const start=document.querySelector('button[value="start"]');if(start)start.disabled=true;
 }catch(error){if(error.name!=='AbortError'&&version===automaticVersion)status.textContent=error.message||'No se pudo cargar el modelo 3D.';}
});

if(window.businessMakerProfile)window.dispatchEvent(new CustomEvent('makerworld:profile',{detail:window.businessMakerProfile}));
