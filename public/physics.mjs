// Colisión horizontal simplificada para personajes y objetos del barrio.
export function overlaps(x,z,r,object){
  return Math.abs(x-object.x)<object.halfX+r && Math.abs(z-object.z)<object.halfZ+r;
}
export function pedestrianShouldTurn(position,direction,other){
  return Math.abs(other.x-position.x)<.55 && Math.abs(other.z-position.z)<.75 && (other.z-position.z)*direction>0;
}
// La entrada ocurre solo al avanzar hacia el centro de una puerta.
export function shouldAutoEnter(shop,x,z,dx,dz){
  return Math.hypot(dx,dz)>0.00001 && shop.side*x>=5.05 && Math.abs(z-shop.z)<1.5;
}
// Objetos del exterior que invadirían el volumen del local en la vista transformada.
export function blocksInteriorView(bounds, foliage=false){
  const floor=foliage?0:.35;
  return bounds.max.y>floor&&bounds.min.y<5&&bounds.max.x> -5&&bounds.min.x<5&&bounds.max.z> -6&&bounds.min.z<8;
}
// Se deja una separación para que las copas no atraviesen las fachadas.
export function vegetationClearOfBuildings(x,z,radius,buildings){
  return !buildings.some(b=>Math.abs(x-b.x)<b.halfX+radius&&Math.abs(z-b.z)<b.halfZ+radius);
}
