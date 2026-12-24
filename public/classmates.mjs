// Compañeros del grupo que están jugando ahora: se los ve en la calle, entrando a los
// locales y esperando en la fila. El servidor informa posiciones; acá se suaviza el camino.
import * as THREE from './vendor/three.module.js';
import {createPerson,posePerson} from './neighborhood-people.mjs?v=personajes-1';

const LOOKS=[
  {shirt:'#3f7f8f',pants:'#3c4757',skin:'#c08c6b',hair:'#3d2c25',style:'sidePart',outerwear:'satchel'},
  {shirt:'#d08a4e',pants:'#454f5b',skin:'#d9a784',hair:'#6d4129',style:'bob',outerwear:'shirt'},
  {shirt:'#7a6aa0',pants:'#40434d',skin:'#a06a4c',hair:'#2f2521',style:'waves',outerwear:'jacket'},
  {shirt:'#c65f5a',pants:'#4c5560',skin:'#cf9a78',hair:'#4a3024',style:'bun',outerwear:'satchel'},
  {shirt:'#5d9463',pants:'#54483f',skin:'#b57752',hair:'#33271f',style:'sidePart',outerwear:'jacket',reverse:-1},
  {shirt:'#e0b84f',pants:'#3d4a5c',skin:'#e0b08d',hair:'#80502f',style:'waves',outerwear:'shirt',reverse:-1},
  {shirt:'#4b6fa8',pants:'#5b5148',skin:'#976147',hair:'#2d2420',style:'bob',outerwear:'satchel'},
  {shirt:'#b8729a',pants:'#474c58',skin:'#c9906c',hair:'#583826',style:'bun',outerwear:'shirt'}
];
/** Locales propios de cada alumno: el compañero entra, pero a su propia cocina o puesto. */
const PRIVATE=new Set(['bakery','shop','workshop']);
/** Más personas a la vez no se distinguen y harían lento el juego en máquinas sencillas. */
const MAX_VISIBLE=16,MAX_DISTANCE=48;

export function lineSlot(position){
  const row=Math.min(position,20);
  return {x:row%14<7?0:1.5,z:.9-(row%7)*.95};
}
export function counterSlot(taken){
  const free=[0,-1.1,1.1,-2.2,2.2].find(x=>!taken.some(other=>Math.abs(other-x)<.7));
  return {x:free??0,z:2.6};
}

function nameTag(name){
  const canvas=document.createElement('canvas');canvas.width=384;canvas.height=88;
  const g=canvas.getContext('2d');
  g.fillStyle='rgba(255,251,230,.94)';g.beginPath();g.roundRect(4,4,376,80,34);g.fill();
  g.fillStyle='#234737';g.font='bold 44px system-ui';g.textAlign='center';g.textBaseline='middle';g.fillText(name,192,46,350);
  const texture=new THREE.CanvasTexture(canvas);texture.colorSpace=THREE.SRGBColorSpace;
  const tag=new THREE.Sprite(new THREE.SpriteMaterial({map:texture,transparent:true,depthWrite:false}));
  tag.scale.set(1.15,.264,1);tag.position.y=2.24;return tag;
}

export function createClassmates({streetScene,interiorScenes,shops}){
  const street=new THREE.Group();street.userData.classmates=true;streetScene.add(street);
  const people=new Map();
  const shopOf=place=>shops.find(shop=>shop.place===place);

  function put(mate,place,x,z){
    mate.at=place;
    (place==='street'?street:interiorScenes[place]).add(mate.person.group);
    mate.person.group.position.set(x,place==='street'?.26:0,z);
  }
  function remove(id){
    const mate=people.get(id);mate.person.group.removeFromParent();mate.tag.material.map.dispose();mate.tag.material.dispose();people.delete(id);
  }
  function sync(list){
    const present=new Set(list.map(item=>item.id));
    for(const id of [...people.keys()])if(!present.has(id))remove(id);
    for(const item of list){
      let mate=people.get(item.id);
      if(!mate){
        const person=createPerson(street,{...LOOKS[item.id%LOOKS.length],phase:item.id%7});
        const tag=nameTag(item.name);person.group.add(tag);
        mate={person,tag,path:[]};people.set(item.id,mate);put(mate,item.place,item.x,item.z);
      }else if(mate.place!==item.place){
        const door=shopOf(item.place==='street'?mate.place:item.place);
        // Entra o sale por la puerta; si se perdió un tramo del recorrido, aparece en el lugar.
        if(item.place!=='street'&&mate.at==='street')mate.path=[{x:door.side*5.15,z:door.z},{x:door.side*7.4,z:door.z,to:item.place}];
        else if(item.place==='street'&&mate.at!=='street'){put(mate,'street',door.side*7.4,door.z);mate.path=[{x:door.side*5.15,z:door.z}];}
        else{mate.path=[];put(mate,item.place,item.x,item.z);}
        mate.arriveBy=performance.now()+5000;
      }
      Object.assign(mate,{place:item.place,x:item.x,z:item.z,yaw:item.yaw});
    }
  }
  let lastUpdate=performance.now();
  function update(viewer,viewerPlace){
    // Tiempo real: en una máquina lenta los compañeros no deben quedar atrasados.
    const now=performance.now(),dt=Math.min(1,(now-lastUpdate)/1000);lastUpdate=now;
    const near=[];
    for(const mate of people.values()){
      const group=mate.person.group,p=group.position;
      if(mate.path.length&&(now>mate.arriveBy||(viewerPlace===mate.place&&mate.at!==mate.place))){mate.path=[];if(mate.at!==mate.place)put(mate,mate.place,0,-5.5);}
      const step=mate.path[0];
      const goal=step??(mate.at===mate.place?mate:null);
      let moving=false;
      if(goal){
        const dx=goal.x-p.x,dz=goal.z-p.z,distance=Math.hypot(dx,dz);
        if(!step&&distance>14){p.x=goal.x;p.z=goal.z;}
        else if(distance>.04){
          const pace=Math.min(distance,THREE.MathUtils.clamp(distance*1.4,2.2,6.5)*dt);
          p.x+=dx/distance*pace;p.z+=dz/distance*pace;group.rotation.y=Math.atan2(dx,dz);moving=true;
        }else if(step){
          mate.path.shift();
          if(step.to)put(mate,step.to,0,-5.5);
        }else group.rotation.y=mate.yaw;
      }
      const distance=Math.hypot(p.x-viewer.x,p.z-viewer.z);
      const shown=mate.at===viewerPlace&&!PRIVATE.has(mate.at)&&distance<MAX_DISTANCE&&distance>.45;
      group.visible=false;
      if(shown)near.push({mate,distance,moving});
    }
    near.sort((a,b)=>a.distance-b.distance);
    for(const {mate,distance,moving} of near.slice(0,MAX_VISIBLE)){
      const size=THREE.MathUtils.clamp(distance/4,.45,1);mate.tag.scale.set(1.15*size,.264*size,1);mate.person.group.visible=true;posePerson(mate.person,performance.now()/1000,moving?1:0);}
  }
  return {
    sync,update,
    get count(){return people.size;},
    atDoor:shop=>[...people.values()].some(mate=>mate.at==='street'&&mate.path.length>0&&Math.hypot(mate.person.group.position.x-shop.side*7.4,mate.person.group.position.z-shop.z)<1.6),
    atCounter:place=>[...people.values()].filter(mate=>mate.place===place&&mate.z>1.6).map(mate=>mate.x)
  };
}
