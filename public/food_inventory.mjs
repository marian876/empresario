// Cada objeto visible representa una unidad real; el resto permanece en depósito.
export const INGREDIENT_IDS = ['harina_basica','harina_selecta','azucar_basica','azucar_selecta','manteca_basica','manteca_selecta','Ingredientes'];
function quantity(value){const number=Number(value);return Number.isFinite(number)?Math.max(0,Math.floor(number)):0;}
export function projectFoodInventory(state){
 const materials={};for(const id of INGREDIENT_IDS)materials[id]=quantity(state?.materials?.[id]?.quantity ?? state?.materials?.[id]);
 return {units:quantity(state?.units),materials,equipment:state?.equipment||{},oven:state?.oven==='efficient'?'efficient':state?.oven==='basic'?'basic':null};
}
export function applyFoodInventory(root,state){
 if(!root)return;const inventory=projectFoodInventory(state);
 const shop=root.getObjectByName('shop-food-inventory');if(shop)for(const item of shop.children){if(Number.isInteger(item.userData?.stockIndex))item.visible=item.userData.stockIndex<inventory.units;}
 const kitchen=root.getObjectByName('kitchen-food-inventory');if(kitchen)for(const item of kitchen.children){const id=item.userData?.ingredient;if(id && Number.isInteger(item.userData.stockIndex))item.visible=item.userData.stockIndex<(inventory.materials[id]||0);}
 for(const name of ['bowl','tray','spatula','mitts','scale','whisk','mixer','pot']){const object=root.getObjectByName('kitchen-equipment-'+name);if(object)object.visible=!!inventory.equipment[name];}
 for(const name of ['basic','efficient']){const oven=root.getObjectByName('kitchen-oven-'+name);if(oven)oven.visible=inventory.oven===name;}
}
