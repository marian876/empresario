(() => {
  const body=document.querySelector('#ranking-rows'),empty=document.querySelector('#ranking-empty');
  if(!body)return;
  async function update(){
    try{
      const response=await fetch('group.php?json=1',{cache:'no-store'});if(!response.ok)return;
      const data=await response.json(),fragment=document.createDocumentFragment();
      data.rows.forEach((row,index)=>{
        const tr=document.createElement('tr');
        for(const value of [index+1,row.name,row.sold,'G. '+new Intl.NumberFormat('es-PY').format(row.profit)]){
          const td=document.createElement('td');td.textContent=String(value);tr.appendChild(td);
        }
        fragment.appendChild(tr);
      });
      body.replaceChildren(fragment);empty.hidden=data.rows.length>0;
      const body3d=document.querySelector('#ranking3d-rows'),empty3d=document.querySelector('#ranking3d-empty');
      if(body3d){const f=document.createDocumentFragment();(data.rows3d||[]).forEach((row,index)=>{const tr=document.createElement('tr');for(const value of [index+1,row.name,row.sold,'G. '+new Intl.NumberFormat('es-PY').format(row.profit)]){const td=document.createElement('td');td.textContent=String(value);tr.appendChild(td);}f.appendChild(tr);});body3d.replaceChildren(f);empty3d.hidden=(data.rows3d||[]).length>0;if(!data.rows3d?.length)empty3d.textContent='Todavía no hay estudiantes.';}

    }catch(error){/* El ranking conserva los últimos datos visibles hasta reconectar. */}
  }
  update();setInterval(update,5000);
})();
