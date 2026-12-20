(() => {
  const bar=document.querySelector('#formula-bar'), label=document.querySelector('#cell-label');
  if(!bar||!label)return;
  let selected=null;
  document.querySelectorAll('.formula-cell').forEach(cell=>{
    cell.addEventListener('focus',()=>{
      if(selected)selected.closest('td').classList.remove('selected');
      selected=cell;selected.closest('td').classList.add('selected');
      label.textContent=cell.dataset.cell;bar.disabled=false;bar.value=cell.value;
    });
    cell.addEventListener('input',()=>{if(selected===cell)bar.value=cell.value;});
  });
  bar.addEventListener('input',()=>{if(selected)selected.value=bar.value;});
})();
