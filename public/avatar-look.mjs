// Traduce lo que eligió cada alumno a un personaje. Las opciones están en avatar-options.json,
// la misma lista que usa el servidor para validar.
export const FALLBACKS=[
  {hair:'sidePart',hairColor:'brown',skin:'tan',face:'smile',eyes:'brown',outfit:'satchel',top:'teal',bottom:'navy',extra:'none'},
  {hair:'bob',hairColor:'chestnut',skin:'fair',face:'lashes',eyes:'brown',outfit:'shirt',top:'orange',bottom:'jeans',extra:'earrings'},
  {hair:'waves',hairColor:'black',skin:'brown',face:'smile',eyes:'brown',outfit:'jacket',top:'purple',bottom:'black',extra:'none'},
  {hair:'bun',hairColor:'brown',skin:'tan',face:'lashes',eyes:'green',outfit:'stripes',top:'red',bottom:'jeans',extra:'none'},
  {hair:'buzz',hairColor:'black',skin:'brown',face:'calm',eyes:'brown',outfit:'jacket',top:'green',bottom:'brown',extra:'none'},
  {hair:'pony',hairColor:'blond',skin:'light',face:'freckles',eyes:'blue',outfit:'overalls',top:'yellow',bottom:'jeans',extra:'none'},
  {hair:'long',hairColor:'black',skin:'dark',face:'lashes',eyes:'brown',outfit:'shirt',top:'blue',bottom:'navy',extra:'none'},
  {hair:'sidePart',hairColor:'red',skin:'light',face:'freckles',eyes:'green',outfit:'stripes',top:'pink',bottom:'black',extra:'glasses'}
];
export const avatarFor=(id,chosen)=>chosen??FALLBACKS[id%FALLBACKS.length];
export function avatarLook(avatar,options){
  const tone=part=>options[part].options[avatar[part]].color;
  return {exact:true,style:avatar.hair,hair:tone('hairColor'),skin:tone('skin'),eyes:tone('eyes'),
    smile:avatar.face!=='calm',freckles:avatar.face==='freckles',lashes:avatar.face==='lashes',
    outerwear:avatar.outfit,shirt:tone('top'),pants:tone('bottom'),extra:avatar.extra};
}
