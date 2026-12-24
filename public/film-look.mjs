// Mirada de película animada: luz, formas blandas y colores compartidos por todo el juego.
import * as THREE from './vendor/three.module.js';
import {mergeGeometries} from './vendor/utils/BufferGeometryUtils.js';

// La luz «envuelve» los volúmenes con un borde tibio y el cielo dibuja un contorno claro.
// Se cambia una sola vez el sombreador común: no agrega pasadas ni costo por objeto.
const physical=THREE.ShaderLib.physical;
if(!physical.fragmentShader.includes('filmRim')){
  physical.fragmentShader=physical.fragmentShader
    .replace('#include <lights_physical_pars_fragment>',THREE.ShaderChunk.lights_physical_pars_fragment.replace(
      'reflectedLight.directDiffuse += irradiance * BRDF_Lambert',
      `vec3 filmWrap=vec3(.34,.20,.15);
	vec3 filmLight=saturate((dot(geometryNormal,directLight.direction)+filmWrap)/(1.+filmWrap))*directLight.color;
	reflectedLight.directDiffuse += filmLight * BRDF_Lambert`))
    .replace('#include <opaque_fragment>',`
	float filmRim=pow(1.-saturate(dot(normal,normalize(vViewPosition))),3.2);
	float filmUp=.5+.5*dot(normal,normalize((viewMatrix*vec4(0.,1.,0.,0.)).xyz));
	filmRim*=1.-smoothstep(.12,.5,length(fwidth(normal)));
	outgoingLight+=filmRim*filmUp*(1.-metalnessFactor)*mix(diffuseColor.rgb,vec3(1.,.93,.82),.35)*.42;
	#include <opaque_fragment>`);
}

export const ROUND_FONT="'Baloo 2','Fredoka','SF Pro Rounded',ui-rounded,'Arial Rounded MT Bold','Nunito',system-ui,sans-serif";
export const color=value=>new THREE.Color(value);

/** Caja de cantos blandos (44 triángulos): la luz dibuja un brillo en cada borde. */
export function softBox(w,h,d,r=Math.min(.05,Math.min(w,h,d)*.14)){
  const half=[w/2,h/2,d/2],position=[],normal=[],uv=[],index=[],id={};
  for(let axis=0;axis<3;axis++)for(const s of [-1,1])for(const a of [-1,1])for(const b of [-1,1]){
    const u=(axis+1)%3,v=(axis+2)%3,p=[0,0,0],n=[0,0,0];
    p[axis]=s*half[axis];p[u]=a*(half[u]-r);p[v]=b*(half[v]-r);n[axis]=s;
    const sign=[0,0,0];sign[axis]=s;sign[u]=a;sign[v]=b;
    id[axis+':'+sign.join()]=position.length/3;position.push(...p);normal.push(...n);
    uv.push(axis===0?(1-s*sign[2])/2:(1+(axis===2?s:1)*sign[0])/2,axis===1?(1-s*sign[2])/2:(1+sign[1])/2);
  }
  const at=(axis,sign)=>id[axis+':'+sign.join()];
  function tri(a,b,c){
    const P=i=>new THREE.Vector3().fromArray(position,i*3),pa=P(a);
    const n=P(b).sub(pa).cross(P(c).sub(pa));
    if(n.dot(pa.add(P(b)).add(P(c)))<0)index.push(a,c,b);else index.push(a,b,c);
  }
  const quad=(a,b,c,d)=>{tri(a,b,c);tri(b,d,c);};
  const put=(...pairs)=>{const s=[0,0,0];for(const [axis,value] of pairs)s[axis]=value;return s;};
  for(let axis=0;axis<3;axis++){
    const u=(axis+1)%3,v=(axis+2)%3;
    for(const s of [-1,1])quad(...[[-1,-1],[1,-1],[-1,1],[1,1]].map(([a,b])=>at(axis,put([axis,s],[u,a],[v,b]))));
    // Aristas paralelas a «axis», entre las caras u y v.
    for(const a of [-1,1])for(const b of [-1,1])quad(...[[u,-1],[v,-1],[u,1],[v,1]].map(([face,e])=>at(face,put([axis,e],[u,a],[v,b]))));
  }
  for(const a of [-1,1])for(const b of [-1,1])for(const c of [-1,1])tri(at(0,[a,b,c]),at(1,[a,b,c]),at(2,[a,b,c]));
  const g=new THREE.BufferGeometry();
  g.setAttribute('position',new THREE.Float32BufferAttribute(position,3));
  g.setAttribute('normal',new THREE.Float32BufferAttribute(normal,3));
  g.setAttribute('uv',new THREE.Float32BufferAttribute(uv,2));
  g.setIndex(index);return g;
}
/** Bolita con normales suaves; con detalle 0 alcanza para flores. */
export function blob(r,detail=1){
  const g=new THREE.IcosahedronGeometry(1,detail);g.setAttribute('normal',g.attributes.position.clone());return g.scale(r,r,r);
}

