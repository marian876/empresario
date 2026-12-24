import {overlaps} from './physics.mjs?v=locales-1';

export const kitchenIsland = {x:.48,z:1.36,halfX:1.03,halfZ:1.72,surface:1.10};
export const kitchenBaking = {x:-2.78,z:7.12,halfX:1.55,halfZ:.65,surface:.58};
export const kitchenWash = {x:2.38,z:7.17,halfX:2.15,halfZ:.59,surface:1.04};
export const kitchenCooling = {x:3.81,z:4.73,halfX:.53,halfZ:.66};
export const kitchenStaffRoute = [
    [kitchenIsland.x,3.43],[-1.15,3.43],[-1.15,-1.20],[0,-2.68],[0,-5.8]
];

export function kitchenBlocks(x,z) {
    return [kitchenIsland,kitchenBaking,kitchenWash,kitchenCooling]
        .some(fixture => overlaps(x,z,.27,fixture));
}

export function atKitchenIsland(x,z) {
    const side=Math.max(0,Math.abs(x-kitchenIsland.x)-kitchenIsland.halfX);
    const end=Math.max(0,Math.abs(z-kitchenIsland.z)-kitchenIsland.halfZ);
    return Math.hypot(side,end)<=.96;
}
