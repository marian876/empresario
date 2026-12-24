// Traduce lo que eligió cada alumno a un personaje. Las opciones están en avatar-options.json,
// la misma lista que usa el servidor para validar.
const PLAIN={figure:'boy',hair:'sidePart',hairColor:'brown',skin:'tan',face:'smile',eyes:'brown',freckles:'no',lashes:'no',outfit:'shirt',top:'teal',legs:'pants',bottom:'navy',glasses:'no',bag:'no',earrings:'no',headband:'no',bow:'no'};
export const FALLBACKS=[
  {figure:'boy',hair:'sidePart',outfit:'longsleeve',bag:'yes'},
  {figure:'girl',hair:'bob',hairColor:'chestnut',skin:'fair',lashes:'yes',top:'orange',bottom:'jeans',earrings:'yes'},
  {figure:'boy',hair:'waves',hairColor:'black',skin:'brown',outfit:'jacket',top:'purple',bottom:'black'},
  {figure:'girl',hair:'bun',eyes:'green',lashes:'yes',outfit:'stripes',top:'red',bottom:'jeans'},
  {figure:'boy',hair:'buzz',hairColor:'black',skin:'brown',face:'calm',outfit:'jacket',top:'green',bottom:'brown'},
  {figure:'girl',hair:'pony',hairColor:'blond',skin:'light',eyes:'blue',freckles:'yes',top:'yellow',legs:'overalls',bottom:'jeans'},
  {figure:'girl',hair:'long',hairColor:'black',skin:'dark',lashes:'yes',top:'blue'},
  {figure:'boy',hair:'sidePart',hairColor:'red',skin:'light',eyes:'green',freckles:'yes',outfit:'stripes',top:'pink',bottom:'black',glasses:'yes'}
].map(look=>({...PLAIN,...look}));
/** Punto de partida al elegir Varón o Mujer; después se ajusta todo. */
export const STARTS={
  boy:{...PLAIN,hair:'fringe',outfit:'sport',top:'blue',legs:'shorts'},
  girl:{...PLAIN,figure:'girl',hair:'long',outfit:'dress',top:'purple',bottom:'jeans',bow:'yes',earrings:'yes'}
};
/** Opciones que se ofrecen primero para cada figura; las demás quedan en «Ver más». */
export const suggested=(option,figure)=>!option.for||option.for===figure;
export const avatarFor=(id,chosen)=>chosen??FALLBACKS[id%FALLBACKS.length];
export function avatarLook(avatar,options){
  const tone=part=>options[part].options[avatar[part]].color;
  return {exact:true,figure:avatar.figure,style:avatar.hair,hair:tone('hairColor'),skin:tone('skin'),eyes:tone('eyes'),
    smile:avatar.face!=='calm',freckles:avatar.freckles==='yes',lashes:avatar.lashes==='yes',
    outerwear:avatar.outfit,legs:avatar.legs,shirt:tone('top'),pants:tone('bottom'),
    extras:['glasses','bag','earrings','headband','bow'].filter(part=>avatar[part]==='yes')};
}