// Todo lo pintado comparte estos materiales: el color viaja en los vértices.
export const paints={
  soft:new THREE.MeshStandardMaterial({vertexColors:true,roughness:.82}),
  satin:new THREE.MeshStandardMaterial({vertexColors:true,roughness:.5}),
  gloss:new THREE.MeshPhysicalMaterial({vertexColors:true,roughness:.24,clearcoat:.6,clearcoatRoughness:.2}),
  glow:new THREE.MeshStandardMaterial({vertexColors:true,roughness:.6,emissive:'#ffb54d',emissiveIntensity:.55})
};

const helper=new THREE.Object3D();
/** Junta piezas de colores en una sola malla por tipo de pintura. */
export class Sculpture{
  constructor(){this.parts={};}
  add(geometry,tint,x=0,y=0,z=0,{rx=0,ry=0,rz=0,paint='soft',top=null,scale=null}={}){
    let g=geometry;
    for(const name of Object.keys(g.attributes))if(!['position','normal','color'].includes(name))g.deleteAttribute(name);
    if(!g.index)g.setIndex(Array.from({length:g.attributes.position.count},(_,i)=>i));
    if(!g.attributes.color){
      const n=g.attributes.position.count,data=new Float32Array(n*3),low=color(tint),high=top?color(top):low,c=new THREE.Color();
      g.computeBoundingBox();const {min,max}=g.boundingBox;
      for(let i=0;i<n;i++)c.copy(low).lerp(high,top?(g.attributes.position.getY(i)-min.y)/(max.y-min.y||1):0).toArray(data,i*3);
      g.setAttribute('color',new THREE.BufferAttribute(data,3));
    }
    helper.position.set(x,y,z);helper.rotation.set(rx,ry,rz,'YXZ');helper.scale.set(...(scale??[1,1,1]));helper.updateMatrix();
    g.applyMatrix4(helper.matrix);(this.parts[paint]??=[]).push(g);return this;
  }
  box(w,h,d,tint,x,y,z,options){return this.add(softBox(w,h,d,options?.r),tint,x,y,z,options);}
  tube(points,r,tint,options={}){
    const path=new THREE.CatmullRomCurve3(points.map(p=>new THREE.Vector3(...p)));
    return this.add(new THREE.TubeGeometry(path,options.steps??Math.max(6,points.length*4),r,options.sides??7),tint,0,0,0,options);
  }
  /** shade(posición) → multiplicador: simula la luz que no llega a los rincones. */
  geometries(shade=null){
    return Object.entries(this.parts).map(([paint,list])=>{
      const g=mergeGeometries(list);list.forEach(part=>part.dispose());
      if(shade){
        const p=g.attributes.position,c=g.attributes.color;
        for(let i=0;i<p.count;i++){const k=shade(p.getX(i),p.getY(i),p.getZ(i));c.setXYZ(i,c.getX(i)*k,c.getY(i)*(k*.96+.04*k*k),c.getZ(i)*(k*.9+.1));}
      }
      return {paint,geometry:g};
    });
  }
  meshes(shade){return this.geometries(shade).map(({paint,geometry})=>{const m=new THREE.Mesh(geometry,paints[paint]);m.receiveShadow=true;return m;});}
}

