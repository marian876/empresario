import * as THREE from './vendor/three.module.js';
import {STLLoader} from './vendor/loaders/STLLoader.js';
import {ThreeMFLoader} from './vendor/loaders/3MFLoader.js';

// La altura de impresión de STL y 3MF es Z; la ciudad usa Y como vertical.
export function parsePrintModel(bytes,format){
 let object;
 try{
  if(format==='stl'){
   const geometry=new STLLoader().parse(bytes);
   object=new THREE.Mesh(geometry,new THREE.MeshStandardMaterial({color:0xf1c65c,roughness:.55,metalness:.05,vertexColors:!!geometry.hasColors}));
  }else if(format==='3mf')object=new ThreeMFLoader().parse(bytes);
  else throw new Error('Formato 3D no compatible.');
 }catch(error){throw new Error('No se pudo interpretar el archivo 3D. Probá exportarlo nuevamente como STL o 3MF.');}
 if(!object)throw new Error('No se pudo leer el modelo.');
 object.rotation.x=-Math.PI/2;object.updateMatrixWorld(true);
 let vertices=0;object.traverse(child=>{if(child.isMesh){vertices+=child.geometry?.attributes?.position?.count||0;}});
 if(!vertices||vertices>3000000)throw new Error('El modelo está vacío o tiene demasiadas caras.');
 const bounds=new THREE.Box3().setFromObject(object),size=bounds.getSize(new THREE.Vector3());
 if(!Number.isFinite(size.x+size.y+size.z)||Math.max(size.x,size.y,size.z)<=0)throw new Error('Las medidas del modelo no son válidas.');
 const root=new THREE.Group();root.add(object);object.position.set(-(bounds.min.x+bounds.max.x)/2,-bounds.min.y,-(bounds.min.z+bounds.max.z)/2);
 root.updateMatrixWorld(true);
 const normalizedBounds=new THREE.Box3().setFromObject(root);root.userData.modelHeight=size.y;root.userData.modelSize=size.toArray();
 return root;
}
export function fitPrintModel(model){
 const [x,y,z]=model.userData.modelSize;const factor=Math.min(.82/Math.max(x,.00001),.70/Math.max(y,.00001),.65/Math.max(z,.00001));
 model.scale.setScalar(factor);model.position.y=.23;model.userData.printHeight=y*factor;return model;
}

// Las medidas 3MF usan la unidad declarada en el modelo raíz. STL no declara unidades.
export async function estimateModelDimensions(model,format,bytes){
 let factor=1,assumption='STL no declara unidades; se asumieron milímetros.';
 if(format==='3mf'){
  const {unzipSync,strFromU8}=await import('./vendor/libs/fflate.module.js');
  const files=unzipSync(new Uint8Array(bytes)),rootKeys=Object.keys(files).filter(k=>/^3d\/[^/]+\.model$/i.test(k));
  if(rootKeys.length!==1)return null;
  const xml=strFromU8(files[rootKeys[0]]),tag=xml.match(/<(?:[\w.-]+:)?model\b[^>]*>/i)?.[0];if(!tag)return null;
  const unit=(tag.match(/\bunit\s*=\s*['"]([^'"]+)['"]/i)?.[1]||'millimeter').toLowerCase();
  const factors={micron:.001,millimeter:1,centimeter:10,inch:25.4,foot:304.8,meter:1000};
  if(!(unit in factors))return null;factor=factors[unit];assumption=`Unidad declarada en el 3MF: ${unit}.`;
 }
 const [width,height,depth]=model.userData.modelSize.map(n=>n*factor);
 if(![width,height,depth].every(n=>Number.isFinite(n)&&n>0&&n<=1000))return null;
 const rounded=n=>Math.max(1,Math.ceil(n-1e-7));
 return {width:rounded(width),depth:rounded(depth),height:rounded(height),assumption};
}
