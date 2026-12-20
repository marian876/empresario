import * as THREE from './vendor/three.module.js';
const canvas=document.querySelector('#welcome-city'),room=document.querySelector('#entry-room');
let renderer;
try{renderer=new THREE.WebGLRenderer({canvas,antialias:true});}catch(e){canvas.style.background='#83b6c0';}
let door,opening=false;
if(renderer){
 renderer.setPixelRatio(Math.min(devicePixelRatio,1.5));renderer.outputColorSpace=THREE.SRGBColorSpace;renderer.toneMapping=THREE.ACESFilmicToneMapping;
 const scene=new THREE.Scene();scene.background=new THREE.Color('#a9d8df');scene.fog=new THREE.Fog('#a9d8df',32,95);
 const camera=new THREE.PerspectiveCamera(46,1,.1,200);camera.position.set(9.2,6.8,20);camera.lookAt(0,3.3,0);
 scene.add(new THREE.HemisphereLight(0xf5fbef,0x526849,2));const sun=new THREE.DirectionalLight(0xffe1a7,2.3);sun.position.set(-8,20,12);scene.add(sun);
 const mat=(c,r=.85)=>new THREE.MeshStandardMaterial({color:c,roughness:r});
 const box=(x,y,z,w,h,d,m)=>{const o=new THREE.Mesh(new THREE.BoxGeometry(w,h,d),m);o.position.set(x,y,z);scene.add(o);return o};
 const cylinder=(x,y,z,r,h,m)=>{const o=new THREE.Mesh(new THREE.CylinderGeometry(r,r,h,12),m);o.position.set(x,y,z);scene.add(o);return o};
 const grass=mat('#88ad79'),walk=mat('#d3c1a3'),road=mat('#a49b8d'),cream=mat('#e5d6b8'),green=mat('#426c60'),trim=mat('#c6a06b'),wood=mat('#77523b'),glass=mat('#86aead',.25),dark=mat('#263f35');
 box(0,-.2,0,120,.4,120,grass);box(0,.01,12,120,.06,17,road);box(0,.12,5,120,.24,3,walk);
 // Un local con volumen, entrada y escaparates, rodeado por el barrio.
 box(1,4,0,13,8,8,cream);box(1,8.2,0,13.6,.45,8.5,dark);box(1,1.3,4.05,13,2.6,.14,green);box(1,4.2,4.05,13,3.2,.15,green);
 for(const x of [-3,5]){box(x,3.4,4.18,3,3.8,.14,trim);box(x,3.45,4.27,2.7,3.5,.12,glass);box(x,3.45,4.4,2.7,.10,.14,trim);box(x,1.58,4.43,3,.12,.3,trim);}
 box(1,3,4.22,2.9,5.5,.2,wood);box(1,3,4.34,2.6,5.2,.1,cream);
 door=new THREE.Group();door.position.set(-.25,.1,4.48);scene.add(door);const panel=new THREE.Mesh(new THREE.BoxGeometry(2.4,4.8,.18),wood);panel.position.set(1.2,2.4,0);door.add(panel);const pane=new THREE.Mesh(new THREE.BoxGeometry(1.95,2.8,.08),glass);pane.position.set(1.2,3.1,.13);door.add(pane);const knob=new THREE.Mesh(new THREE.SphereGeometry(.09,12,8),mat('#f5d784'));knob.position.set(2.1,2,.18);door.add(knob);
 box(1,6.5,4.35,8.9,1.25,.28,dark);const label=document.createElement('canvas');label.width=1024;label.height=180;const ctx=label.getContext('2d');ctx.fillStyle='#224d3d';ctx.fillRect(0,0,1024,180);ctx.strokeStyle='#e9c47c';ctx.lineWidth=8;ctx.strokeRect(5,5,1014,170);ctx.fillStyle='#fff5d6';ctx.textAlign='center';ctx.font='bold 70px system-ui';ctx.fillText('BIENVENIDOS',512,112);const tex=new THREE.CanvasTexture(label);tex.colorSpace=THREE.SRGBColorSpace;const sign=new THREE.Mesh(new THREE.PlaneGeometry(8.5,1.1),new THREE.MeshBasicMaterial({map:tex}));sign.position.set(1,6.5,4.51);scene.add(sign);
 for(const x of [-6,8]){cylinder(x,1,4.2,.16,2,wood);box(x,2.1,4.2,1.1,.18,1,trim);for(let i=0;i<6;i++){const leaf=new THREE.Mesh(new THREE.SphereGeometry(.52,12,8),mat(i%2?'#78a168':'#5e8c64'));leaf.position.set(x+(i%3-1)*.4,2.7+Math.floor(i/3)*.4,4.2);scene.add(leaf);}}
 for(const [x,z,c] of [[-13,-3,'#c89980'],[14,-4,'#c8b39a'],[-21,-6,'#b8c4a8'],[22,-7,'#d0a887']]){box(x,4,z,9,8,9,mat(c));box(x,8.2,z,9.5,.4,9.5,dark);for(const y of [2.5,5.5])for(const dx of [-2,1.5]){box(x+dx,y,z+4.55,2,2.2,.1,trim);box(x+dx,y,z+4.63,1.7,1.9,.1,glass);}}
 const clouds=[];for(let i=0;i<7;i++){const g=new THREE.Group();for(let j=0;j<4;j++){const b=new THREE.Mesh(new THREE.SphereGeometry(1.2,12,8),mat('#f8f7ec'));b.scale.set(1.4,.55,1);b.position.set(j*1.4,(j%2)*.3,0);g.add(b);}g.position.set(-30+i*10,15+(i%2)*2,-15);scene.add(g);clouds.push(g);}
 // La segunda cámara muestra el interior mientras se completa el registro.
 const inside=new THREE.Scene();inside.background=new THREE.Color('#dfc7a2');inside.add(new THREE.HemisphereLight(0xfff7d5,0x736853,2));const lamp=new THREE.DirectionalLight(0xffedca,1.7);lamp.position.set(0,9,5);inside.add(lamp);
 const insideCamera=new THREE.PerspectiveCamera(58,1,.1,100);insideCamera.position.set(1.8,3.5,8);insideCamera.lookAt(-1.5,2.5,-2);
 const ib=(x,y,z,w,h,d,m)=>{const o=new THREE.Mesh(new THREE.BoxGeometry(w,h,d),m);o.position.set(x,y,z);inside.add(o);return o};
 ib(0,-.1,0,18,.2,18,mat('#b58a64'));ib(0,4,-6,18,8,.3,mat('#e1c9a3'));ib(-8,4,0,.3,8,12,mat('#d5b994'));ib(0,7.9,0,18,.2,12,mat('#f4e2ba'));
 for(let x=-8;x<9;x+=1.4)ib(x,.015,0,.025,.02,12,mat('#947355'));
 ib(-3,1.1,-1.7,6.4,2.2,1.4,wood);ib(-3,2.25,-1.7,6.8,.18,1.7,trim);for(const x of [-5.2,-3,-.8])ib(x,1.1,-.98,1.7,1.35,.04,mat('#a46f46'));
 ib(-4.7,4.5,-5.75,4.5,1.4,.12,dark);const insideSign=new THREE.Mesh(new THREE.PlaneGeometry(4.2,.8),new THREE.MeshBasicMaterial({map:tex}));insideSign.position.set(-4.7,4.55,-5.65);inside.add(insideSign);
 for(const y of [1.5,2.7,3.9]){ib(2.7,y,-5.65,4,.12,.7,wood);for(let x=1.1;x<4.6;x+=.65){const b=ib(x,y+.37,-5.45,.45,.65,.34,mat(x%1.3<.7?'#cf8b58':'#8fa899'));b.rotation.y=.08;}}
 const skin=mat('#b9815c'),shirt=mat('#e0ad62'),hair=mat('#543b2c');ib(-3.4,2.65,-2.6,.8,1.2,.45,shirt);const head=new THREE.Mesh(new THREE.SphereGeometry(.39,20,16),skin);head.position.set(-3.4,3.48,-2.6);inside.add(head);const hairMesh=new THREE.Mesh(new THREE.SphereGeometry(.41,18,12,0,Math.PI*2,0,1.35),hair);hairMesh.position.set(-3.4,3.56,-2.6);inside.add(hairMesh);for(const x of [-3.54,-3.26]){const eye=new THREE.Mesh(new THREE.SphereGeometry(.035,8,6),dark);eye.position.set(x,3.51,-2.23);inside.add(eye);}
 function size(){renderer.setSize(innerWidth,innerHeight,false);camera.aspect=insideCamera.aspect=innerWidth/innerHeight;camera.updateProjectionMatrix();insideCamera.updateProjectionMatrix()}size();addEventListener('resize',size);
 const clock=new THREE.Clock();function animate(){requestAnimationFrame(animate);const t=clock.getDelta();for(const c of clouds){c.position.x+=t*.25;if(c.position.x>45)c.position.x=-45}door.rotation.y+=((opening||!room.hidden?-1.1:0)-door.rotation.y)*.08;renderer.render(room.hidden?scene:inside,room.hidden?camera:insideCamera)}animate();
}
function open(){if(opening||!room.hidden)return;opening=true;setTimeout(()=>{room.hidden=false;opening=false;document.body.classList.add('in-room');document.querySelector('#close-welcome').focus()},450)}function close(){room.hidden=true;document.body.classList.remove('in-room');document.querySelector('#enter-welcome').focus()}
document.querySelector('#enter-welcome').addEventListener('click',open);document.querySelector('#close-welcome').addEventListener('click',close);canvas.addEventListener('click',open);document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!room.hidden)close()});