/** Muchas copias de un mismo objeto del barrio en una sola orden de dibujo. */
export function scatter(scene,sculpture,places,{shade,castShadow=true}={}){
  if(!places.length)return;
  for(const {paint,geometry} of sculpture.geometries(shade)){
    const mesh=new THREE.InstancedMesh(geometry,paints[paint],places.length);
    places.forEach(({x,y=0,z,turn=0,size=1},i)=>{helper.position.set(x,y,z);helper.rotation.set(0,turn,0);helper.scale.setScalar(size);helper.updateMatrix();mesh.setMatrixAt(i,helper.matrix);});
    mesh.castShadow=castShadow;mesh.receiveShadow=true;mesh.userData.scattered=true;scene.add(mesh);
  }
}

function paper(size,draw,repeat){
  const c=document.createElement('canvas');c.width=c.height=size;draw(c.getContext('2d'),size);
  const t=new THREE.CanvasTexture(c);t.wrapS=t.wrapT=THREE.RepeatWrapping;if(repeat)t.repeat.set(...repeat);t.anisotropy=8;return t;
}
function dice(seed){let s=seed;return()=>(s=(s*16807)%2147483647)/2147483647;}
/** Adoquines pintados: piedras redondeadas, cada una con su tono. */
export function cobbles(repeat){
  const tones=['#ead2b4','#e2c8ae','#eedabf','#dcc3b0','#e6ccba','#d9c6bb','#f0d8b6'];
  function lay(g,size,relief){
    const roll=dice(77),rows=10,h=size/rows;
    g.fillStyle=relief?'#000':'#c0a392';g.fillRect(0,0,size,size);
    for(let row=0;row<rows;row++){
      const widths=Array.from({length:6},()=>.8+roll()*.5),sum=widths.reduce((a,b)=>a+b);let x=(row%2)*size/12;
      for(const share of widths){
        const w=share/sum*size,tone=tones[Math.floor(roll()*tones.length)],gap=size*.007;
        for(const shift of [0,-size]){
          const px=x+shift+gap,py=row*h+gap,pw=w-2*gap,ph=h-2*gap;
          if(px>size||px+pw<0)continue;
          const light=g.createRadialGradient(px+pw*.42,py+ph*.36,ph*.1,px+pw/2,py+ph/2,pw*.72);
          if(relief){light.addColorStop(0,'#fff');light.addColorStop(.6,'#ddd');light.addColorStop(1,'#555');}
          else{light.addColorStop(0,color(tone).lerp(color('#fff6e4'),.42).getStyle());light.addColorStop(.62,tone);light.addColorStop(1,color(tone).multiplyScalar(.84).getStyle());}
          g.fillStyle=light;g.beginPath();g.roundRect(px,py,pw,ph,ph*.36);g.fill();
        }
        x+=w;
      }
    }
  }
  const map=paper(1024,(g,s)=>lay(g,s,false),repeat);map.colorSpace=THREE.SRGBColorSpace;
  return {map,bumpMap:paper(512,(g,s)=>lay(g,s,true),repeat)};
}
export function meadow(repeat){
  const map=paper(512,(g,size)=>{
    const roll=dice(5);g.fillStyle='#8ccb5e';g.fillRect(0,0,size,size);
    for(let i=0;i<900;i++){
      const x=roll()*size,y=roll()*size,r=5+roll()*13;g.fillStyle=['#7dbf55','#9ad768','#86c659','#a5dd72'][i%4]+'66';
      for(const dx of [0,-size,size])for(const dy of [0,-size,size]){g.beginPath();g.ellipse(x+dx,y+dy,r*.45,r,roll()*.5,0,7);g.fill();}
    }
  },repeat);map.colorSpace=THREE.SRGBColorSpace;return map;
}
/** Convierte un grupo hecho de muchas mallas de color liso en una malla por pintura. */
export function repaint(group,scale=null){
  const art=new Sculpture();
  for(const part of group.children.filter(o=>o.isMesh)){
    const m=part.material,paint=m.emissiveIntensity&&m.emissive?.getHex()?'glow':m.roughness<.4?'gloss':m.roughness<.62?'satin':'soft';
    part.updateMatrix();
    for(const flip of m.side===THREE.DoubleSide?[false,true]:[false]){
      const g=part.geometry.clone().applyMatrix4(part.matrix);if(scale)g.scale(...scale);
      if(flip){
        if(!g.index)g.setIndex(Array.from({length:g.attributes.position.count},(_,i)=>i));
        g.index.array.reverse();const n=g.attributes.normal;for(let i=0;i<n.count;i++)n.setXYZ(i,-n.getX(i),-n.getY(i),-n.getZ(i));
      }
      art.add(g,m.color,0,0,0,{paint});
    }
    part.removeFromParent();
  }
  group.add(...art.meshes());return group;
}

