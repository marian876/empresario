// Compañeros del grupo que están jugando ahora: se los ve en la calle, entrando a los
// locales y esperando en la fila. El servidor informa posiciones; acá se suaviza el camino.
import * as THREE from './vendor/three.module.js';
import {createPerson,posePerson} from './neighborhood-people.mjs?v=pelicula-2';
import {avatarFor,avatarLook} from './avatar-look.mjs?v=1';

/** Cada cuánto se consulta si algún compañero cambió su avatar. */
const AVATAR_REFRESH=30000;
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

export const GESTURE_ICONS={wave:'👋',clap:'👏',cheer:'🎉',dance:'🎵'};
const icons={};
function gestureIcon(name){
  if(!icons[name]){
    const canvas=document.createElement('canvas');canvas.width=canvas.height=128;const g=canvas.getContext('2d');
    g.fillStyle='rgba(255,251,230,.96)';g.beginPath();g.arc(64,64,60,0,7);g.fill();g.font='76px system-ui';g.textAlign='center';g.textBaseline='middle';g.fillText(GESTURE_ICONS[name],64,70);
    const map=new THREE.CanvasTexture(canvas);map.colorSpace=THREE.SRGBColorSpace;icons[name]=new THREE.SpriteMaterial({map,depthWrite:false});
  }
  const sprite=new THREE.Sprite(icons[name]);sprite.scale.set(.42,.42,1);sprite.position.y=2.62;return sprite;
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
  let options=null,chosen={},askedAt=-Infinity,asking=false;
  const lookOf=id=>{const avatar=avatarFor(id,chosen[id]);return {key:JSON.stringify(avatar),look:avatarLook(avatar,options)};};
  /** Los avatares llegan aparte de las posiciones, que se piden todo el tiempo. */
  function askAvatars(){
    if(asking)return;
    asking=true;askedAt=performance.now();
    fetch('avatar.php?curso=1',{cache:'no-store'}).then(r=>r.ok?r.json():null).then(data=>{if(data){chosen=data.avatars;sync(latest);}}).catch(()=>{}).finally(()=>{asking=false;});
  }
  let latest=[];
  // Sin la respuesta del servidor igual se los ve, con el aspecto inicial.
  fetch('avatar-options.json?v=1').then(r=>r.json()).then(data=>{options=data;sync(latest);}).catch(()=>{});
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
    latest=list;
    if(list.length&&(performance.now()-askedAt>AVATAR_REFRESH||(options&&performance.now()-askedAt>3000&&list.some(item=>!people.has(item.id)))))askAvatars();
    if(!options)return;
    const present=new Set(list.map(item=>item.id));
    for(const id of [...people.keys()])if(!present.has(id))remove(id);
    for(const item of list){
      let mate=people.get(item.id);
      if(!mate){
        const {key,look}=lookOf(item.id),person=createPerson(street,{...look,phase:item.id%7});
        const tag=nameTag(item.name);person.group.add(tag);
        mate={person,tag,key,path:[]};people.set(item.id,mate);put(mate,item.place,item.x,item.z);
      }else dress(mate,item.id);
      if(mate.place&&mate.place!==item.place){
        const door=shopOf(item.place==='street'?mate.place:item.place);
        // Entra o sale por la puerta; si se perdió un tramo del recorrido, aparece en el lugar.
        if(item.place!=='street'&&mate.at==='street')mate.path=[{x:door.side*5.15,z:door.z},{x:door.side*7.4,z:door.z,to:item.place}];
        else if(item.place==='street'&&mate.at!=='street'){put(mate,'street',door.side*7.4,door.z);mate.path=[{x:door.side*5.15,z:door.z}];}
        else{mate.path=[];put(mate,item.place,item.x,item.z);}
        mate.arriveBy=performance.now()+5000;
      }
      Object.assign(mate,{place:item.place,x:item.x,z:item.z,yaw:item.yaw});
      if(item.gesture&&GESTURE_ICONS[item.gesture.name]&&item.gesture.at!==mate.gestureAt){
        mate.gestureAt=item.gesture.at;mate.gesture=item.gesture.name;mate.gestureUntil=performance.now()+3200;
        mate.icon?.removeFromParent();mate.icon=gestureIcon(mate.gesture);mate.person.group.add(mate.icon);
      }
    }
  }
  /** Cambia la ropa sin mover al compañero de donde está. */
  function dress(mate,id){
    const {key,look}=lookOf(id);if(key===mate.key)return;
    const old=mate.person.group,person=createPerson(old.parent,{...look,phase:id%7});
    person.group.position.copy(old.position);person.group.rotation.copy(old.rotation);person.group.add(mate.tag);if(mate.icon)person.group.add(mate.icon);old.removeFromParent();
    mate.person=person;mate.key=key;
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
          const pace=Math.min(distance,THREE.MathUtils.clamp(distance*1.4,2.2,9)*dt);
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
      const size=THREE.MathUtils.clamp(distance/4,.45,1);mate.tag.scale.set(1.15*size,.264*size,1);mate.person.group.visible=true;
      const acting=mate.gesture&&now<mate.gestureUntil;
      if(!acting&&mate.icon){mate.icon.removeFromParent();mate.icon=null;mate.gesture='';}
      posePerson(mate.person,now/1000,moving?1:0,0,acting&&!moving?mate.gesture:'');}
  }
  return {
    sync,update,
    get count(){return people.size;},
    atDoor:shop=>[...people.values()].some(mate=>mate.at==='street'&&mate.path.length>0&&Math.hypot(mate.person.group.position.x-shop.side*7.4,mate.person.group.position.z-shop.z)<1.6),
    atCounter:place=>[...people.values()].filter(mate=>mate.place===place&&mate.z>1.6).map(mate=>mate.x)
  };
}
