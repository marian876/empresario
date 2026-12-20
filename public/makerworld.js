(() => {
  const url=document.querySelector('#maker-url'),button=document.querySelector('#maker-fetch'),status=document.querySelector('#maker-status');
  if(!url||!button||!status)return;
  const form=url.form,box=document.querySelector('#maker-preview'),image=document.querySelector('#maker-image'),title=document.querySelector('#maker-title'),select=document.querySelector('#maker-profile'),profileLabel=document.querySelector('#maker-profile-label'),details=document.querySelector('#maker-details'),cover=document.querySelector('#maker-cover');
  let timer=null,controller=null,model=null,requestVersion=0,lastUrl=url.value;
  const colors={negro:[30,30,30],blanco:[245,245,245],rojo:[220,45,45],azul:[45,90,200],verde:[45,155,90],amarillo:[235,200,40]};
  const field=name=>form.elements.namedItem(name);const profileInfo=document.querySelector('#maker-profile-info'),profileId=document.querySelector('#maker-profile-id'),plateId=document.querySelector('#maker-plate');
  function invalidateQuote(){const start=document.querySelector('button[value="start"]');if(start&&!start.disabled){start.disabled=true;start.insertAdjacentText('afterend',' Volvé a calcular para aplicar los cambios.');}}
  form.addEventListener('input',invalidateQuote);form.addEventListener('change',invalidateQuote);
  function resetPreview(){model=null;cover.value='';profileInfo.value='';profileId.value='';plateId.value='';window.businessMakerProfile=null;window.dispatchEvent(new CustomEvent('makerworld:clear'));box.hidden=true;profileLabel.hidden=true;details.textContent='';select.replaceChildren();}
  function formatTime(seconds){if(!Number.isFinite(seconds)||seconds<=0)return 'tiempo no publicado';const s=Math.round(seconds),h=Math.floor(s/3600),m=Math.floor(s%3600/60),r=s%60;return [h?`${h} h`:'',m?`${m} min`:'',r?`${r} s`:''].filter(Boolean).join(' ');}
  function optionFor(material,used){
    const type=String(material.type||'').toLowerCase(),hex=material.color;
    const target=hex?hex.match(/[0-9a-f]{2}/ig)?.map(n=>parseInt(n,16)):null;
    let best=null,bestScore=Infinity;
    for(const option of field('filament').options){
      if(!option.value||used.has(option.value))continue;
      const [kind,color]=option.value.split(':');
      if(type.includes('petg')&&!kind.startsWith('petg'))continue;
      if(type.includes('pla')&&!kind.startsWith('pla'))continue;
      const rgb=colors[color];let score=0;
      if(target?.length===3&&rgb)score=target.reduce((sum,n,i)=>sum+(n-rgb[i])**2,0);
      if(type.includes('matte')&&!kind.includes('matte'))score+=15000;
      if(type.includes('silk')&&!kind.includes('silk'))score+=15000;
      if(score<bestScore){best=option.value;bestScore=score;}
    }
    // Si no hay una bobina cercana, pedimos que el alumno la elija o la compre.
    return bestScore<=12000?best:null;
  }
  function applyProfile(){
    if(!model)return;const profile=model.profiles[Number(select.value)];if(!profile)return;
    const slots=(profile.filaments||[]).filter(x=>x.grams>0),name=String(profile.printer||'impresora del perfil');
    profileId.value=profile.profile_id>0?String(profile.profile_id):'';plateId.value=profileId.value&&profile.plate>0?String(profile.plate):'';
    window.businessMakerProfile={url:url.value.trim(),profileId:profileId.value,plate:plateId.value,plates:profile.plates};
    window.dispatchEvent(new CustomEvent('makerworld:profile',{detail:window.businessMakerProfile}));
    const weight=Number.isFinite(profile.grams)&&profile.grams>0?`${profile.grams} g`:'peso total no publicado';
    const notes=[`${name} · placa ${profile.plate} de ${profile.plates} · ${formatTime(profile.seconds)} · ${weight} en total.`];
    profileInfo.value=`${profile.title} · ${name} · placa ${profile.plate} · ${formatTime(profile.seconds)} · ${weight}`;
    field('hours').value=profile.seconds>0?(profile.seconds/3600).toFixed(6).replace(/0+$/,'').replace(/\.$/,''):'';
    if(!(profile.seconds>0))notes.push('MakerWorld no informa el tiempo para esta placa; ingresalo desde Bambu Studio.');
    field('pieces').value='';
    if(slots.length>4){
      for(let n=1;n<=4;n++){field('grams'+(n===1?'':n)).value='';field('filament'+(n===1?'':n)).value='';}
      notes.push(`Este perfil informa ${slots.length} filamentos. El taller admite hasta cuatro por impresión; elegí otro perfil o cargá un cálculo manual.`);
      details.textContent=notes.join(' ');status.textContent=`El perfil publica ${weight} y ${formatTime(profile.seconds)}, pero usa más de cuatro filamentos. Elegí otro perfil o ingresá los datos manualmente.`;return;
    }
    let amounts=slots.map(x=>x.grams);
    if(!amounts.length){amounts=profile.grams>0?[profile.grams]:[];notes.push(profile.grams>0?'El perfil informa el peso total, pero no el detalle por color.':'MakerWorld no informa los gramos para esta placa; ingresalos desde Bambu Studio.');}
    else {
      const sum=amounts.reduce((a,b)=>a+b,0),difference=profile.grams>0?Math.round((profile.grams-sum)*1000)/1000:0;if(!(profile.grams>0))notes.push('El total de la placa no está publicado; se cargaron los gramos disponibles por filamento.');
      if(difference>0.01){amounts[0]=Math.round((amounts[0]+difference)*1000)/1000;notes.push(`Se asignaron ${difference} g adicionales al primer material para conservar el total de la placa.`);}
      else if(difference < -0.1)notes.push('La suma por colores difiere del total publicado; revisá las cantidades en MakerWorld.');
    }
    const used=new Set();let missing=false;
    for(let n=1;n<=4;n++){
      const suffix=n===1?'':String(n),grams=field('grams'+suffix),choice=field('filament'+suffix),item=slots[n-1];
      grams.value=amounts[n-1]??(n===1?'':0);if(n>1)choice.required=Boolean(amounts[n-1]);
      if(amounts[n-1]){
        const match=item?optionFor(item,used):null;
        if(match&&[...choice.options].some(o=>o.value===match)){choice.value=match;used.add(match);}
        else {choice.value='';missing=true;}
      }else choice.value='';
    }
    if(slots.length>1)notes.push(`La placa usa ${slots.length} colores; el juego requiere AMS lite y una bobina por color.`);
    if(missing)notes.push('Seleccioná o comprá las bobinas correspondientes; los gramos ya están cargados.');
    notes.push('Los datos corresponden a esta placa y perfil; confirmá la cantidad de piezas antes de calcular.');
    details.textContent=notes.join(' ');
    status.textContent=`Datos de MakerWorld: ${weight} y ${formatTime(profile.seconds)} para ${name}, placa ${profile.plate}. Completá los datos que falten y revisá las bobinas.`;
  }
  async function lookup(){
    clearTimeout(timer);const link=url.value.trim();if(!link)return;invalidateQuote();
    const version=++requestVersion;if(controller)controller.abort();controller=new AbortController();resetPreview();status.textContent='Consultando MakerWorld…';button.disabled=true;
    try{
      const r=await fetch('makerworld.php?url='+encodeURIComponent(link),{signal:controller.signal,cache:'no-store'}),json=await r.json();
      if(version!==requestVersion)return;if(!r.ok||!json.ok)throw Error(json.error||'No se pudieron consultar los datos.');
      model=json.model;field('name').value=model.title;
      if(model.cover){cover.value=model.cover;image.src='makerworld.php?image='+encodeURIComponent(model.cover);image.hidden=false;}else{cover.value='';image.hidden=true;}
      title.textContent=model.title;box.hidden=false;
      if(!model.profiles.length){field('grams').value='';field('hours').value='';field('pieces').value='';status.textContent='La imagen está disponible, pero no encontramos una placa con tiempo y gramos para tu impresora. Completá esos datos manualmente.';return;}
      const parsedLink=new URL(link),requested=parsedLink.searchParams.get('profileId')||(parsedLink.hash.match(/^#profileId-?(\d+)$/i)||[])[1];let chosen=-1;
      model.profiles.forEach((p,i)=>{const opt=document.createElement('option');opt.value=String(i);opt.textContent=`${p.title} · ${p.printer} · placa ${p.plate} · ${formatTime(p.seconds)} · ${p.grams>0?p.grams+' g':'peso no publicado'}`;select.appendChild(opt);if(chosen<0 && requested && (String(p.source_profile_id)===requested||String(p.profile_id)===requested||String(p.instance_id)===requested))chosen=i;});
      const requestedUnavailable=Boolean(requested&&chosen<0);if(chosen<0){chosen=model.profiles.findIndex(p=>p.default&&p.grams>0&&p.seconds>0);if(chosen<0)chosen=model.profiles.findIndex(p=>p.grams>0&&p.seconds>0);if(chosen<0)chosen=0;}select.value=String(chosen);profileLabel.hidden=false;applyProfile();
      if(requestedUnavailable)status.textContent+=' El perfil del enlace no tiene datos para tu impresora; se seleccionó otro compatible.';else if(!model.printer_selected)status.textContent+=' Todavía no tenés impresora: comprobá la compatibilidad antes de producir.';
    }catch(e){if(e.name!=='AbortError'&&version===requestVersion)status.textContent=e.message||'No se pudo consultar MakerWorld. Podés ingresar los datos manualmente.';}
    finally{if(version===requestVersion)button.disabled=false;}
  }
  button.addEventListener('click',lookup);select.addEventListener('change',applyProfile);
  url.addEventListener('input',()=>{
    if(url.value!==lastUrl){lastUrl=url.value;requestVersion++;if(controller)controller.abort();resetPreview();button.disabled=false;for(const key of ['grams','hours','pieces'])field(key).value='';for(let n=2;n<=4;n++){field('grams'+n).value=0;field('filament'+n).value='';field('filament'+n).required=false;}field('filament').value='';status.textContent='Pegá un enlace de MakerWorld para consultar el modelo.';const start=document.querySelector('button[value="start"]');if(start)start.disabled=true;}
    clearTimeout(timer);if(/^https:\/\/(?:www\.)?makerworld\.com\//i.test(url.value.trim()))timer=setTimeout(lookup,500);
  });
  url.addEventListener('paste',()=>{clearTimeout(timer);timer=setTimeout(lookup,500);});
})();
