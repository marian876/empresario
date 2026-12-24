import * as THREE from './vendor/three.module.js';
import {parsePrintModel,fitPrintModel} from './model3d.mjs?v=20261217-dimensiones';
import {projectPrintInventory} from './print_inventory.mjs?v=20261217-inventario';
import {applyFoodInventory,projectFoodInventory} from './food_inventory.mjs?v=20261219-equipos-reloj2';
import {overlaps,pedestrianShouldTurn,shouldAutoEnter,blocksInteriorView,vegetationClearOfBuildings} from './physics.mjs?v=locales-1';
import {streetArchitecture,streetCar} from './street-art.mjs?v=calle-1';
import {interiorFittings,kitchenDisplay,kitchenFixtures} from './interior-art.mjs?v=cocina-1';
import {kitchenIsland,kitchenBaking,kitchenStaffRoute,kitchenBlocks,atKitchenIsland} from './kitchen-layout.mjs?v=cocina-1';
import {updateShoppingList,toggleShoppingList} from './shopping-list.mjs?v=2';
import {createClassmates} from './classmates.mjs?v=1';
import {createShopQueue,QUEUE_PLACES} from './shop-queue.mjs?v=1';
import {createPerson,posePerson,syncPerson} from './neighborhood-people.mjs?v=personajes-1';

const canvas = document.querySelector('#world');
const helpButton = document.querySelector('#help-toggle');
const room = document.querySelector('#room');
const frame = document.querySelector('#interior');
const prompt = document.querySelector('#prompt');
let scene = new THREE.Scene();
function makeSky(){
  const canvas=document.createElement('canvas');canvas.width=2048;canvas.height=1024;
  const ctx=canvas.getContext('2d'),gradient=ctx.createLinearGradient(0,0,0,canvas.height);
  gradient.addColorStop(0,'#548eb7');gradient.addColorStop(.29,'#8fc1d2');gradient.addColorStop(.49,'#d9e9dc');gradient.addColorStop(.55,'#e2ecdc');gradient.addColorStop(1,'#b7cfbd');
  ctx.fillStyle=gradient;ctx.fillRect(0,0,canvas.width,canvas.height);
  function cloud(x,y,scale){
    ctx.save();ctx.translate(x,y);ctx.scale(scale,scale*.42);ctx.filter='blur(10px)';
    const glow=ctx.createLinearGradient(0,-100,0,65);glow.addColorStop(0,'rgba(255,253,241,.9)');glow.addColorStop(1,'rgba(255,253,241,.30)');ctx.fillStyle=glow;
    ctx.beginPath();ctx.moveTo(-190,35);ctx.bezierCurveTo(-178,-8,-136,-25,-100,-17);ctx.bezierCurveTo(-82,-72,-30,-84,5,-47);ctx.bezierCurveTo(38,-91,104,-68,112,-25);ctx.bezierCurveTo(155,-33,190,-5,190,32);ctx.bezierCurveTo(145,65,-150,65,-190,35);ctx.fill();ctx.restore();
  }
  for(const [x,y,s] of [[50,430,1.1],[300,390,1],[560,445,1.15],[820,400,1],[1080,435,1.2],[1350,385,1],[1610,440,1.1],[1870,395,1],[2098,430,1.1]])cloud(x,y,s);
  const sky=new THREE.CanvasTexture(canvas);sky.colorSpace=THREE.SRGBColorSpace;sky.mapping=THREE.EquirectangularReflectionMapping;return sky;
}
scene.background = makeSky();
scene.fog = new THREE.Fog('#b7d4d3', 54, 168);
const camera = new THREE.PerspectiveCamera(68, 1, .1, 240);
camera.rotation.order = 'YXZ';
let renderer;
try {
  renderer = new THREE.WebGLRenderer({canvas, antialias: true, powerPreference: 'high-performance'});
} catch (error) {
  document.querySelector('.mission p').textContent = 'No se pudo iniciar la vista 3D. Probá abrir el juego en un navegador que admita WebGL.';
  throw error;
}
renderer.localClippingEnabled = true;
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFShadowMap;
renderer.shadowMap.autoUpdate = false;
renderer.shadowMap.needsUpdate = true;
renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.25));
renderer.outputColorSpace = THREE.SRGBColorSpace;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.2;
scene.add(new THREE.HemisphereLight(0xe1efff, 0xb69a79, 2.15));
const sun = new THREE.DirectionalLight(0xffe6c2, 2.15);
sun.castShadow = true;
sun.shadow.mapSize.set(2048, 2048);
Object.assign(sun.shadow.camera, {left:-31,right:31,top:31,bottom:-31,near:1,far:105});
sun.shadow.camera.updateProjectionMatrix();
sun.shadow.normalBias = .035;
sun.shadow.bias = -.00015;
sun.position.set(24, 37, -18);
scene.add(sun, sun.target);
const streetObstacles=[];
const buildingFootprints=[];
function obstacle(x,z,halfX,halfZ){streetObstacles.push({x,z,halfX,halfZ});}
function buildingFootprint(x,z,halfX,halfZ){buildingFootprints.push({x,z,halfX,halfZ});}
const loader = new THREE.TextureLoader();
function texture(path, repeatX = 1, repeatY = 1) {
  const t = loader.load(path); t.colorSpace = THREE.SRGBColorSpace;
  t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.set(repeatX, repeatY);
  t.anisotropy = Math.min(renderer.capabilities.getMaxAnisotropy(), 8); return t;
}
const material = (color, extra = {}) => new THREE.MeshStandardMaterial({color, roughness: .88, ...extra});
const mats = {
  grass: material('#a5c09b',{map:texture('assets/cesped-barrio-v1.png',205,200)}), sidewalk: material('#c3ad93'),
  curb: material('#dac4a9'), dark: material('#374d49'), glass: material('#7fa2a3', {metalness:.15, roughness:.26}),
  wood: material('#765743'), leaf: [material('#648046'),material('#779754'),material('#929e5f')],
  lamp: material('#4b5550'), warm: new THREE.MeshStandardMaterial({color:'#fff0bf',emissive:'#e1ae55',emissiveIntensity:.4})
};
const pavingMap = texture('assets/adoquines-v2.png', 3, 60.8);
const pave = material('#efe1c8', {map:pavingMap,bumpMap:pavingMap,bumpScale:.018});
const plasterMap = texture('assets/tienda-revoque-v1.png');
const timberMap = texture('assets/tienda-madera-v1.png');
const architecture = streetArchitecture(scene, timberMap, plasterMap);
function box(x,y,z,sx,sy,sz,mat) { const mesh=new THREE.Mesh(new THREE.BoxGeometry(sx,sy,sz),mat);mesh.position.set(x,y,z);scene.add(mesh);return mesh; }
function cylinder(x,y,z,r1,r2,height,mat) {const mesh=new THREE.Mesh(new THREE.CylinderGeometry(r1,r2,height,8),mat);mesh.position.set(x,y,z);scene.add(mesh);return mesh;}
// Una misma puerta, con bisagra a la izquierda, para sus dos representaciones.
const doorGlass=material('#a6c8c4',{transparent:true,opacity:.38,depthWrite:false,roughness:.25,side:THREE.DoubleSide});
const shopWindowGlass=material('#b8d9d3',{transparent:true,opacity:.14,depthWrite:false,roughness:.2,side:THREE.DoubleSide});
const DOOR_ANGLE=1.15;
function createShopDoor(parent){
  const hinge=new THREE.Group();hinge.position.x=-.74;parent.add(hinge);
  function part(geo,mat,x,y,z){const mesh=new THREE.Mesh(geo,mat);mesh.position.set(x,y,z);hinge.add(mesh);return mesh;}
  for(const x of [.065,1.415])part(new THREE.BoxGeometry(.13,3,.16),mats.wood,x,1.55,0);
  for(const y of [.12,3.03])part(new THREE.BoxGeometry(1.48,.16,.16),mats.wood,.74,y,0);
  part(new THREE.BoxGeometry(1.22,.83,.14),mats.wood,.74,.62,0);
  part(new THREE.BoxGeometry(1.22,1.92,.04),doorGlass,.74,1.98,0);
  for(const y of [1.01,1.96,2.49])part(new THREE.BoxGeometry(1.23,.065,.10),mats.wood,.74,y,0);
  part(new THREE.BoxGeometry(.058,1.98,.10),mats.wood,.74,2.00,0);
  for(const side of [-1,1]){
    part(new THREE.BoxGeometry(.94,.57,.036),mats.wood,.74,.608,side*.076);
    part(new THREE.SphereGeometry(.073,12,8),mats.warm,1.24,1.35,side*.115);
  }
  return hinge;
}
// Calle, veredas y bocacalle: dimensiones reales para moverse a pie.
box(0,-.27,40,1000,.5,1000,mats.grass).receiveShadow=true;
box(0,.005,40,10,.08,380,pave).receiveShadow=true;
for(const side of [-1,1]) {
  // Las veredas y cordones se interrumpen al cruzar la bocacalle.
  for(const [start,end] of [[-150,45],[55,230]]){
    box(side*6.25,.13,(start+end)/2,2.5,.25,end-start,mats.sidewalk).receiveShadow=true;
    box(side*5.05,.15,(start+end)/2,.18,.3,end-start,mats.curb).receiveShadow=true;
  }
  for(let z=-148;z<230;z+=2.4)if(z<45||z>55)box(side*6.25,.255,z,2.35,.012,.024,mats.curb).receiveShadow=true;
}
// Mismo empedrado y altura en ambas calles; el centro es la calle principal.
const crossMap=texture('assets/adoquines-v2.png',6.75,1.6);
const crossPave=material('#efe1c8',{map:crossMap,bumpMap:crossMap,bumpScale:.018});
for(const side of [-1,1])box(side*16.25,.005,50,22.5,.08,10,crossPave).receiveShadow=true;

