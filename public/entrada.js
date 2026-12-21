const room=document.querySelector('#entry-room');
const launcher=document.querySelector('#enter-welcome');

function open(){
  room.hidden=false;
  launcher.hidden=true;
  document.querySelector('#close-welcome').focus();
}

function close(){
  room.hidden=true;
  launcher.hidden=false;
  launcher.focus();
}

launcher.addEventListener('click',open);
document.querySelector('#close-welcome').addEventListener('click',close);
document.addEventListener('keydown',event=>{
  if(event.key==='Escape'&&!room.hidden)close();
});