const GREENS=[['#2f8f4e','#7fd04f','#c9ee6a'],['#3f9a45','#97d84e','#e0f277'],['#2b8a5c','#62c564','#b5e96f']];
/** Árbol esponjoso: copas de hojitas pintadas que atrapan la luz de arriba. */
export function fluffyTree(variant,simple=false){
  const art=new Sculpture(),roll=dice(31+variant*17),[dark,mid,light]=GREENS[variant%GREENS.length].map(color);
  const lean=(variant-1)*.12;
  const trunk=(points,r,tint)=>{
    const path=new THREE.CatmullRomCurve3(points.map(p=>new THREE.Vector3(...p))),g=new THREE.TubeGeometry(path,8,r,8),p=g.attributes.position,v=new THREE.Vector3(),c=new THREE.Vector3();
    for(let ring=0;ring<=8;ring++){const t=ring/8;path.getPointAt(t,c);const k=1.35-.75*t+.75*(1-t)**6;for(let i=0;i<=8;i++){const n=ring*9+i;v.fromBufferAttribute(p,n).sub(c).multiplyScalar(k).add(c);p.setXYZ(n,v.x,v.y,v.z);}}
    g.computeVertexNormals();art.add(g,tint,0,0,0,{top:'#c98d62'});
  };
  trunk([[0,-.05,0],[.05,.7,.02],[lean*.6,1.5,0],[lean,2.5,0]],.14,'#8a5540');
  if(!simple){trunk([[.02,1.35,0],[-.3,1.9,.1],[-.5,2.4,.12]],.07,'#8a5540');trunk([[.03,1.5,0],[.3,2,-.1],[.5,2.45,-.12]],.065,'#8a5540');}
  const puffs=[[0,3.35,0,.86],[-.62,2.85,.12,.66],[.64,2.9,-.1,.68],[.08,2.72,.62,.6],[-.06,2.78,-.62,.62],[.34,3.72,.14,.5],[-.36,3.66,-.12,.52]];
  const tone=new THREE.Color(),paintLeaf=(ny,y,jitter)=>{
    const up=THREE.MathUtils.clamp(.42+ny*.42+(y-3)*.24+jitter,0,1);return tone.copy(dark).lerp(mid,Math.min(1,up*1.7)).lerp(light,Math.max(0,up-.55)*1.7);
  };
  const p=[],n=[],c=[],index=[],N=new THREE.Vector3(),T=new THREE.Vector3(),B=new THREE.Vector3(),V=new THREE.Vector3();
  puffs.forEach(([x,y,z,r],k)=>{
    const core=blob(r*.93,simple?1:2),q=core.attributes.position,data=[];
    for(let i=0;i<q.count;i++)paintLeaf(q.getY(i)/r,y+q.getY(i),-.09).toArray(data,i*3);
    core.setAttribute('color',new THREE.Float32BufferAttribute(data,3));art.add(core,null,x+lean,y,z);
    if(simple)return;
    const leaves=Math.round(230*r);
    for(let i=0;i<leaves;i++){
      const h=1-2*(i+.5)/leaves,a=i*2.39996+k,s=Math.sqrt(1-h*h);N.set(Math.cos(a)*s,h,Math.sin(a)*s);
      T.set(0,-1,0).addScaledVector(N,h).add(V.set(roll()-.5,(roll()-.5)*.6,roll()-.5)).normalize();B.crossVectors(N,T).normalize();
      const size=(.13+roll()*.08)*(h>.9?.55:1),o=p.length/3,jitter=(roll()-.5)*.3;
      const at=(t,b,lift)=>{V.set(x+lean,y,z).addScaledVector(N,r*.92+lift).addScaledVector(T,t*size).addScaledVector(B,b*size);p.push(V.x,V.y,V.z);V.copy(N).addScaledVector(T,t*.25).normalize();n.push(V.x,V.y,V.z);paintLeaf(N.y,y+N.y*r,jitter+t*.09).toArray(c,c.length);};
      at(-.7,0,.0);at(.1,-.5,.05);at(.1,.5,.05);at(1,0,.12);index.push(o,o+1,o+2,o+1,o+3,o+2);
    }
  });
  if(index.length){
    // Se orienta cada hojita hacia afuera.
    for(let i=0;i<index.length;i+=3){const P=j=>new THREE.Vector3().fromArray(p,index[i+j]*3),a=P(0),f=P(1).sub(a).cross(P(2).sub(a));if(f.dot(N.fromArray(n,index[i]*3))<0)[index[i+1],index[i+2]]=[index[i+2],index[i+1]];}
    const g=new THREE.BufferGeometry();g.setAttribute('position',new THREE.Float32BufferAttribute(p,3));g.setAttribute('normal',new THREE.Float32BufferAttribute(n,3));g.setAttribute('color',new THREE.Float32BufferAttribute(c,3));g.setIndex(index);art.add(g);
  }
  return art;
}
export function bush(){
  const art=new Sculpture();
  for(const [x,y,z,r] of [[0,.42,0,.52],[-.45,.3,.1,.38],[.46,.32,-.08,.4]])art.add(blob(r,2),'#3a9a50',x,y,z,{top:'#b4ea6c'});
  for(let i=0;i<9;i++)art.add(blob(.07,0),['#ff8fa8','#fff1b8','#ffffff'][i%3],Math.cos(i*2.4)*.5,.45+(i%4)*.1,Math.sin(i*2.4)*.34);
  return art;
}

