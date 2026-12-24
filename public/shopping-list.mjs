const panel=document.querySelector('#shopping-list');
const toggle=document.querySelector('#shopping-list-toggle');
const body=document.querySelector('#shopping-list-body');
const count=document.querySelector('#shopping-list-count');
const PLACES={equipment:'🛠 Tienda de equipos',market:'🧺 Mercado'};
const STORAGE='empresario-lista-minimizada';
const money=value=>'G. '+new Intl.NumberFormat('es-PY').format(value);
const narrow=matchMedia('(max-width:800px)');
let drawn='';

function remembered(){try{return localStorage.getItem(STORAGE);}catch{return null;}}
function setMinimized(minimized,remember=false){
  panel.classList.toggle('is-minimized',minimized);
  toggle.setAttribute('aria-expanded',String(!minimized));
  toggle.title=minimized?'Mostrar la lista de compras (L)':'Minimizar la lista de compras (L)';
  if(remember)try{localStorage.setItem(STORAGE,minimized?'1':'0');}catch{}
}
function element(tag,className,text){
  const node=document.createElement(tag);
  if(className)node.className=className;
  if(text!==undefined)node.textContent=text;
  return node;
}
function draw(list,cash){
  body.replaceChildren();
  for(const [place,label] of Object.entries(PLACES)){
    const items=list.items.filter(item=>item.place===place);
    if(!items.length)continue;
    body.append(element('h3','',label));
    const ul=element('ul');
    for(const item of items){
      const li=element('li','is-'+item.status);
      li.append(element('i','',item.status==='done'?'✓':item.status==='cart'?'🛒':''));
      li.append(element('span','',item.name));
      li.append(element('small','',item.status==='done'?'listo':item.status==='cart'?'en el carrito':money(item.price)));
      ul.append(li);
    }
    body.append(ul);
  }
  const inCart=list.items.some(item=>item.status==='cart'),toFind=list.items.some(item=>item.status==='pending');
  if(list.missing)body.append(element('p','shopping-list-total','Te falta pagar '+money(list.total)));
  let next='';
  if(list.other_oven)next='Ya tenés otro horno ('+list.other_oven+'). Elegilo en la planilla.';
  else if(list.missing&&list.total>cash)next='⚠ No te alcanza el dinero. Probá otra combinación en la planilla.';
  else if(inCart&&!toFind)next='Pagá tu carrito con la tecla C.';
  if(list.outdated)body.append(element('p','shopping-list-next','Cambiaste algo de la planilla. Guardala otra vez para actualizar la lista.'));
  if(next)body.append(element('p','shopping-list-next',next));
}
export function toggleShoppingList(){if(!panel.hidden)setMinimized(!panel.classList.contains('is-minimized'),true);}
/** Recibe el estado del servidor; sin planilla guardada o sin pendientes, el panel no se muestra. */
export function updateShoppingList(state,visible){
  const list=visible&&state.shopping_list?.missing?state.shopping_list:null,wasHidden=panel.hidden;
  panel.hidden=!list;
  if(!list){drawn='';return;}
  if(wasHidden){const saved=remembered();setMinimized(saved===null?narrow.matches:saved==='1');}
  const signature=JSON.stringify([list,list.total>state.cash]);
  if(signature===drawn)return;
  drawn=signature;
  count.textContent=String(list.missing);
  count.setAttribute('aria-label',list.missing+' pendientes');
  draw(list,state.cash);
}
toggle.addEventListener('click',toggleShoppingList);
