import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import vm from 'node:vm';
let source=await readFile(new URL('../public/model3d-upload.mjs',import.meta.url),'utf8');
source=source.replace(/^import .*\n/gm,'');
class Element{constructor(){this.listeners={};this.value='';this.textContent='';this.hidden=false;this.disabled=false;this.files=[];}addEventListener(type,fn){this.listeners[type]=fn;}}
const ids=['model3d-file','model3d-upload','model3d-status','maker-url','model3d-preview'];const elements=Object.fromEntries(ids.map(id=>[id,new Element()]));elements['maker-url'].value='https://makerworld.com/en/models/123';elements['maker-url'].form={elements:{namedItem:()=>new Element()}};
const events={};const window={addEventListener:(name,fn)=>events[name]=fn};const document={querySelector:selector=>selector==='button[value="start"]'?null:elements[selector.slice(1)]};
class Dummy{constructor(){this.position={set(){}};}setPixelRatio(){}setSize(){}add(){}lookAt(){}render(){}}
const THREE={WebGLRenderer:Dummy,Scene:Dummy,PerspectiveCamera:Dummy,HemisphereLight:Dummy,DirectionalLight:Dummy};
const calls=[];let failure=false,delayed=false,release;
const fetch=async(url,options={})=>{const profile=options.body?.get?.('profile_id')||null;calls.push({url,action:options.body?.get?.('action')||null,profile});if(delayed&&options.body?.get?.('action')==='download'&&profile==='111')await new Promise(resolve=>release=resolve);if(failure)return {ok:false,json:async()=>({ok:false,error:'La conexión automática no está configurada.'})};if(url.startsWith('model3d.php'))return {ok:true,arrayBuffer:async()=>new ArrayBuffer(100)};return {ok:true,json:async()=>({ok:true,model:{id:'a'.repeat(48),format:'3mf'}})};};
const model=()=>({userData:{modelSize:[1,2,3]},scale:{setScalar(){}},position:{set(){},y:0},rotation:{y:0}});
vm.runInNewContext(source,{document,window,THREE,fetch,parsePrintModel:model,URLSearchParams,AbortController,requestAnimationFrame:()=>1,cancelAnimationFrame(){},devicePixelRatio:1});
await events['makerworld:profile']({detail:{url:'https://makerworld.com/en/models/123',profileId:'777',plate:'1',plates:1}});
assert.deepEqual(calls.map(x=>x.action),['download',null,'attach']);assert.match(elements['model3d-status'].textContent,/cargado automáticamente/);assert.equal(elements['model3d-preview'].hidden,false);
calls.length=0;await events['makerworld:profile']({detail:{url:'https://makerworld.com/en/models/123',profileId:'777',plate:'1',plates:2}});assert.equal(calls.length,0);assert.match(elements['model3d-status'].textContent,/varias placas/);
calls.length=0;delayed=true;const old=events['makerworld:profile']({detail:{url:'https://makerworld.com/en/models/123',profileId:'111',plate:'1',plates:1}});
await events['makerworld:profile']({detail:{url:'https://makerworld.com/en/models/123',profileId:'222',plate:'1',plates:1}});release();await old;assert.deepEqual(calls.filter(c=>c.action==='attach').map(c=>c.profile),['222'],'una descarga anterior no reemplaza el perfil nuevo');
failure=true;await events['makerworld:profile']({detail:{url:'https://makerworld.com/en/models/123',profileId:'777',plate:'1',plates:1}});assert.match(elements['model3d-status'].textContent,/no está configurada/);
console.log('Flujo automático de modelo, selección y errores: correcto');