const palette=['#e9d6b7','#d09273','#e8d8b8','#b8b391','#deba93','#bfab8e','#dfc4a5'];
const shops=[
  {side:-1,z:0,place:'equipment',name:'Tienda de equipos',file:'fachada-equipment-v2.png',color:'#7dafa0'},
  {side:1,z:12,place:'market',name:'Mercado',file:'fachada-market-v2.png',color:'#9ca78a'},
  {side:-1,z:24,place:'bakery',name:'Mi cocina',file:'fachada-bakery-v2.png',color:'#d7c3a6'},
  {side:1,z:36,place:'shop',name:'Mi puesto',file:'fachada-shop-v2.png',color:'#8ca4aa'},
  {side:-1,z:60,place:'printers',kind:'equipment',name:'Impresoras 3D',color:'#79a7a0'},
  {side:1,z:72,place:'filaments',kind:'market',name:'Filamentos',color:'#a2b5a5'},
  {side:-1,z:84,place:'workshop',kind:'bakery',name:'Mi taller 3D',color:'#b1bbc4'},
  {side:1,z:96,place:'accessories',kind:'shop',name:'Accesorios 3D',color:'#c1a591'}
];
function sign(text,side,z) {
  const c=document.createElement('canvas');c.width=1024;c.height=256;const g=c.getContext('2d');
  g.fillStyle='#1b4337';g.beginPath();g.roundRect(8,8,1008,240,35);g.fill();g.strokeStyle='#f0d5a1';g.lineWidth=7;g.stroke();
  g.strokeStyle='#efe6cf';g.lineWidth=6;
  g.beginPath();g.moveTo(107,161);g.bezierCurveTo(56,109,93,88,107,88);g.bezierCurveTo(129,88,159,110,107,161);g.stroke();
  g.beginPath();g.arc(107,113,8,0,Math.PI*2);g.stroke();
  g.fillStyle='#fff7df';g.textAlign='center';let size=85;g.font=`bold ${size}px system-ui`;while(g.measureText(text).width>810){size-=2;g.font=`bold ${size}px system-ui`;}g.fillText(text,561,157);
  const t=new THREE.CanvasTexture(c);t.colorSpace=THREE.SRGBColorSpace;
  const sign=new THREE.Sprite(new THREE.SpriteMaterial({map:t,transparent:true,depthWrite:false,fog:false}));
  sign.position.set(side*4.85,4.4,z);sign.scale.set(3.75,.94,1);sign.renderOrder=10;scene.add(sign);
}
function house(side,z,index,shop=null) {
  const firstObject=scene.children.length;
  const x=side*10.6, height=shop?7.4:6.5+(index%3)*1.15;
  buildingFootprint(x,z,3.05,4.7);
  const wall=material(shop?palette[(index+2)%palette.length]:palette[(index+Math.floor(side+1))%palette.length],{map:plasterMap,bumpMap:plasterMap,bumpScale:.013});
  const ground=shop?4.98:.26;
  const structure=box(x,(height+ground)/2,z,6.1,height-ground,9.4,wall);
  structure.castShadow=structure.receiveShadow=true;
  const face=side*7.52;
  architecture.building({side,x,z,face,height,style:index+12,shop});
  if(shop){
    const trim=material(({equipment:'#31656a',market:'#657c51',bakery:'#a36346',shop:'#467680'})[shop.kind||shop.place],{bumpMap:timberMap,bumpScale:.018});
    // Marcos, puertas y escaparates son piezas con espesor y volumen.
    // La fachada tiene aberturas reales: detrás se verá el mismo mobiliario del local.
    for(const dz of [-1.295,1.295])box(face-side*.08,2.5,z+dz,.18,5,1.11,trim);
    for(const dz of [-4.575,4.575])box(face-side*.08,2.5,z+dz,.18,5,.85,trim);
    box(face-side*.08,4.04,z,.18,1.92,1.48,trim);
    for(const dz of [-3,3]){
      box(face-side*.08,.31,z+dz,.18,.62,2.3,trim);box(face-side*.08,4.23,z+dz,.18,1.55,2.3,trim);
      box(face-side*.2,2.05,z+dz,.04,2.8,2.3,shopWindowGlass);
      for(const edge of [-1.18,1.18])box(face-side*.28,2.05,z+dz+edge,.22,2.9,.13,trim);
      for(const y of [.62,2.05,3.48])box(face-side*.28,y,z+dz,.22,.13,2.5,trim);
    }
    const doorway=new THREE.Group();doorway.position.set(face-side*.29,0,z);doorway.rotation.y=side*Math.PI/2;scene.add(doorway);
    shop.door=createShopDoor(doorway);
    architecture.shopTrim(side,face,z,trim,index+12);
    sign(shop.name,side,z);
  }else{
    // La casa que forma la esquina también tiene ventanas hacia la bocacalle.
    if(z===60)for(let level=0;level<2;level++)for(const dx of [-1.7,1.7]){
      box(x+dx,1.55+level*2.05,z-4.76,1.2,1.2,.12,mats.glass);
      box(x+dx,.9+level*2.05,z-4.8,1.4,.12,.2,mats.curb);
    }
  }
  if(shop)for(const object of scene.children.slice(firstObject))object.userData.shopPlace=shop.place;
}
for(const side of [-1,1])for(let i=-10;i<=19;i++) {
  const z=i*12; if(z===48)continue;
  const shop=shops.find(s=>s.side===side&&s.z===z);house(side,z,i+12,shop);
}
// La segunda calle tiene sus propias viviendas y veredas, no termina en un decorado plano.
for (const side of [-1,1]) {
  for(const streetSide of [-1,1]){
    box(streetSide*17.75,.13,50+side*6.25,20.5,.25,2.5,mats.sidewalk).receiveShadow=true;
    box(streetSide*17.75,.15,50+side*5.05,20.5,.3,.18,mats.curb).receiveShadow=true;
  }
  for (let x=-30;x<=30;x+=10) {
    if(Math.abs(x)<10)continue;
    // En esta esquina ya existe una casa de la calle principal: no colocar
    // una segunda construcción encima ni sobre los árboles de la vereda.
    if(side===1&&Math.abs(x)===10)continue;
    const height=6.4+(Math.abs(x)%20?1:2);
    // Las esquinas cercanas al puesto dejan libre la fachada de la calle principal.
    const nearCorner=side===-1&&Math.abs(x)===10;
    const buildingZ=nearCorner?42.65:50+side*10.6,depth=nearCorner?3.6:6.1;
    const buildingX=nearCorner?Math.sign(x)*11.3:x,width=nearCorner?7.4:9.4;
    const windowZ=nearCorner?44.45:50+side*7.5;
    buildingFootprint(buildingX,buildingZ,width/2,depth/2);
    const wall=box(buildingX,height/2,buildingZ,width,height,depth,material(palette[Math.abs(x/10)%palette.length],{map:plasterMap}));
    wall.castShadow=wall.receiveShadow=true;
    box(buildingX,height+.16,buildingZ,nearCorner?7.8:9.8,.32,nearCorner?3.8:6.5,material('#70665a'));
    for(let level=0;level<2;level++)for(const dx of [-2.7,0,2.7]){
      box(buildingX+dx,1.6+level*2.05,windowZ,1.25,1.25,.08,mats.glass);
      box(buildingX+dx,1.0+level*2.05,nearCorner?44.5:50+side*7.45,1.4,.1,.18,mats.curb);
    }
  }
}
// Copas con volumen irregular, ramas visibles y pequeñas variaciones de forma.
const foliageGeometry=new THREE.SphereGeometry(.72,20,14);
const foliageVertices=foliageGeometry.attributes.position;
for(let i=0;i<foliageVertices.count;i++){
  const x=foliageVertices.getX(i),y=foliageVertices.getY(i),z=foliageVertices.getZ(i);
  const variation=1+.065*Math.sin(x*11+y*7+z*13)+.035*Math.cos(x*17-z*9);
  foliageVertices.setXYZ(i,x*variation,y*variation,z*variation);
}
foliageGeometry.computeVertexNormals();
const leafGeometry = new THREE.IcosahedronGeometry(.20,1).scale(1,.32,.72);
const leafMaterial = material('#ffffff');
const leafTones = ['#647c3d','#78924a','#5b753b','#8da257','#4c6634'].map(color=>new THREE.Color(color));
const leafTransform = new THREE.Object3D();
const branchGeometry = new THREE.CylinderGeometry(.045,.09,1,8);
const bark = material('#76543a',{map:timberMap,bumpMap:timberMap,bumpScale:.025});
const soil = material('#807056');
function tree(x,z,variant,baseY=.26,collidable=true){
  if(!vegetationClearOfBuildings(x,z,1.2,buildingFootprints))return false;
  const height=3.25+(Math.abs(variant)%3)*.3,shift=Math.sin(variant*2.1)*.08;
  cylinder(x,baseY+.025,z,.39,.39,.05,soil).receiveShadow=true;
  if(collidable)obstacle(x,z,.35,.35);
  cylinder(x,baseY+height*.35,z,.09,.17,height*.7,bark).castShadow=true;
  function branch(dx,dz){
    const from=new THREE.Vector3(x,baseY+height*.52,z),to=new THREE.Vector3(x+dx,baseY+height*.79,z+dz),direction=to.clone().sub(from);
    const limb=new THREE.Mesh(branchGeometry,bark);limb.scale.y=direction.length();limb.castShadow=true;
    limb.position.copy(from).add(to).multiplyScalar(.5);limb.quaternion.setFromUnitVectors(new THREE.Vector3(0,1,0),direction.normalize());scene.add(limb);
  }
  branch(-.43,.05);branch(.42,-.18);branch(.08,.38);
  const clumps=[
    [0,.79,0,1,.88,.95,0],[-.46,.70,.04,.8,.72,.76,1],[.46,.72,.08,.83,.78,.7,0],
    [-.12,.67,-.44,.75,.68,.78,2],[.12,.94,0,.72,.78,.73,1],[.04,.75,.43,.72,.70,.67,2],
    [-.36,.85,-.20,.60,.63,.60,0],[.36,.85,.2,.62,.62,.60,1]
  ];
  const leaves=collidable?new THREE.InstancedMesh(leafGeometry,leafMaterial,clumps.length*36):null;
  if(leaves){leaves.position.set(x,baseY,z);leaves.receiveShadow=true;scene.add(leaves);}
  clumps.forEach(([dx,dy,dz,sx,sy,sz,color],index)=>{
    const crown=new THREE.Mesh(foliageGeometry,mats.leaf[(color+Math.abs(variant))%mats.leaf.length]);
    crown.position.set(x+dx+shift,baseY+height*dy,z+dz);crown.scale.set(sx,sy,sz);
    crown.castShadow=collidable;crown.receiveShadow=true;scene.add(crown);
    if(!leaves)return;
    for(let i=0;i<36;i++){
      const v=1-2*(i+.5)/36,a=(i+index)*2.39996+variant*.12,r=Math.sqrt(1-v*v);
      const scale=.68+.31*Math.sin(i*5.16+index*1.73)**2;
      leafTransform.position.set(dx+shift+Math.cos(a)*r*sx*.72,height*dy+v*sy*.72,dz+Math.sin(a)*r*sz*.72);
      leafTransform.rotation.set(v*.85,a,a*.29);
      leafTransform.scale.set(scale,scale,scale);
      leafTransform.updateMatrix();
      leaves.setMatrixAt(index*36+i,leafTransform.matrix);
      leaves.setColorAt(index*36+i,leafTones[(i+index+variant)%leafTones.length]);
    }
  });
  return true;
}
function lamp(x,z){
  cylinder(x,.43,z,.13,.18,.37,mats.lamp).castShadow=true;
  cylinder(x,1.96,z,.042,.069,2.80,mats.lamp).castShadow=true;
  const panes=cylinder(x,3.57,z,.18,.108,.42,mats.warm);panes.rotation.y=Math.PI/4;
  for(const dx of [-.125,.125])for(const dz of [-.125,.125]){
    const edge=box(x+dx,3.57,z+dz,.025,.46,.025,mats.lamp);
    edge.rotation.x=dz*.88;edge.rotation.z=-dx*.88;
  }
  const roof=cylinder(x,3.86,z,.048,.285,.19,mats.lamp);roof.rotation.y=Math.PI/4;roof.castShadow=true;
  cylinder(x,4.0,z,.012,.053,.16,mats.lamp);
  obstacle(x,z,.14,.14);
}
const streetTreePositions=[];
for(const side of [-1,1]) for(let z=-138;z<=222;z+=12){
  let treeZ=z+8;const nearbyShop=shops.find(s=>s.side===side&&Math.abs(s.z-treeZ)<4);
  if(nearbyShop)treeZ=nearbyShop.z-5.8;
  if(z===-6)treeZ=side<0?3.15:-.20;
  if((treeZ<44||treeZ>56)&&tree(side*6.25,treeZ,Math.abs(z)))streetTreePositions.push({side,z:treeZ});
  if(z-3<44||z-3>56)lamp(side*5.65,z-3);
}
// Macetas y bancos refuerzan la escala de calle y no obstruyen el paso.
for(const side of [-1,1])for(let z=-138;z<227;z+=24){
  if((z>=44&&z<=56)||streetTreePositions.some(t=>t.side===side&&Math.abs(t.z-z)<1.3))continue;
  architecture.bench(side,side*6.63,z);obstacle(side*6.63,z,.29,.71);
}
for(const {side,z} of shops){
  for(const dz of [2.38,3.06]){
    architecture.planter(side*6.78,z+dz,Math.round(dz+z));
    obstacle(side*6.78,z+dz,.26,.26);
  }
}

// Jardines detrás de las casas: el jugador los ve entre edificios sin que
// ocupen la vereda, los accesos o la zona transitable de la bocacalle.
function shrub(x,z,variant){
  if(!vegetationClearOfBuildings(x,z,.7,buildingFootprints))return;
  for(const [dx,dz,s] of [[0,0,.44],[-.31,.08,.31],[.31,-.07,.34]]){
    const bush=new THREE.Mesh(foliageGeometry,mats.leaf[(Math.abs(variant)+Math.round(s*10))%mats.leaf.length]);
    bush.position.set(x+dx,.16,z+dz);bush.scale.set(s,s*.75,s);bush.userData.exteriorFoliage=true;scene.add(bush);
  }
}
for(const side of [-1,1])for(let z=-132;z<=220;z+=16){
  if(z>35&&z<65)continue;
  const v=Math.abs(z),gardenX=side*(17.2+(v%3)*.8);
  shrub(gardenX,z+2,v);shrub(gardenX+side*1.2,z-2,v+1);
  if(v%4===0)tree(side*(20.5+(v%5)*.45),z+1,v,0,false);
}
for(const shop of shops){
  const gap=shop.z-6,side=shop.side;
  tree(side*19.5,gap-.65,Math.abs(gap)+31,0,false);
  tree(side*23,gap+.65,Math.abs(gap)+37,0,false);
  shrub(side*16.5,gap-.55,Math.abs(gap)+2);shrub(side*17.5,gap+.6,Math.abs(gap)+3);
}
// Una arboleda ligera al fondo evita que los huecos entre casas terminen en un plano vacío.
const grovePositions=[];
for(const side of [-1,1])for(const row of [0,1,2])for(let z=-144;z<=228;z+=8){
  const seed=Math.abs(z)+row*11+(side+1)*3;
  const x=side*(36+row*15+(seed%4)),treeZ=z+(row-1)*2;
  if(vegetationClearOfBuildings(x,treeZ,1.2,buildingFootprints))grovePositions.push({x,z:treeZ,h:3.1+(seed%5)*.24,seed});
}
const distantTrunks=new THREE.InstancedMesh(new THREE.CylinderGeometry(.07,.13,1,7),mats.wood,grovePositions.length);
const distantCrowns=new THREE.InstancedMesh(new THREE.SphereGeometry(.72,12,9),material('#ffffff'),grovePositions.length*3);
const transform=new THREE.Object3D(),groveColors=['#61885d','#739667','#577e5c'];
grovePositions.forEach((p,i)=>{
  transform.position.set(p.x,p.h*.32,p.z);transform.scale.set(1,p.h*.64,1);transform.rotation.set(0,0,0);transform.updateMatrix();distantTrunks.setMatrixAt(i,transform.matrix);
  for(let k=0;k<3;k++){
    transform.position.set(p.x+(k-1)*.39,p.h*(k===1?.78:.68),p.z+(k-1)*.18);
    transform.scale.set(k===1?1:.75,k===1?.86:.7,k===1?.95:.72);transform.updateMatrix();
    const index=i*3+k;distantCrowns.setMatrixAt(index,transform.matrix);distantCrowns.setColorAt(index,new THREE.Color(groveColors[(p.seed+k)%groveColors.length]));
  }
});
distantTrunks.instanceMatrix.needsUpdate=true;distantCrowns.instanceMatrix.needsUpdate=true;if(distantCrowns.instanceColor)distantCrowns.instanceColor.needsUpdate=true;
scene.add(distantTrunks,distantCrowns);
// Relieve y árboles lejanos cierran el horizonte sin levantar una pared verde.
const hills=[material('#72966e'),material('#83a57b'),material('#668b6c')],hillGeometry=new THREE.SphereGeometry(1,24,14);
for(const end of [-1,1])for(let i=0;i<6;i++){
  const side=i%2?1:-1,x=side*(25+Math.floor(i/2)*26),z=end<0?-145:225;
  const hill=new THREE.Mesh(hillGeometry,hills[i%hills.length]);hill.position.set(x,-5.5,z+(i%3-1)*3);hill.scale.set(22+(i%2)*5,9+(i%3),13);scene.add(hill);
  tree(x+side*3,z-end*4,45+i,0,false);
}

