// Actualiza la tanda también cuando el panel está abierto o se visita directamente.
let bakeryChecking=false;
async function updateBakeryProgress(){
 if(bakeryChecking)return;bakeryChecking=true;
 try{
  const response=await fetch('index.php?place=map',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=tick&place=map',cache:'no-store'});
  if(!response.ok)return;const state=await response.json(),job=state.bakery_job;
  if(!job){location.reload();return;}
  const output=document.querySelector('#bakery-progress');if(output){const remaining=Math.max(0,Math.ceil(job.finish_at-(state.bakery_clock?.minutes??0)));output.textContent=`Tanda en preparación: faltan ${remaining} minutos del juego${state.bakery_clock?.speed===0?' (reloj pausado)':''}.`;}
 }catch(error){/* La próxima actualización vuelve a intentarlo. */}finally{bakeryChecking=false;}
}
updateBakeryProgress();setInterval(updateBakeryProgress,2000);
