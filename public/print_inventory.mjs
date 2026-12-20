// Modelo visual derivado de la partida: no se inventa equipamiento ni existencias.
export function projectPrintInventory(state){
 const stock=Object.entries(state?.stock||{}).filter(([,item])=>Number(item?.grams)>0).map(([id,item])=>({id,grams:Number(item.grams)})).sort((a,b)=>a.id.localeCompare(b.id));
 const accessories=Object.entries(state?.accessories||{}).filter(([,item])=>Number(item?.qty)>0).map(([id,item])=>({id,quantity:Number(item.qty)})).sort((a,b)=>a.id.localeCompare(b.id));
 const groups=new Map();
 for(const item of state?.completed||[]){
  if(item?.sold)continue;
  const key=JSON.stringify([item?.name||'Producto',item?.filament||'',item?.model3d?.id||'']);
  if(!groups.has(key))groups.set(key,{name:item?.name||'Producto',filament:item?.filament||'',model3d:item?.model3d||null,count:0});
  groups.get(key).count++;
 }
 return {printer:state?.printer||null,stock,accessories,products:[...groups.values()]};
}