// Tránsito ambiental: los movimientos son decorativos y no alteran las ventas.
const shadowCanvas=document.createElement('canvas');
shadowCanvas.width=shadowCanvas.height=64;
const shadowBrush=shadowCanvas.getContext('2d');
const shadowGradient=shadowBrush.createRadialGradient(32,32,3,32,32,32);
shadowGradient.addColorStop(0,'rgba(42,32,23,.55)');
shadowGradient.addColorStop(.55,'rgba(42,32,23,.31)');
shadowGradient.addColorStop(1,'rgba(42,32,23,0)');
shadowBrush.fillStyle=shadowGradient;shadowBrush.fillRect(0,0,64,64);
const contactMaterial=new THREE.MeshBasicMaterial({map:new THREE.CanvasTexture(shadowCanvas),transparent:true,depthWrite:false,toneMapped:false});
function contactShadow(group,width,length){
  const shadow=new THREE.Mesh(new THREE.PlaneGeometry(width,length),contactMaterial);
  shadow.rotation.x=-Math.PI/2;shadow.position.y=.007;group.add(shadow);
}
const traffic=[];
function car(x, z, color, direction, style) {
  const {group,wheels}=streetCar(color,style);
  group.position.set(x,.04,z);
  group.rotation.y=direction>0?0:Math.PI;
  contactShadow(group,2.14,4.2);
  scene.add(group);
  traffic.push({group,wheels,direction,speed:3.1+style*.35});
}
car(2.23,10,'#347e77',-1,0);
car(-2.23,16,'#a34f3b',1,1);
car(2.23,74,'#ba9451',-1,2);
car(-2.23,79,'#54728a',1,3);
const pedestrians=[];
const pedestrianLooks=[
  {skin:'#b57752',hair:'#422a20',style:'sidePart',outerwear:'jacket',headWidth:1.03},
  {skin:'#d59e7b',hair:'#754631',eyes:'#45604e',style:'bob',outerwear:'satchel'},
  {skin:'#d2a177',hair:'#56392b',style:'waves',outerwear:'shirt',reverse:-1},
  {skin:'#976147',hair:'#342a23',style:'bun',outerwear:'jacket',reverse:-1},
  {skin:'#c08c6b',hair:'#61402f',style:'sidePart',outerwear:'satchel'},
  {skin:'#bb8569',hair:'#7c4e33',eyes:'#5f6741',style:'bob',outerwear:'shirt'},
  {skin:'#d7a17c',hair:'#3d302e',style:'waves',outerwear:'jacket'}
];
function pedestrian(x,z,shirt,pants,direction){
  const index=pedestrians.length;
  const person=createPerson(scene,{shirt,pants,phase:index*1.08,...pedestrianLooks[index]});
  person.group.position.set(x,.26,z);person.group.rotation.y=direction>0?0:Math.PI;
  contactShadow(person.group,.9,.78);
  pedestrians.push({...person,direction,phase:z});
}
// Carril peatonal junto al cordón: deja espacio frente a árboles, faroles y bancos.
pedestrian(-5.27,7,'#b57352','#384c57',1);
pedestrian(5.27,15,'#668579','#514340',-1);
pedestrian(-5.27,33,'#c3a35e','#445460',-1);
pedestrian(5.27,42,'#9b6855','#3c5145',1);
pedestrian(5.27,66,'#927280','#374655',1);
pedestrian(-5.27,88,'#6f8a6b','#454959',-1);
pedestrian(5.27,108,'#a45345','#505053',-1);

const streetScene=scene, interiorScenes={};let currentShop=null, streetPosition=null, doorTransition=null, streetDoorClosing=null;
let exteriorView=null;const exteriorMoving=[];let movingStaff=null;
let currentLevel=1,level2Enabled=false,printState=null,bakeryPausedAt=null;
let staffChoice=null,workerState={place:'bakery'},bakerySimTime=0,bakerySimAt=0,bakerySimRate=1,liveCycle=null,liveFeedback={};
function bakeryNow(){return bakeryPausedAt??(bakerySimTime+Math.max(0,Date.now()/1000-bakerySimAt)*bakerySimRate);}
let cityClockSample=null;
function showCityClock(){if(!cityClockSample)return;const elapsed=(performance.now()-cityClockSample.at)/1000,minutes=Math.floor(cityClockSample.minutes+elapsed*cityClockSample.speed/60),day=Math.floor(minutes/1440)+1,hour=Math.floor(minutes%1440/60),min=minutes%60;document.querySelector('#game-clock').textContent=`Día ${day} · ${String(hour).padStart(2,'0')}:${String(min).padStart(2,'0')}${cityClockSample.pending?' · sin iniciar':cityClockSample.speed===0?' ⏸':''}`;}