/** Junta lo que nunca se mueve por separado; lo que tiene nombre o datos propios se respeta. */
export function settle(root){
  const buckets=new Map(),matrix=new THREE.Matrix4();
  const own=o=>o.name||o.userData.keep||'stockIndex' in o.userData||!o.visible;
  function gather(node,parent){
    for(const child of [...node.children]){
      child.updateMatrix();
      if(child.isMesh&&!child.isInstancedMesh&&!child.name&&child.visible&&!Array.isArray(child.material)&&!child.material.transparent&&!child.children.length){
        const g=child.geometry,key=[child.material.uuid,child.castShadow,child.receiveShadow,...Object.keys(g.attributes).sort()].join();
        if(!buckets.has(key))buckets.set(key,[]);
        buckets.get(key).push({child,world:matrix.multiplyMatrices(parent,child.matrix).clone()});
      }else if(child.type==='Group'){
        if(own(child))settle(child);else gather(child,parent.clone().multiply(child.matrix));
      }
    }
  }
  gather(root,new THREE.Matrix4());
  for(const list of buckets.values()){
    if(list.length<2)continue;
    const geometries=list.map(({child,world})=>{
      const g=child.geometry.clone();if(!g.index)g.setIndex(Array.from({length:g.attributes.position.count},(_,i)=>i));
      g.applyMatrix4(world);if(world.determinant()<0)g.index.array.reverse();return g;
    });
    const merged=mergeGeometries(geometries);geometries.forEach(g=>g.dispose());if(!merged)continue;
    const first=list[0].child,mesh=new THREE.Mesh(merged,first.material);mesh.castShadow=first.castShadow;mesh.receiveShadow=first.receiveShadow;
    list.forEach(({child})=>child.removeFromParent());root.add(mesh);
  }
}

/** Aclara y entibia el panorama del cielo para que acompañe la paleta. */
export function paintedSky(image){
  const c=document.createElement('canvas');c.width=2048;c.height=1024;const g=c.getContext('2d');g.drawImage(image,0,0,2048,1024);
  g.globalCompositeOperation='screen';let wash=g.createLinearGradient(0,0,0,560);
  wash.addColorStop(0,'#0f4a6e');wash.addColorStop(.55,'#2f6f86');wash.addColorStop(.85,'#a58a80');wash.addColorStop(1,'#ffdcb4');
  g.fillStyle=wash;g.fillRect(0,0,2048,1024);
  g.globalCompositeOperation='source-over';wash=g.createLinearGradient(0,430,0,540);wash.addColorStop(0,'#ffe9cf00');wash.addColorStop(1,'#ffe9cf');g.fillStyle=wash;g.fillRect(0,430,2048,594);
  const t=new THREE.CanvasTexture(c);t.colorSpace=THREE.SRGBColorSpace;t.mapping=THREE.EquirectangularReflectionMapping;return t;
}
