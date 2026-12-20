import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import vm from 'node:vm';
const source=await readFile(new URL('../public/makerworld.js',import.meta.url),'utf8');
class Element{
 constructor(){this.value='';this.hidden=false;this.disabled=false;this.textContent='';this.options=[];this.listeners={};}
 addEventListener(type,callback){this.listeners[type]=callback;}
 replaceChildren(){this.options=[];}
 appendChild(option){this.options.push(option);}
}
async function load(profile){
 const ids=['maker-url','maker-fetch','maker-status','maker-preview','maker-image','maker-title','maker-profile','maker-profile-label','maker-details','maker-cover','maker-profile-info','maker-profile-id','maker-plate'];
 const elements=Object.fromEntries(ids.map(id=>[id,new Element()]));
 const fields=Object.fromEntries(['name','grams','grams2','grams3','grams4','hours','pieces','width','depth','height','filament','filament2','filament3','filament4'].map(id=>[id,new Element()]));
 for(const key of ['filament','filament2','filament3','filament4'])fields[key].options=[{value:''},{value:'pla_basic:blanco'}];
 const form=new Element();form.elements={namedItem:key=>fields[key]};elements['maker-url'].form=form;elements['maker-url'].value='https://makerworld.com/en/models/123-example';
 const model={title:'Modelo',cover:'',profiles:[profile],printer_selected:'N1'};
 const document={querySelector:s=>s==='button[value="start"]'?null:elements[s.slice(1)],createElement:()=>new Element()};
 vm.runInNewContext(source,{document,window:{dispatchEvent(){}},CustomEvent:class {constructor(type,options){this.type=type;this.detail=options?.detail;}},fetch:async()=>({ok:true,json:async()=>({ok:true,model})}),URL,AbortController,setTimeout,clearTimeout,Number,Math,Set});
 await elements['maker-fetch'].listeners.click();return {fields,elements};
}
const base={title:'perfil',printer:'A1 mini',plate:1,plates:1,profile_id:123,seconds:3600,grams:25,filaments:[{grams:25,type:'PLA',color:'#FFFFFF'}],default:true};
let result=await load(base);assert.equal(result.fields.grams.value,25);assert.equal(result.fields.hours.value,'1');assert.equal(result.fields.filament.value,'pla_basic:blanco');assert.match(result.elements['maker-status'].textContent,/25 g/);
result=await load({...base,seconds:null});assert.equal(result.fields.grams.value,25);assert.equal(result.fields.hours.value,'');assert.match(result.elements['maker-status'].textContent,/tiempo no publicado/);
result=await load({...base,grams:null});assert.equal(result.fields.grams.value,25);assert.equal(result.fields.hours.value,'1');assert.match(result.elements['maker-status'].textContent,/peso total no publicado/);
result=await load({...base,filaments:Array.from({length:5},()=>({grams:5,type:'PLA'}))});assert.equal(result.fields.grams.value,'');assert.match(result.elements['maker-status'].textContent,/más de cuatro filamentos/);
console.log('Formulario: importa tiempo y gramos disponibles y explica datos faltantes: correcto');
