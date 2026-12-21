import * as THREE from './vendor/three.module.js';

// El local de ingreso es parte del mismo barrio y no hace avanzar el reloj.
const canvas=document.querySelector('#welcome-world');
try {
  const renderer=new THREE.WebGLRenderer({canvas,antialias:true,alpha:false});
  renderer.setPixelRatio(Math.min(devicePixelRatio||1,1.5));
  renderer.outputColorSpace=THREE.SRGBColorSpace;
  renderer.toneMapping=THREE.ACESFilmicToneMapping;
  const scene=new THREE.Scene();scene.background=new THREE.Color('#d9d5bb');
  const camera=new THREE.PerspectiveCamera(53,1,.1,60);
  camera.position.set(0,2.7,9.3);camera.lookAt(0,2.15,-4);
  scene.add(new THREE.HemisphereLight('#f7f1d8','#7a674a',2.15));
  const sun=new THREE.DirectionalLight('#fff0ce',2);sun.position.set(-4,9,6);scene.add(sun);
  const mat=(color,options={})=>new THREE.MeshStandardMaterial({color,roughness:.82,...options});
  const wall=mat('#e2cfaa'),wood=mat('#87583b'),dark=mat('#285743'),cream=mat('#f6e7c5'),gold=mat('#d9af66'),green=mat('#73946b');
  function box(x,y,z,w,h,d,m){const a=new THREE.Mesh(new THREE.BoxGeometry(w,h,d),m);a.position.set(x,y,z);scene.add(a);return a;}
  function ball(x,y,z,r,m,s=[1,1,1]){const a=new THREE.Mesh(new THREE.SphereGeometry(r,20,14),m);a.scale.set(...s);a.position.set(x,y,z);scene.add(a);return a;}
  box(0,-.16,0,17,.3,24,wood);box(0,3,-7,17,6,.3,wall);box(-8.5,3,0,.3,6,15,wall);box(8.5,3,0,.3,6,15,wall);
  for(let x=-8;x<9;x+=1.1)box(x,.012,0,.025,.012,20,gold);
  for(let x=-7;x<=7;x+=7){box(x,2.9,-6.78,.14,5.8,.14,wood);}
  box(-3.4,2.9,-6.78,5.1,2.1,.16,dark);box(-3.4,2.9,-6.66,4.8,1.8,.08,cream);
  const signCanvas=document.createElement('canvas');signCanvas.width=1024;signCanvas.height=400;const ctx=signCanvas.getContext('2d');ctx.fillStyle='#24533e';ctx.fillRect(0,0,1024,400);ctx.fillStyle='#f8edd2';ctx.textAlign='center';ctx.font='bold 82px system-ui';ctx.fillText('¡BIENVENIDOS!',512,160);ctx.font='46px system-ui';ctx.fillText('Tu historia empieza aquí',512,245);ctx.font='bold 31px system-ui';ctx.fillText('EMPRESARIO SIL',512,320);
  const signTexture=new THREE.CanvasTexture(signCanvas);signTexture.colorSpace=THREE.SRGBColorSpace;box(-3.4,2.9,-6.58,4.65,1.7,.05,new THREE.MeshBasicMaterial({map:signTexture}));
  box(-2.3,.68,-2.7,7,1.35,1.5,wood);box(-2.3,1.4,-2.7,7.2,.16,1.7,gold);
  for(let x=-5.1;x<1;x+=1.8){box(x,.67,-1.93,1.5,1,.06,gold);box(x,.67,-1.88,1.37,.87,.04,wood);}
  for(let y=1;y<=3.6;y+=1.3){box(-7.75,y,-4.4,1.3,.1,4.4,wood);for(let z=-6;z<-2;z+=.6){box(-7.65,y+.2,z,.55,.35,.32,[cream,gold,green][Math.floor((z+7)*4)%3]);}}
  box(4.9,2.1,-6.7,3.5,3.6,.16,wood);box(4.9,2.1,-6.58,3.15,3.25,.07,mat('#a7ced2',{roughness:.2}));
  for(const x of [4.1,5.6])box(x,2.1,-6.48,.1,3.2,.12,cream);box(4.9,2.1,-6.46,3.2,.1,.12,cream);
  const skin=mat('#c6895b'),hair=mat('#483023'),shirt=mat('#d59454');
  box(-.8,1.76,-3.25,1.05,1.25,.55,shirt);ball(-.8,2.67,-3.23,.45,skin);ball(-.8,2.97,-3.23,.43,hair,[1,.45,1]);
  for(const x of [-.95,-.65])ball(x,2.72,-2.83,.035,dark);
  for(const x of [-1.47,-.13])box(x,1.8,-3.25,.23,1.1,.27,shirt);
  box(-.8,1.48,-2.65,.75,.09,.52,cream);box(-.8,1.56,-2.65,.66,.08,.43,mat('#ece5d0'));
  for(const [x,z] of [[-6,1],[6,-3]]){box(x,.28,z,.7,.55,.7,mat('#a7734d'));for(const [dx,dy,dz] of [[0,.9,0],[-.32,.75,0],[.31,.82,.1],[0,1.2,-.1]])ball(x+dx,dy,z+dz,.42,green,[.9,1.2,.9]);}
  for(const x of [-5,1,6]){box(x,5.7,-2,.06,.6,.06,dark);ball(x,5.35,-2,.33,cream,[1,.4,1]);}
  function resize(){const w=canvas.clientWidth,h=canvas.clientHeight;if(!w||!h)return;renderer.setSize(w,h,false);camera.aspect=w/h;camera.updateProjectionMatrix();}
  window.addEventListener('resize',resize);resize();
  let start=performance.now();function animate(now){camera.position.x=Math.sin((now-start)/9000)*.12;camera.lookAt(-.65,2.1,-4);renderer.render(scene,camera);requestAnimationFrame(animate);}requestAnimationFrame(animate);
} catch(error){canvas.hidden=true;}