function prepareExterior(shop,interior){
  if(!exteriorView){
    exteriorView=new THREE.Group();
    for(const original of streetScene.children){
      if(!original.isMesh&&!original.isGroup)continue;
      // Los letreros orientados a la cámara se ocultan: de otro modo se verían a través de paredes.
      if(original.isSprite||original.userData.classmates)continue;
      const copy=original.clone(true);exteriorView.add(copy);
      const pedestrian=pedestrians.find(p=>p.group===original)||((movingStaff?.group===original)?movingStaff:null);
      const visitor=customers.find(c=>c.outside.group===original);if(visitor)visitor.exterior=copy;
      if(traffic.some(c=>c.group===original)||pedestrian){
        exteriorMoving.push({original,copy,person:pedestrian});
      }
    }
  }
  exteriorView.rotation.y=-shop.side*Math.PI/2;
  exteriorView.position.set(shop.side*shop.z,0,-13.52);
  interior.add(exteriorView);
  interior.updateMatrixWorld(true);
  const bounds=new THREE.Box3();
  for(const child of exteriorView.children){
    child.visible=child.userData.shopPlace!==shop.place;
    if(!child.visible)continue;
    if(child.isMesh){if(!child.geometry.boundingBox)child.geometry.computeBoundingBox();bounds.copy(child.geometry.boundingBox).applyMatrix4(child.matrixWorld);}
    else bounds.setFromObject(child);
    // Los edificios de la bocacalle pueden invadir el interior tras la transformación.
    // Se ocultan solo en esta vista; la vereda y el suelo siguen viéndose por la puerta.
    if(blocksInteriorView(bounds,child.userData.exteriorFoliage))child.visible=false;
  }
}
const customers=[];const seenCustomers=new Set();let firstWorldState=true;
const customerFeed=document.querySelector('#customer-feed');
const foodSigns={};
function foodSign(place){
  const canvas=document.createElement('canvas');canvas.width=1024;canvas.height=place==='bakery'?640:320;
  const texture=new THREE.CanvasTexture(canvas);texture.colorSpace=THREE.SRGBColorSpace;
  foodSigns[place]={canvas,texture};
  if(place==='bakery'){
    const inventory=new THREE.Mesh(new THREE.PlaneGeometry(1.62,1.02),new THREE.MeshBasicMaterial({map:texture}));
    inventory.position.set(3.46,2.55,-1.53);
    inventory.rotation.y=-Math.PI/2;
    return inventory;
  }
  const sprite=new THREE.Sprite(new THREE.SpriteMaterial({map:texture,depthTest:true}));
  sprite.position.set(2.5,1.95,4.55);
  sprite.scale.set(1.5,.47,1);
  return sprite;
}
const bakeryWorker={shirt:'#a47150',skin:'#bb835e',hair:'#553421',eyes:'#623822',style:'bun',apron:true,phase:2.4};
const clerkLooks={
  equipment:{shirt:'#47786e',skin:'#d19a74',hair:'#603a27',eyes:'#69442d',style:'bob',apron:true,phase:.3},
  market:{shirt:'#77844b',skin:'#a86d4b',hair:'#342720',eyes:'#49312a',style:'waves',apron:true,headWidth:1.05,phase:1.7},
  bakery:bakeryWorker,
  shop:bakeryWorker,
  printers:{shirt:'#3a7070',skin:'#cc9479',hair:'#41322c',eyes:'#59634b',style:'sidePart',apron:true,reverse:-1,phase:2.1},
  filaments:{shirt:'#68877b',skin:'#c28765',hair:'#623727',eyes:'#65422c',style:'bun',apron:true,phase:3.6},
  workshop:{shirt:'#526b83',skin:'#986346',hair:'#352849',eyes:'#4e3328',style:'bob',apron:true,reverse:-1,phase:4.1},
  accessories:{shirt:'#98664c',skin:'#d5a183',hair:'#815136',eyes:'#51634b',style:'waves',apron:true,phase:5.2}
};
function makeInterior(shop){
  const kind=shop.kind||shop.place,isPrintShop=!!shop.kind,isKitchen=shop.place==='bakery';
  scene=new THREE.Scene();scene.background=streetScene.background.clone();
  const fittings=interiorFittings({place:shop.place,scene,box,cylinder,wood:timberMap,plaster:plasterMap});
  const {shelf,darkwood,paint:trim}=fittings;
  fittings.room();
  const structureEnd=scene.children.length;
  // Fachada interior: abertura central, ventanas reales y marcos con volumen.
  const openingGlass=material('#c4e5dc',{transparent:true,opacity:.16,depthWrite:false,side:THREE.DoubleSide,roughness:.15});
  for(const side of [-1,1]){
    box(side*3,.31,-6,2.3,.62,.2,trim);box(side*3,4.23,-6,2.3,1.55,.2,trim);
    box(side*1.295,2.5,-6,1.11,5,.2,trim);box(side*4.575,2.5,-6,.85,5,.2,trim);
    for(const y of [.62,2.05,3.48])box(side*3,y,-5.91,2.5,.13,.18,darkwood);
    for(const dx of [-.40,.40])box(side*3+dx,2.05,-5.90,.055,2.8,.1,trim);
    box(side*3,2.05,-5.96,2.3,2.8,.04,openingGlass);
  }
  box(0,4.04,-6,1.48,1.92,.2,trim);
  const doorway=new THREE.Group();doorway.position.set(0,0,-6);scene.add(doorway);shop.interiorDoor=createShopDoor(doorway);
  const contentsStart=scene.children.length;
  if(isKitchen)kitchenFixtures({scene,box,cylinder,wood:timberMap,plaster:plasterMap});
  else{
    fittings.counter();
    fittings.runner();
    fittings.decoration();
  }
  fittings.lights();
  const packageMaterials={harina:material('#eee1c4'),azucar:material('#dce8d6'),manteca:material('#e6ba68'),cookie:material('#b87546'),metal:material('#a7b5b1',{metalness:.45,roughness:.35}),paper:material('#f3e6cd'),dark:material('#4e4031'),biscuit:material('#d5a05d')};
  const labels={};
  function labelTexture(text){if(labels[text])return labels[text];const c=document.createElement('canvas');c.width=256;c.height=128;const g=c.getContext('2d');g.fillStyle='#fbf2d7';g.fillRect(0,0,256,128);g.strokeStyle='#bb9a66';g.lineWidth=5;g.strokeRect(5,5,246,118);g.fillStyle='#2d4c38';g.font='bold 27px system-ui';g.textAlign='center';const lines=text.split('|');g.fillText(lines[0],128,lines.length>1?53:78);if(lines[1]){g.font='20px system-ui';g.fillText(lines[1],128,91);}const t=new THREE.CanvasTexture(c);t.colorSpace=THREE.SRGBColorSpace;labels[text]=t;return t;}
  fittings.plaque(isPrintShop?({printers:['IMPRESORAS 3D','A1 mini · A1 · A2L','Compará el volumen'],filaments:['FILAMENTOS','PLA · PETG · colores','Elegí tu material'],workshop:['MI TALLER 3D','Diseñá · imprimí · aprendé','Costos y mantenimiento'],accessories:['ACCESORIOS 3D','Argollas · imanes · AMS','Prepará tu producto']})[shop.place]:({equipment:['EQUIPOS','Hornos · batidoras','Todo para tu cocina'],market:['ALMACÉN','Harina · azúcar · manteca','Ingredientes para elegir'],bakery:['MI COCINA','Pesá · mezclá · horneá','Prepará tu próxima tanda'],shop:['GALLETITAS','Hechas en casa','Elegí tu precio']})[kind]);
  function packageOnShelf(sx,y,z,text,mat){
    const isButter=text.startsWith('MANTECA'),isCookie=text.startsWith('GALLETITAS');
    if(isButter){
      box(sx*3.88,y+.15,z,.32,.28,.43,mat);box(sx*3.86,y+.29,z,.31,.02,.41,packageMaterials.paper);
    }else if(isCookie){
      box(sx*3.88,y+.23,z,.31,.43,.43,mat);box(sx*3.87,y+.46,z,.32,.025,.44,packageMaterials.paper);
      for(let k=-1;k<=1;k++){const cookie=cylinder(sx*3.69,y+.19,z+k*.11,.052,.052,.018,packageMaterials.biscuit);cookie.rotation.z=Math.PI/2;}
    }else{
      const profile=[[.12,0],[.19,.045],[.185,.32],[.15,.39],[.16,.44],[.09,.46]].map(([radius,height])=>new THREE.Vector2(radius,height));
      const bag=new THREE.Mesh(new THREE.LatheGeometry(profile,14),mat);bag.position.set(sx*3.88,y+.005,z);bag.scale.z=1.22;scene.add(bag);
      const seam=box(sx*3.88,y+.465,z,.22,.025,.31,packageMaterials.paper);seam.rotation.z=.03;
    }
    const face=new THREE.Mesh(new THREE.PlaneGeometry(.30,.15),new THREE.MeshBasicMaterial({map:labelTexture(text)}));
    face.position.set(sx*3.68,y+(isButter?.15:.32),z);face.rotation.y=sx<0?Math.PI/2:-Math.PI/2;scene.add(face);
  }
  // Los muebles son permanentes; cada paquete se crea oculto hasta recibir el inventario real.
  const foodStock=(!isPrintShop&&['shop','bakery'].includes(kind))?new THREE.Group():null;
  if(foodStock){foodStock.name=kind==='shop'?'shop-food-inventory':'kitchen-food-inventory';scene.add(foodStock);foodStock.add(foodSign(kind));}
  function addStockPacket(x,y,z,index){
    const group=new THREE.Group();group.position.set(x,y,z);group.userData.stockIndex=index;group.visible=false;
    const body=new THREE.Mesh(new THREE.BoxGeometry(.29,.42,.33),packageMaterials.cookie);body.position.y=.22;group.add(body);
    const top=new THREE.Mesh(new THREE.BoxGeometry(.30,.025,.34),packageMaterials.paper);top.position.y=.44;group.add(top);
    const face=new THREE.Mesh(new THREE.PlaneGeometry(.24,.13),new THREE.MeshBasicMaterial({map:labelTexture('GALLETITAS|CASERAS'),side:THREE.DoubleSide}));face.position.set(0,.24,-.171);group.add(face);foodStock.add(group);
  }
  function addIngredientPacket(sx,y,z,index,id,text,mat){
    const start=scene.children.length;packageOnShelf(sx,y+.055,z,text,mat);
    const group=new THREE.Group();group.userData.ingredient=id;group.userData.stockIndex=index;group.visible=false;
    for(const object of scene.children.slice(start))group.add(object);foodStock.add(group);
  }
  const {oven:littleOven,mixer,bowl:bowlOnShelf,trays}=isPrintShop?{}:kitchenDisplay(scene);
  if(!isPrintShop){
  // Expositores de los comercios junto a las vidrieras.
  if(!isKitchen)for(const sx of [-1,1]){
    const x=sx*3,z=-4.75;fittings.displayPedestal(x);
    if(kind==='equipment'){
      if(sx<0)littleOven(x,1.06,z,Math.PI);else mixer(x,1.06,z,Math.PI);
    }else if(kind==='market'){
      for(let k=-2;k<=2;k++){const jar=new THREE.Mesh(new THREE.CylinderGeometry(.13,.13,.42,16),[packageMaterials.harina,packageMaterials.azucar,packageMaterials.manteca][(k+2)%3]);jar.position.set(x+k*.28,1.3,z);scene.add(jar);}
    }else{
      const jar=new THREE.Mesh(new THREE.CylinderGeometry(.23,.22,.55,18),shopWindowGlass);jar.position.set(x,1.4,z);scene.add(jar);box(x,1.7,z,.48,.055,.48,darkwood);
    }
  }
  if(!isKitchen)for(const sx of [-1,1]){
    fittings.sideShelves(sx);
    for(let row=0;row<4;row++){
      const y=.65+row*.85;
      for(let z=-2.6;z<5.6;z+=.9){
        const item=Math.abs(Math.round((z+2.6)/.9))%3, selected=Math.round((z+2.6)/.9)%2===1;
        if(kind==='equipment'){
          if(item===0)littleOven(sx*3.9,y+.08,z,sx<0?Math.PI/2:-Math.PI/2);
          else if(item===1)mixer(sx*3.9,y+.08,z,sx<0?Math.PI/2:-Math.PI/2);
          else bowlOnShelf(sx*3.9,y+.08,z);
        }
        else if(kind==='market'){const types=[['HARINA','harina'],['AZÚCAR','azucar'],['MANTECA','manteca']];packageOnShelf(sx,y+.055,z,types[item][0]+'|'+(selected?'SELECCIONADA':'BÁSICA'),packageMaterials[types[item][1]]);}
      }
    }
  }
  if(kind==='equipment'){
    for(const x of [-2.29,2.29])littleOven(x,.28,7.16,Math.PI,true);
    trays(1.07,.42,7.12);
  }else if(isKitchen){
    for(const ovenType of ['basic','efficient']){
      const start=scene.children.length;
      littleOven(kitchenBaking.x,kitchenBaking.surface,kitchenBaking.z,Math.PI,ovenType==='efficient');
      const group=new THREE.Group();group.name='kitchen-oven-'+ovenType;group.visible=false;
      for(const object of scene.children.slice(start))group.add(object);
      scene.add(group);
    }
  }else{
    for(const x of [-2,2]){
      box(x,2.55,7.73,2.60,1.62,.15,trim);
      for(const y of [1.88,2.6,3.28])box(x,y,7.47,2.72,.095,.55,shelf);
      if(kind==='market')for(let row=0;row<2;row++)for(let k=-2;k<=2;k++){
        const xPack=x+k*.43,y=2.15+row*.72;
        box(xPack,y,7.53,.31,.43,.31,[packageMaterials.harina,packageMaterials.azucar,packageMaterials.manteca][(k+2+row)%3]);
        box(xPack,y+.218,7.53,.34,.04,.34,packageMaterials.paper);
      }
    }
  }
  if(kind==='shop'){
    let index=0;
    for(const sx of [-1,1])for(const dx of [-.54,-.18,.18,.54])addStockPacket(sx*3+dx,1.05,-4.75,index++);
    for(const sx of [-1,1])for(let row=0;row<4;row++)for(let k=0;k<10;k++)addStockPacket(sx*3.88,.70+row*.85,-2.6+k*.9,index++);
    for(let k=-4;k<=4;k++)addStockPacket(k*.24,1.28,4.78,index++);
  }else if(kind==='bakery'){
    const items=[['harina_basica','HARINA|BÁSICA','harina'],['harina_selecta','HARINA|SELECCIONADA','harina'],['azucar_basica','AZÚCAR|BÁSICA','azucar'],['azucar_selecta','AZÚCAR|SELECCIONADA','azucar'],['manteca_basica','MANTECA|BÁSICA','manteca'],['manteca_selecta','MANTECA|SELECCIONADA','manteca'],['Ingredientes','INGREDIENTES|ANTERIORES','harina']];
    items.forEach(([id,text,mat],row)=>{const side=row<4?-1:1;for(let k=0;k<10;k++)addIngredientPacket(side,.55+(row%4)*.54,-2.79+k*.64,k,id,text,packageMaterials[mat]);});
  }
  // Cada mostrador exhibe herramientas o productos de su propia actividad.
  if(kind==='equipment'){
    mixer(-1.85,1.23,4.72,Math.PI);littleOven(1.94,1.23,4.74,Math.PI);
  }else if(kind==='market'){
    for(let i=0;i<5;i++){
      const x=-2.15+i*.38,mat=[packageMaterials.harina,packageMaterials.azucar,packageMaterials.manteca][i%3];
      box(x,1.42,4.82,.29,.44,.28,mat);box(x,1.66,4.82,.29,.025,.28,packageMaterials.paper);
      const label=new THREE.Mesh(new THREE.PlaneGeometry(.23,.11),new THREE.MeshBasicMaterial({map:labelTexture(['HARINA','AZÚCAR','MANTECA'][i%3])}));label.position.set(x,1.43,4.67);label.rotation.y=Math.PI;scene.add(label);
    }
    for(const x of [1.55,2.35]){box(x,1.31,4.8,.65,.2,.45,darkwood);for(let k=-1;k<=1;k++)box(x+k*.18,1.45,4.8,.14,.17,.17,packageMaterials.manteca);}
  }else if(isKitchen){
    const {x,z,surface:y}=kitchenIsland;
    function ownedEquipment(id,draw){
      const start=scene.children.length;
      draw();
      const group=new THREE.Group();group.name='kitchen-equipment-'+id;group.visible=false;
      for(const object of scene.children.slice(start))group.add(object);
      scene.add(group);
    }
    ownedEquipment('tray',()=>{
      box(x-.36,y+.04,z+.83,.72,.055,.53,packageMaterials.metal);
      for(const edge of [-.26,.26])box(x-.36,y+.072,z+.83+edge,.73,.06,.026,packageMaterials.metal);
      for(const edge of [-.35,.35])box(x-.36+edge,y+.072,z+.83,.026,.06,.53,packageMaterials.metal);
    });
    ownedEquipment('bowl',()=>bowlOnShelf(x-.52,y+.03,z-.62));
    ownedEquipment('mixer',()=>mixer(x+.42,y+.02,z+.82,Math.PI));
    ownedEquipment('scale',()=>{
      box(x+.37,y+.071,z-.83,.5,.12,.39,packageMaterials.metal);
      box(x+.37,y+.147,z-.83,.29,.03,.25,packageMaterials.paper);
      box(x+.37,y+.077,z-1.03,.14,.032,.012,mats.dark);
    });
    ownedEquipment('spatula',()=>{
      const handle=box(x-.38,y+.048,z+.03,.045,.041,.30,darkwood);handle.rotation.y=.34;
      box(x-.44,y+.047,z-.13,.14,.038,.125,packageMaterials.metal);
    });
    ownedEquipment('whisk',()=>{
      box(x+.39,y+.043,z+.10,.035,.04,.25,darkwood);
      for(const rotation of [-.45,.45]){
        const whisk=new THREE.Mesh(new THREE.TorusGeometry(.10,.009,6,18),packageMaterials.metal);
        whisk.rotation.set(Math.PI/2,rotation,0);whisk.scale.set(.65,1,1);
        whisk.position.set(x+.39,y+.068,z-.09);scene.add(whisk);
      }
    });
    ownedEquipment('mitts',()=>{
      for(const dx of [-.45,-.18])box(x+dx,y+.045,z+1.48,.22,.065,.26,packageMaterials.cookie);
    });
    ownedEquipment('pot',()=>{
      const pot=new THREE.Mesh(new THREE.CylinderGeometry(.205,.176,.202,18,1,true),packageMaterials.metal.clone());
      pot.material.side=THREE.DoubleSide;pot.position.set(x+.46,y+.112,z+1.37);scene.add(pot);
      cylinder(x+.46,y+.023,z+1.37,.181,.181,.029,packageMaterials.metal);
      for(const dx of [-.22,.22])box(x+.46+dx,y+.146,z+1.37,.10,.05,.12,mats.dark);
    });
  }else{
    box(0,1.23,4.78,2.5,.1,.7,darkwood);
    box(0,1.56,4.78,2.4,.55,.6,shopWindowGlass);box(0,1.85,4.78,2.5,.08,.68,darkwood);
  }
  }else{
    // Bobinas y máquinas con volumen real para los nuevos locales del barrio.
    const ink=['#bd5955','#e9dcbe','#568bb4','#4eaa89','#dcb657','#536773'].map(c=>material(c,{roughness:.64}));
    const frameMat=material('#343f40',{metalness:.35,roughness:.45}),rail=material('#b5c3bd',{metalness:.5,roughness:.3});
    const filamentBody=new THREE.CylinderGeometry(.235,.235,.26,24).rotateX(Math.PI/2);
    const spoolRim=new THREE.TorusGeometry(.257,.025,8,24);
    const spoolCore=new THREE.MeshStandardMaterial({color:'#af8c61',side:THREE.DoubleSide,roughness:.82});
    const spoolFace=new THREE.RingGeometry(.078,.165,24);
    function spool(x,y,z,color,angle=0){
      const g=new THREE.Group();g.position.set(x,y,z);g.rotation.y=angle;scene.add(g);
      g.add(new THREE.Mesh(filamentBody,color));
      for(const dz of [-.13,.13]){
        const rim=new THREE.Mesh(spoolRim,frameMat);rim.position.z=dz;g.add(rim);
        const hub=new THREE.Mesh(spoolFace,spoolCore);hub.position.z=dz*1.01;g.add(hub);
      }
    }
    function accessoryDisplay(x,y,z,variant=0,scale=1){
      const g=new THREE.Group();g.position.set(x,y,z);g.scale.setScalar(scale);scene.add(g);
      const brass=material('#d7b86d',{metalness:.75,roughness:.28}),silver=material('#c8d2ce',{metalness:.75,roughness:.25});
      const makeRing=(radius,tube,mat,px=0,py=0)=>{const ring=new THREE.Mesh(new THREE.TorusGeometry(radius,tube,10,28),mat);ring.position.set(px,py,0);g.add(ring);};
      if(variant%4===0){makeRing(.16,.025,silver);makeRing(.055,.014,silver,.16,-.12);}
      else if(variant%4===1){const magnet=new THREE.Mesh(new THREE.CylinderGeometry(.15,.15,.055,24),silver);magnet.rotation.x=Math.PI/2;g.add(magnet);const center=new THREE.Mesh(new THREE.CircleGeometry(.10,24),material('#8a9da0',{metalness:.45}));center.position.z=.031;g.add(center);}
      else if(variant%4===2){const clip=new THREE.Mesh(new THREE.TorusGeometry(.13,.022,10,28),brass);clip.scale.set(.68,1.3,1);g.add(clip);const gate=new THREE.Mesh(new THREE.BoxGeometry(.025,.22,.025),silver);gate.position.set(.082,0,0);g.add(gate);}
      else{for(let i=0;i<3;i++)makeRing(.055,.013,silver,0,i*.1-.1);makeRing(.1,.02,brass,0,.23);}
      return g;
    }
    function printer3d(x,y,z,scale=1){
      const g=new THREE.Group();g.position.set(x,y,z);g.scale.setScalar(scale);scene.add(g);
      function part(w,h,d,x,y,z,mat){const m=new THREE.Mesh(new THREE.BoxGeometry(w,h,d),mat);m.position.set(x,y,z);g.add(m);}
      part(1.25,.16,1.15,0,.09,0,frameMat);part(1.08,.055,.85,0,.2,0,rail);
      part(.1,1.5,.1,-.55,.9,-.42,frameMat);part(.1,1.5,.1,.55,.9,-.42,frameMat);part(1.2,.1,.1,0,1.6,-.42,frameMat);
      part(1.1,.07,.08,0,1.15,-.4,rail);part(.25,.3,.22,.12,1.02,-.35,frameMat);g.children[g.children.length-1].name='print-head';
      part(.28,.18,.09,.48,.34,.58,mats.dark);part(.21,.12,.02,.48,.34,.64,mats.glass);
      const piece=new THREE.Mesh(new THREE.CylinderGeometry(.13,.19,.25,20),ink[2]);piece.position.set(0,.35,0);piece.name='printed-piece';g.add(piece);g.name='demo-3d-printer';
    }
    for(const side of [-1,1]){
      fittings.sideShelves(side);
      for(let row=0;row<4;row++){const y=.65+row*.85;
        for(let z=-2.6;z<5.6;z+=(shop.place==='printers'?2.1:1.05)){
          if(shop.place==='filaments')spool(side*3.9,y+.35,z,ink[Math.abs(Math.round(z*2+y))%ink.length],-side*Math.PI*.41);
          else if(shop.place==='printers')printer3d(side*3.85,y+.08,z,[.34,.41,.48][Math.abs(Math.round((z+2.6)/2.1))%3]);
          else if(shop.place==='accessories')accessoryDisplay(side*3.8,y+.34,z,Math.abs(Math.round(z+y))%4);
          else if(shop.place!=='workshop')spool(side*3.85,y+.38,z,ink[Math.abs(Math.round(z))%ink.length]);
        }
      }
    }
    for(const sx of [-1,1]){fittings.displayPedestal(sx*3);
      if(shop.place==='printers')printer3d(sx*3,1.06,-4.75,.65);else if(shop.place==='accessories')for(let k=-1;k<=1;k++)accessoryDisplay(sx*3+k*.38,1.36,-4.75,k+2,.8);else if(shop.place!=='workshop')for(let k=-1;k<=1;k++)spool(sx*3+k*.38,1.36,-4.75,ink[(k+2)%ink.length]);}
    if(shop.place==='workshop'){
      printer3d(-1.8,1.2,4.75,1);scene.children[scene.children.length-1].name='active-3d-printer';scene.children[scene.children.length-1].visible=false;
      const inventory=new THREE.Group();inventory.name='workshop-inventory';scene.add(inventory);
      const display=new THREE.Group();display.position.set(1.97,2.26,7.74);scene.add(display);
      const frame=new THREE.Mesh(new THREE.BoxGeometry(1.44,1.18,.09),darkwood);display.add(frame);
      const inset=new THREE.Mesh(new THREE.BoxGeometry(1.32,1.06,.02),frameMat);inset.position.z=-.05;display.add(inset);
      const preview=new THREE.Sprite(new THREE.SpriteMaterial({color:'#ffffff'}));preview.name='maker-product-preview';preview.position.set(0,0,-.075);preview.scale.set(1.01,1.01,1);preview.visible=false;display.add(preview);
    }
    else if(shop.place==='printers'){printer3d(-1.6,1.2,4.75,.8);printer3d(1.6,1.2,4.75,.8);}
    else if(shop.place==='accessories')for(const [i,x] of [-2.3,-1.7,1.7,2.3].entries())accessoryDisplay(x,1.49,4.8,i,1.05);
    else for(const [i,x] of [-2.3,-1.7,1.7,2.3].entries())spool(x,1.52,4.8,ink[i]);
  }
  // Cada comercio tiene quien atiende detrás del mostrador.
  const clerk=createPerson(scene,clerkLooks[shop.place]);shop.clerk=clerk;
  clerk.group.name='staff-clerk:'+shop.place;
  const [clerkX,clerkZ]=isKitchen?kitchenStaffRoute[0]:[0,6];
  clerk.group.position.set(clerkX,0,clerkZ);clerk.group.rotation.y=Math.PI;
  if(shop.place==='equipment')clerk.group.scale.setScalar(1.07);
  if(!isKitchen){
    box(-2.7,1.22,4.8,.55,.08,.36,material('#ded6c5'));
    box(-2.7,1.48,4.95,.5,.42,.08,mats.dark);
    const screen=box(-2.7,1.48,4.89,.41,.3,.015,mats.glass);screen.rotation.y=.06;
    box(-2.7,1.2,4.55,.5,.05,.22,darkwood);
  }
  const built=scene;built.userData.structureEnd=structureEnd;built.userData.contentsStart=contentsStart;scene=streetScene;return built;
}
// La vista desde la calle reutiliza los modelos del interior, ajustados al tamaño del edificio.
for(const shop of shops){
  const interior=makeInterior(shop);interiorScenes[shop.place]=interior;
  const view=new THREE.Group();view.position.set(shop.side*(7.52+6*.43),0,shop.z);view.rotation.y=shop.side*Math.PI/2;view.scale.set(.94,1,.43);
  for(let i=0;i<interior.children.length;i++){
    const object=interior.children[i];
    if((i<interior.userData.structureEnd||i>=interior.userData.contentsStart)&&(object.isMesh||object.isGroup)){
      const copy=object.clone(true);copy.traverse(part=>{part.castShadow=false;});view.add(copy);
    }
  }
  view.userData.shopPlace=shop.place;shop.view=view;streetScene.add(view);
}
// Una sola persona visible durante el recorrido entre los dos locales.
movingStaff=createPerson(streetScene,bakeryWorker);movingStaff.group.visible=false;
const classmates=createClassmates({streetScene,interiorScenes,shops});let shopQueue=null,queueView=0;
const surveyCanvas=document.createElement('canvas');surveyCanvas.width=1024;surveyCanvas.height=640;
const surveyContext=surveyCanvas.getContext('2d'),surveyTexture=new THREE.CanvasTexture(surveyCanvas);surveyTexture.colorSpace=THREE.SRGBColorSpace;
function surveyBoard(target,x,y,z,width,height){
  const sprite=new THREE.Sprite(new THREE.SpriteMaterial({map:surveyTexture,transparent:true,depthTest:true}));sprite.position.set(x,y,z);sprite.scale.set(width,height,1);target.add(sprite);return sprite;
}
// Cartel paralelo a la fachada y completamente delante de ella.
const streetSurvey=new THREE.Mesh(new THREE.PlaneGeometry(2.25,1.41),new THREE.MeshBasicMaterial({map:surveyTexture,transparent:true,side:THREE.DoubleSide,depthWrite:false}));
streetSurvey.position.set(7.05,2.05,37.8);streetSurvey.rotation.y=-Math.PI/2;streetScene.add(streetSurvey);
const interiorSurvey=surveyBoard(interiorScenes.shop,2.38,1.85,-4.1,1.9,1.2);
function updateSurveyBoard(){
  const ctx=surveyContext;ctx.clearRect(0,0,1024,640);ctx.fillStyle='#f9f3df';ctx.beginPath();ctx.roundRect(10,10,1004,620,42);ctx.fill();
  ctx.lineWidth=16;ctx.strokeStyle='#c9a563';ctx.stroke();ctx.fillStyle='#164f42';ctx.beginPath();ctx.roundRect(25,25,974,120,[28,28,0,0]);ctx.fill();
  ctx.fillStyle='#fff8e8';ctx.font='bold 49px system-ui';ctx.fillText('¿QUÉ TE PARECIÓ?',60,105);
  ctx.font='50px system-ui';ctx.fillText('🙂',570,105);ctx.fillText('😐',715,105);ctx.fillText('🙁',860,105);
  const rows=[['Atención','attention'],['Producto','product'],['Precio','price']];
  rows.forEach(([label,key],index)=>{
    const y=245+index*140;ctx.fillStyle=index%2?'#e9eee0':'#f9f3df';ctx.fillRect(30,y-85,964,128);
    ctx.fillStyle='#284c3d';ctx.font='bold 53px system-ui';ctx.fillText(label,65,y-13);
    const votes=['happy','neutral','sad'].map(v=>Math.max(0,(liveFeedback[key]?.[v]||0)-customers.filter(c=>!c.votedTopics?.[key]&&c.event.rating?.[key]===v).length));
    const total=votes.reduce((a,b)=>a+b,0);ctx.font='33px system-ui';ctx.fillText(total?`${Math.round(100*votes[0]/total)}% conformidad`:'Sin opiniones',68,y+27);
    ctx.font='bold 62px system-ui';['happy','neutral','sad'].forEach((vote,i)=>{const pending=customers.filter(c=>!c.votedTopics?.[key]&&c.event.rating?.[key]===vote).length;ctx.fillText(String(Math.max(0,(liveFeedback[key]?.[vote]||0)-pending)),590+i*145,y);});
  });surveyTexture.needsUpdate=true;
}
updateSurveyBoard();
// Panorama de cielo compartido por la calle y los interiores; conserva el cielo
// procedural anterior si el archivo no llega a cargarse.
const skyTexture=loader.load('assets/cielo-barrio-v2.png',()=>{
  streetScene.background=skyTexture;
  for(const interior of Object.values(interiorScenes))interior.background=skyTexture;
});
skyTexture.colorSpace=THREE.SRGBColorSpace;skyTexture.mapping=THREE.EquirectangularReflectionMapping;
function enterLocal(shop){
  keys.clear();streetPosition={...position,x:shop.side*4.5};currentShop=shop;
  if(!interiorScenes[shop.place])interiorScenes[shop.place]=makeInterior(shop);
  scene=interiorScenes[shop.place];renderer.shadowMap.needsUpdate=true;prepareExterior(shop,scene);updateStaff();Object.assign(position,{x:0,z:-3.8,yaw:0,pitch:0});
  shop.interiorDoor.rotation.y=DOOR_ANGLE;shop.door.rotation.y=0;
  document.body.classList.add('in-local');document.querySelector('#exit-interior').hidden=false;
  document.querySelector('.mission h1').textContent=shop.name;
  const destination=shop.place==='bakery'?'la mesa de preparación para cocinar':'el mostrador para elegir';
  document.querySelector('.mission p').textContent='Caminá hasta '+destination+'. Para salir, volvé por la puerta o usá el botón «Salir a la calle».';
}
function exitLocal(){
  const shop=currentShop;keys.clear();if(exteriorView)exteriorView.removeFromParent();scene=streetScene;renderer.shadowMap.needsUpdate=true;Object.assign(position,streetPosition,{yaw:-shop.side*Math.PI/2});
  shop.door.rotation.y=DOOR_ANGLE;streetDoorClosing={shop,elapsed:0};currentShop=null;
  customerFeed.hidden=true;
  document.body.classList.remove('in-local');document.querySelector('#exit-interior').hidden=true;
  document.querySelector('.mission h1').textContent='¡Bienvenido al barrio!';
  document.querySelector('.mission p').textContent='Caminá por la ciudad y acercate a las puertas para visitar los negocios.';
  refresh();
}
function beginExit(){
  if(!currentShop||doorTransition)return;
  shopQueue?.leave();
  keys.clear();doorTransition={shop:currentShop,direction:'exit',elapsed:0};
}
const keys=new Set(), position={x:0,z:-9.5,yaw:0,pitch:0};let near=null, last=performance.now(),dragging=false,lastX=0,lastY=0;
let firstMovement=true;
function setHelp(show){document.body.classList.toggle('hud-hidden',!show);helpButton.setAttribute('aria-expanded',String(show));helpButton.setAttribute('aria-label',show?'Ocultar ayuda y lugares':'Mostrar ayuda y lugares');helpButton.title=show?'Ocultar ayuda y lugares (H)':'Mostrar ayuda y lugares (H)';}
setHelp(false);
function onFirstMovement(){if(firstMovement){firstMovement=false;setHelp(false);}}
helpButton.addEventListener('click',()=>setHelp(document.body.classList.contains('hud-hidden')));
function blocked(x,z){
  if(streetObstacles.some(o=>overlaps(x,z,.28,o)))return true;
  if(traffic.some(c=>overlaps(x,z,.28,{x:c.group.position.x,z:c.group.position.z,halfX:.92,halfZ:1.8})))return true;
  return pedestrians.some(p=>overlaps(x,z,.28,{x:p.group.position.x,z:p.group.position.z,halfX:.28,halfZ:.25}));
}
// Los resultados se calculan en el servidor; cada figura representa una llegada real.
const customerLooks=[
  {shirt:'#bc805a',pants:'#465d62',skin:'#bf8a68',hair:'#49342b',style:'sidePart',outerwear:'jacket',phase:3},
  {shirt:'#668586',pants:'#746154',skin:'#d39d7f',hair:'#77442c',eyes:'#667443',style:'bob',outerwear:'satchel',phase:6},
  {shirt:'#ad965f',pants:'#44494d',skin:'#946647',hair:'#3a2926',style:'waves',outerwear:'shirt',phase:2},
  {shirt:'#896e87',pants:'#6b6057',skin:'#b97f65',hair:'#563c29',style:'bun',outerwear:'jacket',phase:7}
];
function spawnCustomer(event){
  const shop=shops.find(s=>s.place==='shop');
  const look=customerLooks[customers.length%customerLooks.length];
  const outside=createPerson(streetScene,look);outside.group.position.set(5.15,.26,shop.z-4.5);outside.group.userData.customer=true;
  const inside=createPerson(interiorScenes.shop,look);inside.group.visible=false;
  const view=inside.group.clone(true);shop.view.add(view);
  let exterior=null;if(exteriorView){exterior=outside.group.clone(true);exteriorView.add(exterior);}
  customers.push({event,outside,inside,view,exterior,phase:'approach',wait:0,votedTopics:{}});
}
function walkToward(person,x,z,speed,dt){
  const p=person.group.position,dx=x-p.x,dz=z-p.z,distance=Math.hypot(dx,dz);
  if(distance<.025)return true;
  const step=Math.min(distance,speed*dt),nx=p.x+dx/distance*step,nz=p.z+dz/distance*step;
  const isInside=person.group.parent===interiorScenes.shop;
  if(((isInside&&currentShop?.place==='shop')||(!isInside&&!currentShop))&&Math.hypot(nx-position.x,nz-position.z)<.6)return false;
  if(customers.some(c=>{const other=isInside?c.inside:c.outside;return other!==person&&other.group.visible&&Math.hypot(nx-other.group.position.x,nz-other.group.position.z)<.5;}))return false;
  p.x=nx;p.z=nz;person.group.rotation.y=Math.atan2(dx,dz);
  posePerson(person,performance.now()/1000,1);
  return distance<=speed*dt+.025;
}
function updateCustomers(dt){
  if(bakeryPausedAt!==null||bakerySimRate===0)return;
  const shop=shops.find(s=>s.place==='shop');
  for(let i=customers.length-1;i>=0;i--){
    const c=customers[i],p=c.inside.group.position;
    if(c.phase==='approach'&&walkToward(c.outside,5.15,shop.z,4,dt))c.phase='outside-door';
    else if(c.phase==='outside-door'&&walkToward(c.outside,7.4,shop.z,4,dt)){
      c.outside.group.visible=false;c.inside.group.visible=true;p.set(-.35,0,-5.8);c.phase='enter';
    }else if(c.phase==='enter'&&walkToward(c.inside,-.35,2.4,4,dt)){c.phase='counter';c.wait=1;}
    else if(c.phase==='counter'){
      posePerson(c.inside,performance.now()/1000);
      c.wait-=dt;if(c.wait<=0 && c.event.reason!=='pending'){
        if(c.event.reason==='sold'){for(const group of [c.inside.group,c.outside.group,c.view,c.exterior].filter(Boolean)){const bag=new THREE.Mesh(new THREE.BoxGeometry(.27,.32,.18),material('#d6b17f'));bag.position.set(.38,.73,.12);group.add(bag);}}
        c.phase='survey';
      }
    }else if(c.phase==='survey'&&walkToward(c.inside,2.15,-4.15,1.9,dt)){c.phase='vote';c.wait=1.6;}
    else if(c.phase==='vote'){
      posePerson(c.inside,performance.now()/1000);
      c.wait-=dt;c.inside.armR.rotation.x=-.7-Math.max(0,Math.sin((1.6-c.wait)*Math.PI*3/1.6))*.55;
      const step=Math.min(2,Math.max(0,Math.floor((1.6-c.wait)*3/1.6))),topic=['attention','product','price'][step];
      if(!c.votedTopics[topic]){c.votedTopics[topic]=true;updateSurveyBoard();}
      if(c.wait<=0){c.inside.armR.rotation.x=0;c.voted=true;updateSurveyBoard();c.phase='inside-door';}
    }else if(c.phase==='inside-door'&&walkToward(c.inside,.35,-5.8,1.9,dt)){
      c.inside.group.visible=false;c.outside.group.visible=true;c.outside.group.position.set(7.4,.26,shop.z);c.phase='outside-exit';
    }else if(c.phase==='outside-exit'&&walkToward(c.outside,5.15,shop.z,1.8,dt))c.phase='leave';
    else if(c.phase==='leave'&&walkToward(c.outside,5.15,shop.z+5,1.8,dt)){
      c.outside.group.removeFromParent();c.inside.group.removeFromParent();c.view.removeFromParent();if(c.exterior)c.exterior.removeFromParent();customers.splice(i,1);continue;
    }
    syncPerson(c.view,c.inside);syncPerson(c.exterior,c.outside);
  }
  const show=currentShop?.place==='shop' && room.hidden;
  customerFeed.hidden=!show;
  if(show){
    const c=liveCycle;customerFeed.textContent=c?`Clientes: ${c.processed}/${c.potential} · ventas ${c.sold} · sin atención ${c.unattended} · sin producto ${c.no_stock}`:'Encuesta junto a la puerta · Abrí el puesto para recibir clientes';
  }
}
function resize(){const w=canvas.clientWidth,h=canvas.clientHeight;renderer.setSize(w,h,false);camera.aspect=w/h;camera.updateProjectionMatrix();}
window.addEventListener('resize',resize);resize();
let displayedMakerCover='',makerCoverTexture=null;
function updateMakerCover(printing){
  const url=printing?.quote?.maker_cover||printing?.job?.maker_cover||'';
  if(url===displayedMakerCover)return;displayedMakerCover=url;
  const roots=[interiorScenes.workshop,shops.find(s=>s.place==='workshop')?.view];
  const paint=(texture,visible)=>{for(const root of roots)root?.traverse(object=>{if(object.name==='maker-product-preview'){object.visible=visible;if(texture){object.material.map=texture;object.material.needsUpdate=true;}}});};
  if(!url){paint(null,false);return;}
  loader.load('makerworld.php?image='+encodeURIComponent(url),texture=>{if(displayedMakerCover!==url){texture.dispose();return;}if(makerCoverTexture)makerCoverTexture.dispose();makerCoverTexture=texture;texture.colorSpace=THREE.SRGBColorSpace;paint(texture,true);},undefined,()=>{if(displayedMakerCover===url)paint(null,false);});
}
const inventoryPalette={negro:'#303a3d',blanco:'#f5f0e4',rojo:'#e26960',azul:'#568bb4',verde:'#4eaa89',amarillo:'#ecc55e'};
let inventorySignature='',inventoryGeneration=0;
function inventoryTag(title,detail){
 const c=document.createElement('canvas');c.width=512;c.height=160;const context=c.getContext('2d');
 context.fillStyle='#f7f0dc';context.fillRect(0,0,512,160);context.fillStyle='#30463d';context.textAlign='center';
 context.font='bold 32px system-ui';context.fillText(title.slice(0,24),256,60,480);context.font='28px system-ui';context.fillText(detail.slice(0,29),256,120,480);
 const texture=new THREE.CanvasTexture(c);texture.colorSpace=THREE.SRGBColorSpace;
 const label=new THREE.Sprite(new THREE.SpriteMaterial({map:texture,depthTest:true}));label.scale.set(.70,.22,1);return label;
}
function clearInventory(root){
 for(const child of [...root.children]){
  child.traverse(object=>{
   if(object.geometry&&!object.isSprite)object.geometry.dispose();
   const mats=Array.isArray(object.material)?object.material:(object.material?[object.material]:[]);
   for(const mat of mats){if(mat.map)mat.map.dispose();mat.dispose();}
  });root.remove(child);
 }
}
function putInventoryObject(roots,object){for(const root of roots)root.add(object.clone(true));}
function shelfSlot(index,side){return {x:side*3.85,y:.70+Math.floor(index/8)*.85,z:-2.45+(index%8)*1.0};}
async function updateWorkshopInventory(printing){
 const view=projectPrintInventory(printing),workshop=shops.find(shop=>shop.place==='workshop');if(!workshop)return;
 const roots=[interiorScenes.workshop,workshop.view].map(root=>root?.getObjectByName('workshop-inventory')).filter(Boolean);
 for(const root of [interiorScenes.workshop,workshop.view]){const printer=root?.getObjectByName('active-3d-printer');if(printer)printer.visible=!!view.printer;}
 const signature=JSON.stringify(view);if(signature===inventorySignature)return;inventorySignature=signature;const generation=++inventoryGeneration;
 for(const root of roots)clearInventory(root);
 for(const [i,stock] of view.stock.slice(0,32).entries()){
  const [type,color]=stock.id.split(':'),slot=shelfSlot(i,-1),group=new THREE.Group();group.position.set(slot.x,slot.y+.27,slot.z);group.rotation.y=Math.PI/2;
  const body=new THREE.Mesh(new THREE.CylinderGeometry(.235,.235,.20,24),material(inventoryPalette[color]||'#b2a891'));body.rotation.x=Math.PI/2;group.add(body);
  for(const z of [-.13,.13]){const rim=new THREE.Mesh(new THREE.RingGeometry(.20,.30,24),material('#344343',{side:THREE.DoubleSide}));rim.position.z=z;group.add(rim);}
  const label=inventoryTag((type||'FILAMENTO').replaceAll('_',' ').toUpperCase(),`${color||''} · ${new Intl.NumberFormat('es-PY',{maximumFractionDigits:1}).format(stock.grams)} g`);label.position.set(0,.38,0);group.add(label);putInventoryObject(roots,group);
 }
 for(const [index,item] of view.accessories.entries()){
  const i=view.stock.length+index;if(i>=32)break;const slot=shelfSlot(i,-1),group=new THREE.Group();group.position.set(slot.x,slot.y+.22,slot.z);group.rotation.y=Math.PI/2;
  const mat=material('#bcc5c0',{metalness:.65,roughness:.3});let object;
  if(item.id==='rings')object=new THREE.Mesh(new THREE.TorusGeometry(.16,.024,10,28),mat);
  else if(item.id==='magnets'){object=new THREE.Mesh(new THREE.CylinderGeometry(.14,.14,.07,24),mat);object.rotation.x=Math.PI/2;}
  else object=new THREE.Mesh(new THREE.BoxGeometry(.36,.32,.32),material('#4b5960'));
  group.add(object);const name=({rings:'ARGOLLAS',magnets:'IMANES',ams:'AMS LITE'})[item.id]||item.id;const label=inventoryTag(name,`${item.quantity} ${item.quantity===1?'unidad':'unidades'}`);label.position.set(0,.34,0);group.add(label);putInventoryObject(roots,group);
 }
 const printerNames={mini:'Bambu Lab A1 mini',a1:'Bambu Lab A1',a2l:'Bambu Lab A2L'};
 for(const root of [interiorScenes.workshop,workshop.view]){const printer=root?.getObjectByName('active-3d-printer');if(!printer)continue;const old=printer.getObjectByName('owned-printer-label');if(old){old.material.map?.dispose();old.material.dispose();printer.remove(old);}if(view.printer){const label=inventoryTag('TU IMPRESORA',printerNames[view.printer]||view.printer);label.name='owned-printer-label';label.position.set(0,1.82,0);printer.add(label);}}
 for(const [i,item] of view.products.slice(0,16).entries()){
  const slot=shelfSlot(i,1),group=new THREE.Group();group.position.set(slot.x,slot.y,slot.z);
  let model=null;
  if(item.model3d?.id){
   try{const response=await fetch('model3d.php?id='+encodeURIComponent(item.model3d.id),{cache:'no-store'});if(!response.ok)throw Error('Archivo no disponible');const bytes=await response.arrayBuffer();if(generation!==inventoryGeneration)return;model=parsePrintModel(bytes,item.model3d.format);
    if(item.model3d.format==='stl'){const color=inventoryPalette[item.filament.split(':')[1]];if(color)model.traverse(mesh=>{if(mesh.isMesh&&!mesh.geometry.hasColors)mesh.material.color.set(color);});}
    const scale=.43/Math.max(...model.userData.modelSize);model.scale.setScalar(scale);
   }catch(error){console.warn('El producto se mostrará en su caja:',error);}
  }
  if(generation!==inventoryGeneration)return;
  const loaded=!!model;if(!model){model=new THREE.Mesh(new THREE.BoxGeometry(.38,.32,.38),material('#d4b68b'));model.position.y=.16;}
  group.add(model);const label=inventoryTag(item.name,`${item.count} ${item.count===1?'pieza':'piezas'}${loaded?'':' · caja'}`);label.position.set(0,.57,0);group.add(label);putInventoryObject(roots,group);
 }
 if(view.products.length>16){const label=inventoryTag('MÁS PRODUCTOS',`+ ${view.products.length-16} tipos · ver inventario`);label.position.set(3.7,4.05,1);putInventoryObject(roots,label);}
}
let displayedPrintModel=null,printModelGeneration=0;
function selectedPrintModel(printing){
 const job=printing?.job;
 if(job&&['printing','problem'].includes(job.status))return job.model3d;
 if(printing?.quote)return printing.quote.model3d;
 return job?.model3d||printing?.model3d;
}
async function updatePrintModel(printing){
 const model=selectedPrintModel(printing),id=model?.id||'';
 if(id===displayedPrintModel)return;displayedPrintModel=id;const generation=++printModelGeneration;
 const roots=[interiorScenes.workshop,shops.find(s=>s.place==='workshop')?.view];
 for(const root of roots){const printer=root?.getObjectByName('active-3d-printer');if(!printer)continue;const old=printer.getObjectByName('actual-print-model');if(old)printer.remove(old);const fake=printer.getObjectByName('printed-piece');if(fake)fake.visible=false;}
 if(!id)return;
 try{
  const response=await fetch('model3d.php?id='+encodeURIComponent(id),{cache:'no-store'});if(!response.ok)throw new Error('Modelo no disponible');
  const object=fitPrintModel(parsePrintModel(await response.arrayBuffer(),model.format));if(generation!==printModelGeneration)return;
  if(model.format==='stl'){const palette={negro:'#303a3d',blanco:'#f5f0e4',rojo:'#e26960',azul:'#568bb4',verde:'#4eaa89',amarillo:'#ecc55e'};const filament=printing?.job?.filament||printing?.quote?.filament||'';const color=palette[filament.split(':')[1]];if(color)object.traverse(mesh=>{if(mesh.isMesh&&!mesh.geometry.hasColors)mesh.material.color.set(color);});}
  for(const root of roots){const printer=root?.getObjectByName('active-3d-printer');if(!printer)continue;
   const piece=object.clone(true);piece.name='actual-print-model';piece.userData.printHeight=object.userData.printHeight;
   const plane=new THREE.Plane(new THREE.Vector3(0,-1,0),0);piece.userData.printPlane=plane;
   piece.traverse(mesh=>{if(!mesh.isMesh)return;const materials=Array.isArray(mesh.material)?mesh.material:[mesh.material];mesh.material=materials.map(original=>{const mat=original.clone();mat.clippingPlanes=[plane];mat.side=THREE.DoubleSide;return mat;});if(mesh.material.length===1)mesh.material=mesh.material[0];});
   printer.add(piece);
  }
 }catch(error){console.error('No se pudo mostrar el modelo 3D:',error);}
}
function animatePrinter(){
 const job=printState?.job,workshop=shops.find(s=>s.place==='workshop');if(!workshop)return;
 const inProgress=job&&['printing','problem'].includes(job.status),pct=inProgress?Math.max(0,Math.min(1,job.progress/job.minutes)):1;
 for(const root of [interiorScenes.workshop,workshop.view]){
  const printer=root?.getObjectByName('active-3d-printer');if(!printer)continue;
  const piece=printer.getObjectByName('actual-print-model'),head=printer.getObjectByName('print-head');
  if(piece){piece.visible=!!inProgress&&job?.model3d?.id===displayedPrintModel;const point=printer.localToWorld(new THREE.Vector3(0,.23+piece.userData.printHeight*pct,0));piece.userData.printPlane.constant=point.y;}
  if(head){head.position.x=job?.status==='printing'&&printState?.speed>0?Math.sin(performance.now()*.003)*.35:.12;head.position.y=piece&&inProgress?.38+piece.userData.printHeight*pct:1.02;head.position.z=piece&&inProgress?.03+(job?.status==='printing'&&printState?.speed>0?Math.sin(performance.now()*.0013)*.22:0):-.35;}
 }
}
function surveyNearby(){
  if(currentLevel!==1||doorTransition)return false;
  if(currentShop)return currentShop.place==='shop'&&Math.hypot(position.x-2.38,position.z+4.1)<3;
  return Math.hypot(position.x-7.05,position.z-37.8)<3.2;
}
function update(dt){
  animatePrinter();
  document.querySelector('#survey-open').hidden=!room.hidden||!surveyNearby();
  if(doorTransition){
    doorTransition.elapsed+=dt;
    const transition=doorTransition;
    const door=transition.direction==='exit'?transition.shop.interiorDoor:transition.shop.door;
    door.rotation.y=Math.min(DOOR_ANGLE,door.rotation.y+dt*2.4);
    if(transition.elapsed>=.8){doorTransition=null;if(transition.direction==='exit')exitLocal();else enterLocal(transition.shop);}
  }
  // Clientes y trabajadores abren la misma puerta que utiliza el jugador.
  for(const shop of shops){
    if((doorTransition&&doorTransition.shop===shop)||(streetDoorClosing&&streetDoorClosing.shop===shop))continue;
    const client=shop.place==='shop'&&customers.some(c=>c.outside.group.visible&&Math.hypot(c.outside.group.position.x-shop.side*7.4,c.outside.group.position.z-shop.z)<1.25);
    let worker=false;
    if(staffChoice==='shared'&&workerState.to&&bakeryPausedAt===null){const t=(bakeryNow()-workerState.start)/(workerState.end-workerState.start);worker=(workerState.from===shop.place&&t>.17&&t<.32)||(workerState.to===shop.place&&t>.68&&t<.83);}
    const target=client||worker||(!currentShop&&classmates.atDoor(shop))?DOOR_ANGLE:0;
    shop.door.rotation.y+=THREE.MathUtils.clamp(target-shop.door.rotation.y,-dt*2.4,dt*2.4);
  }
  if(streetDoorClosing){
    streetDoorClosing.elapsed+=dt;
    if(streetDoorClosing.elapsed>.5)streetDoorClosing.shop.door.rotation.y=Math.max(0,streetDoorClosing.shop.door.rotation.y-dt*1.8);
    if(streetDoorClosing.shop.door.rotation.y===0)streetDoorClosing=null;
  }
  for(const car of traffic){
    const next=car.group.position.z+car.direction*car.speed*dt;
    const nearPlayer=!currentShop&&overlaps(position.x,position.z,.35,{x:car.group.position.x,z:next,halfX:.95,halfZ:1.85});
    if(!nearPlayer){
      car.group.position.z=next;
      for(const wheel of car.wheels)wheel.rotation.x+=car.speed*dt/.32;
    }
    if(car.group.position.z>225)car.group.position.z=-145;
    if(car.group.position.z< -145)car.group.position.z=225;
  }
  for(const p of pedestrians){
    const next=p.group.position.z+p.direction*1.15*dt;
    if(next>97 || next< -30){p.direction*=-1;p.group.rotation.y=p.direction>0?0:Math.PI;continue;}
    const nearPlayer=!currentShop&&overlaps(position.x,position.z,.35,{x:p.group.position.x,z:next,halfX:.3,halfZ:.3});
    const blockedByPerson=pedestrians.some(other=>other!==p&&pedestrianShouldTurn({x:p.group.position.x,z:next},p.direction,{x:other.group.position.x,z:other.group.position.z}));
    if(blockedByPerson){p.direction*=-1;p.group.rotation.y=p.direction>0?0:Math.PI;}
    if(!nearPlayer&&!blockedByPerson)p.group.position.z=next;
    posePerson(p,performance.now()/1000,nearPlayer||blockedByPerson?0:.73);
  }
  classmates.update(camera.position,currentShop?.place??'street');
  if(shopQueue?.spot&&currentShop&&!doorTransition){
    // En la fila se avanza solo, un lugar por vez, mirando al mostrador.
    const {x,z}=shopQueue.spot,pace=Math.min(1,dt*2.5);
    position.x+=(x-position.x)*pace;position.z+=(z-position.z)*pace;
    if(!dragging)position.yaw=Math.atan2(Math.sin(position.yaw),Math.cos(position.yaw))*(1-pace*.6);
  }
  if(room.hidden&&!doorTransition&&!shopQueue?.waiting){
    if(keys.has('arrowleft'))position.yaw+=1.8*dt;if(keys.has('arrowright'))position.yaw-=1.8*dt;
    let f=(keys.has('w')||keys.has('arrowup')?1:0)-(keys.has('s')||keys.has('arrowdown')?1:0);
    let s=(keys.has('d')?1:0)-(keys.has('a')?1:0);const mag=Math.hypot(f,s)||1;f/=mag;s/=mag;
    const speed=5*dt, dx=(Math.sin(position.yaw)*f-Math.cos(position.yaw)*s)*speed,dz=(Math.cos(position.yaw)*f+Math.sin(position.yaw)*s)*speed;
    if(currentShop){
      const isKitchen=currentShop.place==='bakery';
      const nextX=THREE.MathUtils.clamp(position.x+dx,-3.2,3.2),nextZ=THREE.MathUtils.clamp(position.z+dz,-5.3,isKitchen?6.48:3.6);
      const clear=(x,z)=>{
        if(isKitchen)return !kitchenBlocks(x,z);
        return currentShop.place!=='shop'||!customers.some(c=>c.inside.group.visible&&Math.hypot(x-c.inside.group.position.x,z-c.inside.group.position.z)<.65);
      };
      if(clear(nextX,position.z))position.x=nextX;if(clear(position.x,nextZ))position.z=nextZ;
      if(position.z<=-4.8 && Math.abs(position.x)<.6 && dz<0)beginExit();
    }
    else{const nextX=THREE.MathUtils.clamp(position.x+dx,-26,26), nextZ=THREE.MathUtils.clamp(position.z+dz,-40,102);
      if((Math.abs(nextX)<=6.8 || (position.z>=44.5 && position.z<=55.5))&&!blocked(nextX,position.z))position.x=nextX;
      if((Math.abs(position.x)<=6.8 || (nextZ>=44.5 && nextZ<=55.5))&&!blocked(position.x,nextZ))position.z=nextZ;
      const entrance=shops.find(shop=>(shop.kind?currentLevel===2&&level2Enabled:currentLevel===1)&&shouldAutoEnter(shop,position.x,position.z,dx,dz));
      if(entrance){keys.clear();if(streetDoorClosing){streetDoorClosing.shop.door.rotation.y=0;streetDoorClosing=null;}doorTransition={shop:entrance,direction:'enter',elapsed:0};}}
  }
  if(!currentShop){
    const shadowCenter=Math.round(position.z/12)*12+10;
    if(sun.target.position.z!==shadowCenter){
      sun.target.position.z=shadowCenter;
      sun.position.z=shadowCenter-18;
      renderer.shadowMap.needsUpdate=true;
    }
  }
  // En la fila la cámara se corre a un costado para ver a los de adelante y no una nuca.
  const queueing=shopQueue?.waiting&&currentShop&&!doorTransition?1:0;queueView+=(queueing-queueView)*Math.min(1,dt*4);
  camera.position.set(position.x+queueView*.85,1.7,Math.max(currentShop?-5.5:-Infinity,position.z-queueView*.9));camera.rotation.y=Math.PI+position.yaw;camera.rotation.x=position.pitch;
  const inKitchen=currentShop?.place==='bakery';
  const atStation=inKitchen?atKitchenIsland(position.x,position.z):position.z>=2.05;
  near=currentShop?(atStation?currentShop:null):(shops.find(s=>Math.hypot(position.x-s.side*6.1,position.z-s.z)<2.8)||null);
  prompt.hidden=(!near&&!currentShop&&!doorTransition)||!room.hidden||!!shopQueue?.waiting;
  const enterButton=document.querySelector('#enter');
  const promptText=document.querySelector('#promptText');
  enterButton.hidden=!near||!currentShop;
  enterButton.firstChild.textContent=inKitchen?'Preparar tanda ':'Elegir ';
  if(doorTransition)promptText.textContent='Abriendo la puerta de '+doorTransition.shop.name+'…';
  else if(inKitchen)promptText.textContent=near?'Mesa de preparación':'Acercate a la mesa de preparación';
  else if(near){
    const allowed=near.kind?currentLevel===2&&level2Enabled:currentLevel===1;
    promptText.textContent=currentShop?(currentShop.place==='workshop'&&position.x< -1.55?'Computadora · Elegir modelo 3D':'Mostrador · '+near.name)
      :(allowed?'Caminá hacia la puerta de '+near.name:'Disponible en el nivel '+(near.kind?'2':'1')+' · cambiá de nivel en tu perfil');
  }else if(currentShop)promptText.textContent='Caminá hasta el mostrador para elegir';
  updateStaff();
  updateCustomers(dt*Math.min(6,bakerySimRate));
  if(currentShop&&!doorTransition){
    const customerAtDoor=currentShop.place==='shop'&&customers.some(c=>c.inside.group.visible&&c.inside.group.position.z< -4.5);
    const workerAtDoor=currentShop.clerk?.group.visible && currentShop.clerk.group.position.z< -4.5;
    const target=(customerAtDoor||workerAtDoor)?DOOR_ANGLE:0,door=currentShop.interiorDoor;
    door.rotation.y+=THREE.MathUtils.clamp(target-door.rotation.y,-dt*2.4,dt*2.4);
  }
  if(currentShop&&exteriorView)for(const {original,copy,person} of exteriorMoving){
    if(person)syncPerson(copy,person);
    else{copy.visible=original.visible;copy.position.copy(original.position);copy.rotation.copy(original.rotation);}
  }
}
// El mismo reloj mantiene el movimiento del cielo al entrar o salir de los locales.
const skyStart=performance.now(),cloudSpeed=.02;
function loop(now){const dt=Math.min((now-last)/1000,.05);last=now;update(dt);showCityClock();scene.backgroundRotation.y=((now-skyStart)/1000*cloudSpeed)%(2*Math.PI);renderer.render(scene,camera);requestAnimationFrame(loop)}requestAnimationFrame(loop);
function enter(){
  if(!near||!currentShop||shopQueue?.waiting)return;keys.clear();
  if(QUEUE_PLACES.has(near.place))shopQueue.join(near);else openCounter(near);
}
function openCounter(shop){const computer=shop.place==='workshop'&&position.x< -1.55;document.querySelector('#roomTitle').textContent=computer?'Elegir modelo 3D':shop.name;frame.src=(shop.kind?'printing.php?place=':'index.php?place=')+(computer?'costs':shop.place)+'&inside=1';room.hidden=false;}
function closeRoom(){room.hidden=true;frame.src='about:blank';if(introPending)intro.hidden=false;refresh();}
function openSurvey(){
  if(currentLevel!==1||!room.hidden||doorTransition)return;
  keys.clear();document.querySelector('#roomTitle').textContent='Opiniones de clientes';
  // Una actualización bajo el bloqueo de la partida precede la consulta.
  refresh().finally(()=>{frame.src='index.php?place=feedback&inside=1';room.hidden=false;});
}
function openWorksheet(){if(doorTransition)return;keys.clear();document.querySelector('#roomTitle').textContent='Mi planilla de costos';frame.src=currentLevel===2?'printing.php?place=costs&inside=1':'index.php?place=costs&inside=1'+(currentShop&&!currentShop.kind?'&return='+currentShop.place:'');room.hidden=false;}
function showCart(s){
  document.querySelector('#open-cart').hidden=!s.cart_count;
  document.querySelector('#cart-count').textContent=String(s.cart_count||0);
  document.querySelector('#cart-total').textContent='G. '+new Intl.NumberFormat('es-PY').format(s.cart_total||0);
}
const clockControls=document.querySelector('#player-clock');
function showClockSpeed(s){
  clockControls.disabled=introPending;
  for(const button of clockControls.querySelectorAll('[data-speed]'))button.setAttribute('aria-pressed',String(Number(button.dataset.speed)===s.city_clock?.speed));
}
clockControls.addEventListener('click',async event=>{
  const button=event.target.closest('[data-speed]');if(!button)return;
  await fetch('index.php?place=map',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({action:'clock_speed',place:'map',json:'1',speed:button.dataset.speed}),cache:'no-store'}).catch(()=>{});
  refresh();
});
// Explica por qué el mostrador propio puede estar vacío.
function counterNote(){
  if(currentLevel!==1||currentShop?.place!=='shop'||staffChoice==='separate')return '';
  if(staffChoice!=='shared')return 'Todavía no contrataste a nadie para atender.';
  const now=bakeryNow(),w=workerState,moving=w.to&&now<w.end;
  if(moving)return w.to==='shop'?'Tu persona está viniendo al mostrador.':'Tu persona está yendo a la cocina.';
  return (w.to||w.place||w.from||'bakery')==='bakery'?'Tu persona está en la cocina. Podés traerla desde el mostrador (E).':'';
}
function openCart(){if(doorTransition||document.querySelector('#open-cart').hidden)return;keys.clear();document.querySelector('#roomTitle').textContent='Mi carrito';frame.src=currentLevel===2?'printing.php?place=cart&inside=1':'index.php?place=cart&inside=1';room.hidden=false;}
function openLevels(){if(doorTransition)return;keys.clear();document.querySelector('#roomTitle').textContent='Elegir nivel';frame.src='levels.php?inside=1';room.hidden=false;}
function openGroup(){if(doorTransition)return;keys.clear();document.querySelector('#roomTitle').textContent='Grupo y ranking';frame.src='group.php?inside=1';room.hidden=false;}
function setClerk(shop,visible,walking=null){
  const [stationX,stationZ]=shop.place==='bakery'?kitchenStaffRoute[0]:[0,6];
  const x=walking?.x??stationX,z=walking?.z??stationZ;
  const person=shop.clerk;
  person.group.visible=visible;person.group.position.set(x,0,z);person.group.rotation.y=walking?.angle??Math.PI;
  if(visible){
    const attention=!walking&&currentShop===shop&&position.z<z&&position.z>-.5
      ?THREE.MathUtils.clamp(Math.atan2(x-position.x,z-position.z),-.36,.36):0;
    posePerson(person,performance.now()/1000,walking?1:0,attention);
  }
  syncPerson(shop.view.getObjectByName('staff-clerk:'+shop.place),person);
  if(exteriorView)syncPerson(exteriorView.getObjectByName('staff-clerk:'+shop.place),person);
}
function routePoint(points,t){
  const lengths=points.slice(1).map((p,i)=>Math.hypot(p[0]-points[i][0],p[1]-points[i][1]));let distance=t*lengths.reduce((a,b)=>a+b,0);
  for(let i=0;i<lengths.length;i++){if(distance<=lengths[i]||i===lengths.length-1){const f=Math.min(1,distance/lengths[i]);return {x:points[i][0]+(points[i+1][0]-points[i][0])*f,z:points[i][1]+(points[i+1][1]-points[i][1])*f,angle:Math.atan2(points[i+1][0]-points[i][0],points[i+1][1]-points[i][1])};}distance-=lengths[i];}
}
const salesStaffRoute=[[0,6],[0,-5.8]];
function staffDoorRoute(shop,t,returning=false){
  const route=shop.place==='bakery'?kitchenStaffRoute:salesStaffRoute;
  const point=routePoint(route,returning?1-t:t);
  if(returning)point.angle+=Math.PI;
  return point;
}
function updateStaff(){
  const bakery=shops.find(s=>s.place==='bakery'),shop=shops.find(s=>s.place==='shop'),workshop=shops.find(s=>s.place==='workshop');
  if(workshop)setClerk(workshop,!!printState?.worker_hired);
  if(currentShop&&currentShop!==bakery&&currentShop!==shop&&currentShop!==workshop)setClerk(currentShop,true);
  movingStaff.group.visible=false;
  if(staffChoice==='separate'){setClerk(bakery,true);setClerk(shop,true);return;}
  if(staffChoice!=='shared'){setClerk(bakery,false);setClerk(shop,false);return;}
  const now=bakeryNow(),w=workerState;
  if(w.to&&w.start<=now&&now<w.end){
    const from=w.from==='bakery'?bakery:shop,to=w.to==='bakery'?bakery:shop,t=(now-w.start)/(w.end-w.start);
    setClerk(bakery,false);setClerk(shop,false);
    if(t<.25)setClerk(from,true,staffDoorRoute(from,t/.25));
    else if(t>=.75)setClerk(to,true,staffDoorRoute(to,(t-.75)/.25,true));
    else{
      const points=[[from.side*7.35,from.z],[from.side*5.1,from.z],[from.side*4.4,from.z+(to.z-from.z)*.3],[to.side*4.4,from.z+(to.z-from.z)*.7],[to.side*5.1,to.z],[to.side*7.35,to.z]];
      const p=routePoint(points,(t-.25)/.5);movingStaff.group.visible=true;movingStaff.group.position.set(p.x,.26,p.z);movingStaff.group.rotation.y=p.angle;
      posePerson(movingStaff,performance.now()/1000,1);
    }
  }else{
    const place=w.to&&now>=w.end?w.to:(w.place||w.from||'bakery');setClerk(bakery,place==='bakery');setClerk(shop,place==='shop');
  }
}
let foodSignature='';
function updateFoodDisplays(state){
 const inventory=projectFoodInventory(state),signature=JSON.stringify(inventory);if(signature===foodSignature)return;foodSignature=signature;
 for(const root of [interiorScenes.shop,shops.find(s=>s.place==='shop')?.view,interiorScenes.bakery,shops.find(s=>s.place==='bakery')?.view,exteriorView])applyFoodInventory(root,inventory);
 for(const place of ['shop','bakery']){
   const sign=foodSigns[place];if(!sign)continue;const c=sign.canvas,g=c.getContext('2d');g.fillStyle='#f7efdb';g.fillRect(0,0,c.width,c.height);g.fillStyle='#254d3d';g.textAlign='center';g.font='bold 54px system-ui';
   if(place==='shop'){g.fillText('GALLETITAS DISPONIBLES',512,95,970);g.font='48px system-ui';g.fillText(inventory.units+' paquetes',512,180,970);if(inventory.units>97){g.font='34px system-ui';g.fillText((inventory.units-97)+' en depósito',512,255,970);}}
   else {g.fillText('INGREDIENTES EN STOCK',512,80,970);g.font='38px system-ui';const names={harina_basica:'Harina básica',harina_selecta:'Harina seleccionada',azucar_basica:'Azúcar básica',azucar_selecta:'Azúcar seleccionada',manteca_basica:'Manteca básica',manteca_selecta:'Manteca seleccionada',Ingredientes:'Ingredientes anteriores'};Object.entries(names).forEach(([id,name],i)=>g.fillText(name+': '+inventory.materials[id]+(inventory.materials[id]>10?' (resto en depósito)':''),512,155+i*64,970));}
   sign.texture.needsUpdate=true;
 }
}
const intro=document.querySelector('#onboarding'),introInvitation=document.querySelector('#intro-invitation');let introPending=true,introBusy=false,introShown=false;
function showIntroduction(){if(!introPending||!room.hidden)return;introShown=true;introInvitation.hidden=true;intro.hidden=false;keys.clear();}
function syncIntro(state){
 introPending=state.onboarding?.status==='pending';
 document.querySelector('#intro-loading').hidden=true;document.querySelector('#intro-content').hidden=false;
 document.querySelector('#intro-start').textContent=state.onboarding?.resume?'Volver al juego →':'Comenzar a jugar →';
 document.querySelector('#intro-sheet-status').textContent=state.worksheet_ready?'✓ Planilla lista. ¡A comprar!':'👉 Empezá por la planilla: de ahí sale tu lista de compras.';
 if(state.onboarding?.resume)introShown=true;
 intro.hidden=!introPending||!introShown||!room.hidden;
 introInvitation.hidden=!introPending||introShown||!room.hidden;
 if(introPending)keys.clear();
}
async function introAction(action){
 if(introBusy)return;introBusy=true;const button=document.querySelector('#intro-start'),error=document.querySelector('#intro-error');button.disabled=true;error.hidden=true;
 try{const r=await fetch('index.php?place=map',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({action,place:'map',json:'1'}),cache:'no-store'});if(!r.ok)throw Error();const state=await r.json();syncIntro(state);if(action==='start_game'&&!introPending){firstMovement=false;setHelp(false);}await refresh();}
 catch(e){error.textContent='No se pudo actualizar la partida. Revisá la conexión y volvé a intentar.';error.hidden=false;}
 finally{introBusy=false;button.disabled=false;}
}
document.querySelector('#intro-sheet').addEventListener('click',()=>{intro.hidden=true;openWorksheet();});
document.querySelector('#intro-group').addEventListener('click',()=>{intro.hidden=true;openGroup();});
document.querySelector('#intro-start').addEventListener('click',()=>introAction('start_game'));
document.querySelector('#reopen-guide').addEventListener('click',()=>{introShown=true;introAction('guide_open');});
document.querySelector('#intro-invitation-open').addEventListener('click',showIntroduction);
let refreshPending=false;
function refresh(){
  if(refreshPending)return Promise.resolve();refreshPending=true;
  return fetch('index.php?place=map',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=tick&place=map',cache:'no-store'})
    .then(r=>{if(!r.ok)throw Error('No se pudo actualizar');return r.json()}).then(s=>{
      syncIntro(s);updateFoodDisplays(s);updateShoppingList(s,!introPending&&(s.level||1)===1);showCart(s);showClockSpeed(s);currentLevel=s.level||1;level2Enabled=s.level2_enabled;bakeryPausedAt=s.bakery_paused_at;staffChoice=s.staff;workerState=s.worker||{place:'bakery'};bakerySimTime=s.simulation_time;bakerySimAt=Date.now()/1000;bakerySimRate=introPending?0:(s.city_clock?.speed??600)/600;liveCycle=s.cycle;liveFeedback=s.feedback||{};
      const fmt=n=>'G. '+new Intl.NumberFormat('es-PY').format(n);document.querySelector('#level-label').textContent='Nivel '+currentLevel;document.querySelector('#bakery-reset').hidden=currentLevel!==1||!!s.printing||!s.reset_enabled;
      {const c=s.city_clock||s.bakery_clock;if(c){cityClockSample={minutes:c.minutes+(introPending?0:Math.max(0,s.server_time-c.at)*c.speed/60),at:performance.now(),speed:introPending?0:c.speed,pending:introPending};showCityClock();}}
      if(currentLevel===1){document.querySelector('#cash').textContent=fmt(s.cash);document.querySelector('#units').textContent=s.units+' paquetes';document.querySelector('#profit').textContent=fmt(s.profit);}
      else if(level2Enabled){fetch('printing.php?place=workshop',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=tick&place=workshop',cache:'no-store'}).then(r=>r.ok?r.json():null).then(data=>{if(!data)return;printState=data.printing;updateMakerCover(printState);updatePrintModel(printState);updateWorkshopInventory(printState);document.querySelector('#cash').textContent=fmt(printState.cash);const available=printState.completed.filter(p=>!p.sold).length;document.querySelector('#units').textContent=available+(available===1?' pieza':' piezas');document.querySelector('#profit').textContent=fmt(printState.profit);const el=document.querySelector('#print-status');if(printState.job){const job=printState.job,progress=Math.floor(100*job.progress/job.minutes);el.hidden=false;el.textContent=job.status==='problem'?'⚠ La impresora necesita atención':job.status==='done'?'✓ Impresión terminada':`Impresión: ${progress}% · ${Math.ceil((job.minutes-job.progress)/60*10)/10} h restantes`;}else el.hidden=true;}).catch(()=>{});}
      if(currentLevel===2&&!level2Enabled){const el=document.querySelector('#print-status');el.hidden=false;el.textContent='El docente deshabilitó el nivel 2. Usá N para volver al nivel 1.';document.querySelector('#cash').textContent='—';document.querySelector('#units').textContent='—';document.querySelector('#profit').textContent='—';}
      if(currentLevel===1){const status=document.querySelector('#print-status');const notes=[s.bakery_job?`Preparando galletitas · ${Math.max(0,Math.ceil(s.bakery_job.finish_at-(s.bakery_clock?.minutes??0)))} min del juego restantes`:'',counterNote()].filter(Boolean);status.hidden=!notes.length;status.textContent=notes.join(' · ');}
      updateSurveyBoard();
      for(const event of (s.cycle?.events||[])){
        const waiting=customers.find(c=>c.event.id===event.id);
        if(waiting)waiting.event=event;
        else if(!seenCustomers.has(event.id)){seenCustomers.add(event.id);if(!firstWorldState||s.simulation_time-event.at<8)spawnCustomer(event);}
      }
      // El siguiente cliente sale de la vereda antes de que se resuelva su compra.
      if(s.cycle?.open && bakeryPausedAt===null && bakerySimRate>0 && s.cycle.processed<s.cycle.potential){
        const id=s.cycle.id+'-'+(s.cycle.processed+1);
        if(!seenCustomers.has(id)){seenCustomers.add(id);spawnCustomer({id,reason:'pending',rating:{}});}
      }else if(!s.cycle?.open)for(const c of customers)if(c.event.reason==='pending')c.event.reason='closed';
      firstWorldState=false;updateSurveyBoard();updateStaff();
    }).catch(()=>{}).finally(()=>{refreshPending=false;});
}
shopQueue=createShopQueue({
  classmates,banner:document.querySelector('#queue-banner'),
  ready:()=>!introPending,
  where:()=>({place:currentShop?.place??'street',x:position.x.toFixed(2),z:position.z.toFixed(2),yaw:position.yaw.toFixed(2)}),
  onTurn(shop,force=false){if(!force&&!room.hidden)return false;openCounter(shop);return true;},
  onFinished:closeRoom
});
refresh();setInterval(refresh,2000);
document.querySelector('#survey-open').addEventListener('click',openSurvey);
document.querySelector('#open-cart').addEventListener('click',openCart);
document.querySelector('#open-levels').addEventListener('click',()=>{document.querySelector('#player-menu').open=false;openLevels();});
document.querySelector('#enter').addEventListener('click',enter);
document.querySelector('#open-worksheet').addEventListener('click',openWorksheet);
document.querySelector('#open-group').addEventListener('click',()=>{document.querySelector('#player-menu').open=false;openGroup();});
document.querySelector('#leave').addEventListener('click',()=>{if(shopQueue.serving)shopQueue.leave();closeRoom();});
document.querySelector('#exit-interior').addEventListener('click',beginExit);
// Al agregar o pagar dentro de un local, la lista se actualiza sin esperar.
frame.addEventListener('load',()=>{if(!room.hidden)refresh();});
const playerMenu=document.querySelector('#player-menu');
document.addEventListener('pointerdown',event=>{if(!playerMenu.contains(event.target))playerMenu.open=false;});
window.addEventListener('message',event=>{
  if(event.origin!==window.location.origin||event.source!==frame.contentWindow)return;
  if(event.data?.type==='business-clock-change'){refresh();return;}
  if(!['business-world-update','business-level-change','business-print-update'].includes(event.data?.type))return;
  if(shopQueue.serving)shopQueue.leave();
  room.hidden=true;frame.src='about:blank';if(event.data.type==='business-level-change')location.reload();else refresh();
});
window.addEventListener('keydown',e=>{if(!room.hidden)return;const k=e.key.toLowerCase(),movement=['w','a','s','d','arrowleft','arrowright','arrowup','arrowdown'].includes(k);if(introPending){if(movement){e.preventDefault();showIntroduction();}return;}if(['w','a','s','d','arrowleft','arrowright','arrowup','arrowdown','e','h','p','r','n','c','l'].includes(k))e.preventDefault();if(movement)onFirstMovement();if(k==='h'&&!e.repeat)setHelp(document.body.classList.contains('hud-hidden'));if(k==='e'&&!e.repeat){if(surveyNearby())openSurvey();else enter();}if(k==='p'&&!e.repeat)openWorksheet();if(k==='c'&&!e.repeat)openCart();if(k==='l'&&!e.repeat)toggleShoppingList();if(k==='r'&&!e.repeat)openGroup();if(k==='n'&&!e.repeat)openLevels();keys.add(k);});
window.addEventListener('keyup',e=>keys.delete(e.key.toLowerCase()));window.addEventListener('blur',()=>keys.clear());
const surveyRaycaster=new THREE.Raycaster(),surveyPointer=new THREE.Vector2();let pointerStart=null;
function clickSurvey(e){
 if(!room.hidden||currentLevel!==1||doorTransition)return;
 const target=currentShop?.place==='shop'?interiorSurvey:(!currentShop?streetSurvey:null);if(!target)return;
 const rect=canvas.getBoundingClientRect();surveyPointer.set((e.clientX-rect.left)/rect.width*2-1,-((e.clientY-rect.top)/rect.height)*2+1);
 surveyRaycaster.setFromCamera(surveyPointer,camera);surveyRaycaster.far=12;
 if(surveyRaycaster.intersectObject(target,false).length)openSurvey();
}
canvas.addEventListener('pointerdown',e=>{pointerStart={x:e.clientX,y:e.clientY};if(e.pointerType!=='mouse')return;dragging=true;lastX=e.clientX;lastY=e.clientY;canvas.setPointerCapture(e.pointerId)});
canvas.addEventListener('pointermove',e=>{if(!dragging)return;position.yaw-=(e.clientX-lastX)*.003;position.pitch=THREE.MathUtils.clamp(position.pitch-(e.clientY-lastY)*.002,-.6,.6);lastX=e.clientX;lastY=e.clientY;});
canvas.addEventListener('pointerup',e=>{dragging=false;if(pointerStart&&Math.hypot(e.clientX-pointerStart.x,e.clientY-pointerStart.y)<6)clickSurvey(e);pointerStart=null;});canvas.addEventListener('pointercancel',()=>{dragging=false;pointerStart=null;});
document.querySelectorAll('[data-key]').forEach(b=>{const k=b.dataset.key.toLowerCase();b.addEventListener('pointerdown',e=>{e.preventDefault();if(introPending){showIntroduction();return;}onFirstMovement();b.setPointerCapture(e.pointerId);keys.add(k)});for(const ev of ['pointerup','pointercancel','lostpointercapture'])b.addEventListener(ev,()=>keys.delete(k));});
