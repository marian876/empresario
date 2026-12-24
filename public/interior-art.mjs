import * as THREE from './vendor/three.module.js';
import {kitchenIsland,kitchenBaking,kitchenWash,kitchenCooling} from './kitchen-layout.mjs?v=cocina-1';

const themes = {
    equipment:  {paint:'#225a52', runner:'#567355', stone:'#dbc5a7', walnut:'#adb1b9'},
    market:     {paint:'#5b6b3b', runner:'#828049', stone:'#e2c9aa', walnut:'#bbb8b5'},
    bakery:     {paint:'#7d8c72', stone:'#d1bdab', walnut:'#c7b9b4'},
    shop:       {paint:'#315d66', runner:'#6d8b84', stone:'#e5cbb0', walnut:'#b5adb7'},
    printers:   {paint:'#365b61', runner:'#5d7b79', stone:'#d6c7ae', walnut:'#adb0b4'},
    filaments:  {paint:'#40635a', runner:'#71835e', stone:'#dec8ad', walnut:'#b5b3b6'},
    workshop:   {paint:'#485b69', runner:'#64808a', stone:'#cebaa6', walnut:'#a9abb2'},
    accessories:{paint:'#714f46', runner:'#936649', stone:'#e5c6a6', walnut:'#b8b4b4'}
};

function surface(color, options = {}) {
    return new THREE.MeshStandardMaterial({color, roughness:.8, ...options});
}

const canvasTexture = canvas => {
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
};

let steelReflection;
function reflectedWindows() {
    if (steelReflection) return steelReflection;
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 128;
    const ctx = canvas.getContext('2d');
    const ambient = ctx.createLinearGradient(0, 0, 0, 128);
    ambient.addColorStop(0, '#8f8273');
    ambient.addColorStop(.48, '#c5baa6');
    ambient.addColorStop(1, '#493b32');
    ctx.fillStyle = ambient;
    ctx.fillRect(0, 0, 256, 128);
    ctx.fillStyle = '#fff7e2';
    ctx.fillRect(18, 30, 54, 36);
    ctx.fillRect(155, 27, 34, 19);
    ctx.fillStyle = '#719289';
    ctx.fillRect(87, 44, 40, 42);
    steelReflection = canvasTexture(canvas);
    steelReflection.mapping = THREE.EquirectangularReflectionMapping;
    return steelReflection;
}

export function interiorFittings({place, scene, box, cylinder, wood, plaster}) {
    const theme = themes[place];
    const cabinet = surface(theme.walnut, {map:wood, bumpMap:wood, bumpScale:.02});
    const shelf = surface('#c4c5c6', {map:wood, bumpMap:wood, bumpScale:.015});
    const darkwood = surface('#8d9396', {map:wood, bumpMap:wood, bumpScale:.022});
    const inset = surface('#778080', {map:wood});
    const paint = surface(theme.paint, {bumpMap:wood, bumpScale:.012});
    const wall = surface('#f5e2c6', {map:plaster, bumpMap:plaster, bumpScale:.013});
    const blackenedBrass = surface('#493b2f', {metalness:.34, roughness:.52});
    const lampLining = surface('#fff1c7', {emissive:'#e4af64', emissiveIntensity:.36});
    const bulb = new THREE.MeshBasicMaterial({color:'#fff5d4', toneMapped:false});
    const edge = surface('#eee0bc', {map:plaster});

    const tileCanvas = document.createElement('canvas');
    tileCanvas.width = tileCanvas.height = 384;
    const ctx = tileCanvas.getContext('2d');
    const stone = new THREE.Color(theme.stone);
    for (let row=0; row<4; row++) for (let column=0; column<4; column++) {
        const x = column*96, y = row*96;
        ctx.fillStyle = stone.clone().multiplyScalar(.49).getStyle();
        ctx.fillRect(x,y,96,96);
        const shade = stone.clone().multiplyScalar(.92+(row*9+column*7)%11*.011);
        const gradient = ctx.createLinearGradient(x,y,x+96,y+96);
        gradient.addColorStop(0,shade.clone().multiplyScalar(1.13).getStyle());
        gradient.addColorStop(.22,shade.getStyle());
        gradient.addColorStop(.85,shade.clone().multiplyScalar(.97).getStyle());
        gradient.addColorStop(1,shade.clone().multiplyScalar(.86).getStyle());
        ctx.fillStyle = gradient;
        ctx.fillRect(x+1,y+1,94,94);
    }
    const tile = canvasTexture(tileCanvas);
    tile.wrapS = tile.wrapT = THREE.RepeatWrapping;
    tile.repeat.set(3,4);
    tile.anisotropy = wood.anisotropy;
    const floor = surface('#faf1de', {map:tile, bumpMap:plaster, bumpScale:.011});

    function room() {
        box(0,-.1,1,10,.2,14,floor).receiveShadow = true;
        for (const side of [-1,1]) {
            box(side*5,2.5,1,.2,5,14,wall).receiveShadow = true;
            box(side*4.87,1.86,1,.09,3.72,13.96,paint).receiveShadow = true;
            box(side*4.80,.13,1,.14,.26,13.93,darkwood);
            box(side*4.83,3.76,1,.16,.075,13.95,cabinet);
            box(side*4.82,4.75,1,.24,.16,13.98,darkwood);
        }
        box(0,2.5,8,10,5,.2,wall).receiveShadow = true;
        box(0,5.10,1,10,.2,14,wall);
        box(0,.64,7.86,9.86,1.28,.10,paint).receiveShadow = true;
        box(0,1.31,7.82,9.87,.10,.17,cabinet);
        box(0,.15,7.82,9.88,.24,.16,darkwood);
        for (const x of [-3.1,0,3.1]) {
            box(x,4.77,1,.29,.27,13.98,cabinet);
            box(x,4.63,1,.34,.055,13.98,darkwood);
        }
        for (const z of [-5.68,-1.2,3.45,7.69]) {
            box(0,4.73,z,9.96,.34,.37,cabinet);
            box(0,4.55,z,9.96,.06,.42,darkwood);
        }
    }

    function runner() {
        const weave = surface(theme.runner, {bumpMap:plaster, bumpScale:.01});
        const stitched = surface(new THREE.Color(theme.runner).multiplyScalar(1.40), {bumpMap:plaster, bumpScale:.006});
        box(0,.014,-.64,2.36,.026,7.4,stitched).receiveShadow = true;
        box(0,.029,-.64,2.24,.012,7.28,weave).receiveShadow = true;
    }

    function counter() {
        box(0,.55,4.9,7.55,1.1,1.25,cabinet).castShadow = true;
        box(0,.08,4.85,7.60,.15,1.31,darkwood);
        box(0,1.07,4.9,7.78,.10,1.49,darkwood);
        box(0,1.16,4.9,7.86,.125,1.55,shelf).castShadow = true;
        for (let i=-2; i<=2; i++) {
            const x = i*1.49;
            box(x,.575,4.264,1.35,.85,.043,darkwood).receiveShadow = true;
            box(x,.575,4.23,1.22,.72,.043,shelf).receiveShadow = true;
            box(x,.575,4.198,1.12,.62,.033,inset).receiveShadow = true;
            box(x,.575,4.17,1.01,.53,.037,cabinet).receiveShadow = true;
        }
        for (const side of [-1,1]) {
            box(side*3.78,.57,4.9,.075,.83,1.04,darkwood);
            box(side*3.83,.57,4.9,.065,.70,.91,inset);
        }
    }

    function sideShelves(side) {
        box(side*4.61,2.13,1.41,.52,4.26,9.35,paint).receiveShadow = true;
        box(side*4.13,.19,1.4,1.30,.34,9.27,darkwood).receiveShadow = true;
        box(side*4.11,.39,1.4,1.34,.09,9.36,shelf);
        box(side*4.50,4.14,1.4,.75,.17,9.47,cabinet);
        for (const z of [-3.22,6.02]) {
            box(side*4.20,2.20,z,1.08,3.58,.105,cabinet).receiveShadow = true;
        }
        for (let row=0; row<4; row++) {
            const y=.65+row*.85;
            box(side*4.01,y,1.4,1.12,.11,9.16,shelf).receiveShadow = true;
            box(side*3.443,y-.025,1.4,.062,.13,9.21,cabinet).receiveShadow = true;
            for (const z of [-2.98,.9,4.75]) {
                box(side*4.38,y-.14,z,.37,.16,.082,darkwood);
            }
        }
    }

    function displayPedestal(x) {
        box(x,.49,-4.75,1.65,.97,.70,cabinet).receiveShadow = true;
        box(x,.08,-4.75,1.72,.15,.76,darkwood);
        box(x,1,-4.75,1.80,.10,.82,shelf).receiveShadow = true;
        box(x,.52,-4.38,1.37,.68,.045,darkwood);
        box(x,.52,-4.348,1.22,.54,.034,cabinet);
    }

    function plaque(lines) {
        const y=4.02,z=7.72;
        box(0,y,z,3.36,1.16,.16,darkwood);
        box(0,y,z-.081,3.21,1.02,.11,shelf);
        box(0,y,z-.15,3.11,.93,.053,inset);
        const canvas=document.createElement('canvas');
        canvas.width=896;canvas.height=272;
        const ctx=canvas.getContext('2d');
        ctx.textAlign='center';
        ctx.fillStyle='#fff2d2';
        ctx.font='bold 66px system-ui';
        ctx.fillText(lines[0],448,78,826);
        ctx.font='44px system-ui';
        ctx.fillText(lines[1],448,149,810);
        ctx.font='36px system-ui';
        ctx.fillStyle='#f5dbaf';
        ctx.fillText(lines[2],448,207,810);
        const sign=new THREE.Mesh(new THREE.PlaneGeometry(3.10,.93),new THREE.MeshBasicMaterial({
            map:canvasTexture(canvas),transparent:true,depthWrite:false,polygonOffset:true,polygonOffsetFactor:-2
        }));
        sign.position.set(0,y,z-.181);
        sign.rotation.y=Math.PI;
        scene.add(sign);
    }

    function pendant(x,z,drop) {
        const y=4.76-drop;
        const silhouette=[[0,.26],[.084,.26],[.084,.23],[.135,.20],[.185,.15],[.253,.08],[.316,-.02],[.355,-.08],[.357,-.105]];
        const shade=new THREE.Mesh(new THREE.LatheGeometry(silhouette.map(([r,h])=>new THREE.Vector2(r,h)),28),blackenedBrass);
        shade.position.set(x,y,z);
        scene.add(shade);
        cylinder(x,(y+4.94)/2,z,.018,.018,4.94-y,blackenedBrass);
        cylinder(x,4.90,z,.09,.09,.035,blackenedBrass);
        const lining=new THREE.Mesh(new THREE.CylinderGeometry(.347,.347,.016,28),lampLining);
        lining.position.set(x,y-.101,z);
        scene.add(lining);
        const glow=new THREE.Mesh(new THREE.SphereGeometry(.103,16,12),bulb);
        glow.position.set(x,y-.092,z);
        glow.scale.y=.68;
        scene.add(glow);
    }

    function lights() {
        for (const x of [-3.03,0,3.03]) pendant(x,.25,.89);
        for (const x of [-2.34,2.34]) pendant(x,3.48,.65);
        const fill=new THREE.HemisphereLight('#fff3de','#776148',1.56);
        const front=new THREE.DirectionalLight('#e3ecff',1.08);
        front.position.set(1.9,4.0,-7);
        scene.add(fill,front);
        const warm=new THREE.SpotLight('#ffe8c9',110,18,.96,.65,2);
        warm.position.set(0,4.48,-.6);
        warm.target.position.set(0,0,3.6);
        warm.castShadow=true;
        warm.shadow.mapSize.set(1024,1024);
        warm.shadow.camera.near=.3;
        warm.shadow.camera.far=15;
        warm.shadow.bias=-.00017;
        warm.shadow.normalBias=.025;
        scene.add(warm,warm.target);
        const back=new THREE.PointLight('#ffe1be',12,9,2);
        back.position.set(0,3.62,5.82);
        scene.add(back);
    }

    function decoration() {
        const terracotta=surface('#af694d',{roughness:.94}), soil=surface('#554333');
        const greens=['#687a40','#7e9050','#506939'].map(color=>surface(color));
        for (const side of [-1,1]) {
            const x=side*3.44,z=6.54;
            const y=1.18;
            box(x,.57,z,.57,1.12,.57,darkwood);
            box(x,1.14,z,.65,.13,.65,shelf);
            cylinder(x,y+.14,z,.23,.15,.28,terracotta);
            cylinder(x,y+.278,z,.24,.24,.055,terracotta);
            cylinder(x,y+.304,z,.21,.21,.026,soil);
            for(let i=0;i<9;i++){
                const angle=i*2.4+side*.6;
                const leaf=new THREE.Mesh(new THREE.SphereGeometry(.18,12,8),greens[i%3]);
                leaf.position.set(x+Math.cos(angle)*.14,y+.40+i*.038,z+Math.sin(angle)*.14);
                leaf.scale.set(.43,1.32,.28);
                leaf.rotation.set(.6,angle,-.72,'YXZ');
                scene.add(leaf);
            }
            box(side*2.9,3.16,7.782,.66,.5,.073,darkwood);
            box(side*2.9,3.16,7.735,.57,.39,.040,edge);
            for(const dy of [-.1,0,.1])box(side*2.9,3.16+dy,7.709,.39,.014,.01,cabinet);
        }
    }

    return {shelf,darkwood,paint,room,runner,counter,sideShelves,displayPedestal,plaque,lights,decoration};
}

export function kitchenDisplay(scene) {
    const steel = surface('#c4bdb0', {envMap:reflectedWindows(),envMapIntensity:.82,metalness:.63,roughness:.29});
    const polished = surface('#d6cfc0', {envMap:reflectedWindows(),envMapIntensity:1.12,metalness:.76,roughness:.22});
    const darkMetal = surface('#57554d', {metalness:.42,roughness:.48});
    const enamel = surface('#babcb1',{metalness:.27,roughness:.37});
    const glass = surface('#55483d',{transparent:true,opacity:.40,depthWrite:false,metalness:.37,roughness:.19,envMap:reflectedWindows(),envMapIntensity:.72});
    const seal = surface('#3e382e',{roughness:.94});
    const quartz = surface('#e9d9b4',{roughness:.45});
    const displayFill = surface('#3a423b',{roughness:.32});
    const displayDigits = new THREE.MeshBasicMaterial({color:'#9dc2ac'});
    const bowls = new THREE.LatheGeometry([
        [0,.02],[.09,.02],[.11,.04],[.13,.055],[.17,.1],[.195,.157],[.209,.205],
        [.216,.214],[.213,.224],[.201,.222],[.194,.19],[.176,.138],[.140,.091],
        [.09,.058],[0,.054]
    ].map(([x,y])=>new THREE.Vector2(x,y)),28);
    const smallKnob=new THREE.CylinderGeometry(.032,.036,.027,16).rotateX(Math.PI/2);
    const bowlRim=new THREE.TorusGeometry(.209,.008,7,26).rotateX(-Math.PI/2);
    const roundProfiles=new Map();

    function part(parent,geometry,material,x=0,y=0,z=0,shadow=false) {
        const mesh = new THREE.Mesh(geometry,material);
        mesh.position.set(x,y,z);
        mesh.castShadow = shadow;
        mesh.receiveShadow = true;
        parent.add(mesh);
        return mesh;
    }
    function rounded(w,h,d,r) {
        const key=[w,h,d,r].join(':');
        if(roundProfiles.has(key))return roundProfiles.get(key);
        const hw=w/2,hh=h/2;
        const face=new THREE.Shape();
        face.moveTo(-hw+r,-hh);
        face.lineTo(hw-r,-hh);
        face.quadraticCurveTo(hw,-hh,hw,-hh+r);
        face.lineTo(hw,hh-r);
        face.quadraticCurveTo(hw,hh,hw-r,hh);
        face.lineTo(-hw+r,hh);
        face.quadraticCurveTo(-hw,hh,-hw,hh-r);
        face.lineTo(-hw,-hh+r);
        face.quadraticCurveTo(-hw,-hh,-hw+r,-hh);
        const bevel=Math.min(.013,r*.34,d*.24);
        const geo=new THREE.ExtrudeGeometry(face,{depth:d-2*bevel,bevelEnabled:true,bevelSize:bevel,bevelThickness:bevel,bevelSegments:2,curveSegments:5});
        geo.translate(0,0,-d/2+bevel);
        roundProfiles.set(key,geo);
        return geo;
    }
    function box(parent,w,h,d,material,x,y,z) {
        part(parent,new THREE.BoxGeometry(w,h,d),material,x,y,z);
    }
    function assembly(x,y,z,angle=0) {
        const group=new THREE.Group();
        group.position.set(x,y,z);
        group.rotation.y=angle;
        scene.add(group);
        return group;
    }
    function basin(parent,x,y,z) {
        part(parent,bowls,steel,x,y,z,true);
        part(parent,bowlRim,polished,x,y+.22,z);
    }
    function bowl(x,y,z) {
        basin(scene,x,y,z);
    }

    function oven(x,y,z,angle=0,commercial=false) {
        const model=assembly(x,y,z,angle);
        const [w,h,d]=commercial?[1.68,1.83,.92]:[.66,.49,.42];
        const sill = d/2;
        const sideWidth=.080*w;
        const bottomBar= h*(commercial?.14:.19);
        const header=h*(commercial?.14:.07);
        const insetW=w*.80;
        const windowH=h-bottomBar-header;
        const windowY=bottomBar+windowH/2;
        // The housing has a recess so the glass reveals the oven racks.
        part(model,rounded(w,h,d*.77,.035),steel,0,h/2,-d*.115,true);
        box(model,w,bottomBar,.135,steel,0,bottomBar/2,sill-.063);
        box(model,w,header,.14,steel,0,h-header/2,sill-.062);
        for(const sign of [-1,1]){
            box(model,sideWidth,windowH,.14,steel,sign*(w-sideWidth)/2,windowY,sill-.064);
            for(const end of [-1,1])box(model,.13*w,h*.051,.12,darkMetal,sign*w*.32,h*.019,end*d*.32);
        }
        part(model,rounded(insetW,windowH*.89,.03,.036),seal,0,windowY,sill-.090);
        for(const offset of commercial?[-.23,-.08,.07,.22]:[-.082,-.018,.043]){
            box(model,insetW*.88,.013,.086,darkMetal,0,windowY+offset,sill-.063);
            box(model,insetW*.86,.005,.01,polished,0,windowY+offset+.008,sill-.023);
        }
        part(model,rounded(insetW*.98,windowH*.91,.013,.031),glass,0,windowY,sill+.002);
        const handleY=h-header*.94;
        part(model,rounded(w*.75,.035,.049,.013),polished,0,handleY,sill+.037);
        for(const sign of [-1,1])box(model,.036,.038,.056,darkMetal,sign*w*.32,handleY,sill+.035);
        if(commercial){
            part(model,rounded(w*.48,.115,.023,.024),displayFill,0,h-h*.075,sill+.011);
            for(let i=-1;i<=1;i++)box(model,.059,.010,.007,displayDigits,i*.075,h-h*.069,sill+.027);
            for(const sign of [-1,1])part(model,smallKnob,polished,sign*w*.34,h-h*.075,sill+.022);
        }else{
            for(const i of [-1,0,1]){
                part(model,smallKnob,i===0?darkMetal:polished,i*.15,bottomBar*.55,sill+.012);
                box(model,.006,.013,.003,i===0?quartz:darkMetal,i*.15,bottomBar*.55+.012,sill+.032);
            }
        }
    }

    function mixer(x,y,z,angle=0) {
        const model=assembly(x,y,z,angle);
        part(model,rounded(.54,.075,.40,.034),enamel,0,.045,0,true);
        part(model,rounded(.127,.355,.17,.047),darkMetal,-.173,.23,-.048,true);
        part(model,rounded(.453,.105,.215,.045),steel,-.006,.41,-.046,true);
        part(model,rounded(.22,.028,.196,.01),enamel,.035,.47,-.047);
        basin(model,.059,.077,.013);
        part(model,new THREE.CylinderGeometry(.018,.022,.10,11),polished,.059,.334,.028);
        for(let i=0;i<3;i++){
            const curve=new THREE.QuadraticBezierCurve3(new THREE.Vector3(0,.332,0),new THREE.Vector3(.068,.264,0),new THREE.Vector3(0,.228,0));
            const wire=part(model,new THREE.TubeGeometry(curve,9,.005,5,false),polished,.059,0,.028);
            wire.rotation.y=i*Math.PI*2/3;
        }
    }

    function trays(x,y,z) {
        const stand = assembly(x,y,z,Math.PI);
        for(const x of [-.45,.45])for(const z of [-.20,.20])box(stand,.045,1.35,.045,steel,x,.69,z);
        for(let i=0;i<5;i++){
            const y=.145+i*.245;
            box(stand,.92,.035,.46,polished,0,y,0);
            box(stand,.92,.021,.037,darkMetal,0,y+.027,.24);
        }
    }
    return {oven,mixer,bowl,trays};
}

export function kitchenFixtures({scene,box,cylinder,wood,plaster}) {
    const steel=surface('#c4cbc0',{
        envMap:reflectedWindows(),envMapIntensity:.62,metalness:.53,roughness:.40
    });
    const rim=surface('#becabe',{
        envMap:reflectedWindows(),envMapIntensity:.95,metalness:.65,roughness:.30
    });
    const recess=surface('#4e6158',{metalness:.45,roughness:.55});
    const sage=surface('#506b58',{roughness:.81});
    const cabinetEdge=surface('#72927b',{roughness:.8});
    const beech=surface('#dfcaa7',{map:wood,bumpMap:wood,bumpScale:.018});
    const iron=surface('#343d35',{metalness:.32,roughness:.54});
    const enamel=surface('#eae3d1',{roughness:.61});

    // Ceramic backsplash shared by the oven bay and the wash station.
    const ceramic=document.createElement('canvas');
    ceramic.width=480;ceramic.height=288;
    const ctx=ceramic.getContext('2d');
    ctx.fillStyle='#b9b4a2';ctx.fillRect(0,0,480,288);
    for(let row=0;row<6;row++)for(let col=-1;col<5;col++){
        const x=col*120+(row%2)*60,y=row*48;
        const tint=242-((col+1)*5+row*3)%8;
        const glaze=ctx.createLinearGradient(x,y,x,y+48);
        glaze.addColorStop(0,'#fcf5e6');
        glaze.addColorStop(.15,`rgb(${tint},${tint-6},${tint-17})`);
        glaze.addColorStop(.91,`rgb(${tint-4},${tint-11},${tint-21})`);
        glaze.addColorStop(1,'#d0c8b6');
        ctx.fillStyle=glaze;ctx.fillRect(x+1,y+1,118,46);
        ctx.fillStyle='#fffaf044';ctx.fillRect(x+3,y+2,114,2);
    }
    const wallTiles=canvasTexture(ceramic);
    wallTiles.wrapS=wallTiles.wrapT=THREE.RepeatWrapping;
    wallTiles.repeat.set(3,1.4);
    wallTiles.anisotropy=wood.anisotropy;
    const ceramicMaterial=surface('#fffbec',{map:wallTiles,bumpMap:plaster,bumpScale:.008,roughness:.39});
    box(0,2.03,7.784,9.76,2.04,.066,ceramicMaterial).receiveShadow=true;
    box(0,1.055,7.728,9.78,.128,.06,sage);
    box(0,3.054,7.736,9.78,.058,.071,cabinetEdge);

    // Central worktable with storage under the surface and clear aisles on both sides.
    const {x,z,halfX,halfZ,surface:workHeight}=kitchenIsland;
    box(x,workHeight-.044,z,2*halfX,.088,2*halfZ,steel).castShadow=true;
    box(x,workHeight-.057,z-halfZ*.53,2*halfX-.14,.145,halfZ-.19,beech).receiveShadow=true;
    box(x,workHeight-.057,z+halfZ-.036,2*halfX,.10,.072,rim);
    for(const side of [-1,1]){
        for(const end of [-1,1]){
            const px=x+side*(halfX-.11),pz=z+end*(halfZ-.11);
            box(px,.55,pz,.096,1.0,.096,steel).castShadow=true;
            cylinder(px,.037,pz,.062,.073,.073,iron);
        }
        box(x+side*(halfX-.11),.26,z,.076,.078,2*halfZ-.23,steel);
    }
    box(x,.31,z,2*halfX-.25,.07,2*halfZ-.19,steel).receiveShadow=true;
    box(x,.66,z+.64,2*halfX-.32,.61,1.75,sage).receiveShadow=true;
    for(const side of [-1,1]){
        for(const offset of [-.54,0,.54]){
            box(x+side*(halfX-.135),.67,z+.64+offset,.052,.50,.48,cabinetEdge);
            box(x+side*(halfX-.092),.79,z+.64+offset,.070,.04,.24,rim);
        }
    }
    for(const side of [-1,1]){
        box(side*3.94,.72,-4.26,.08,.30,.68,sage);
        box(side*3.89,.83,-4.26,.17,.04,.65,rim);
    }

    // Open pantry: purchased bags are positioned on these four actual shelves.
    for(const side of [-1,1]){
        box(side*4.52,1.42,.26,.11,2.66,6.77,sage).receiveShadow=true;
        for(const y of [.55,1.09,1.63,2.17]){
            box(side*4.04,y,.26,1.04,.087,6.76,beech).receiveShadow=true;
            box(side*3.512,y-.016,.26,.055,.090,6.82,steel);
        }
        for(const end of [-3.13,3.66]){
            for(const offset of [-.40,.37])box(side*(4.03+offset),1.36,end,.063,2.69,.065,iron);
        }
        box(side*4.05,2.69,.26,1.06,.09,6.85,steel);
        box(side*4.05,.18,.26,1.07,.15,6.85,sage);
    }

    // Fixed platform and extractor. The oven itself comes from the student's purchases.
    const baking=kitchenBaking;
    box(baking.x,baking.surface-.055,baking.z,2*baking.halfX,.11,2*baking.halfZ,steel).castShadow=true;
    for(const side of [-1,1])for(const end of [-1,1]){
        box(baking.x+side*(baking.halfX-.12),.245,baking.z+end*(baking.halfZ-.12),.082,.49,.082,steel);
    }
    box(baking.x,.16,baking.z,2*baking.halfX-.22,.058,2*baking.halfZ-.19,recess);
    const hoodGeometry=new THREE.CylinderGeometry(.50,1.0,.39,4).rotateY(Math.PI*.25).scale(1.91,1,.92);
    const hood=new THREE.Mesh(hoodGeometry,steel);
    hood.position.set(baking.x,3.21,7.21);hood.castShadow=true;scene.add(hood);
    box(baking.x,3.005,7.21,2.72,.10,1.30,rim);
    box(baking.x,2.952,7.18,2.52,.024,1.09,recess);
    for(let i=-5;i<=5;i++)box(baking.x+i*.19,2.941,7.18,.031,.019,.88,steel);
    box(baking.x,3.89,7.59,.57,1.10,.41,steel);
    box(baking.x+.86,3.008,6.56,.37,.047,.022,iron);
    for(let i=0;i<3;i++)cylinder(baking.x+.76+i*.09,3.00,6.54,.017,.017,.029,rim).rotation.x=Math.PI/2;

    // A recessed double sink, draining grooves, and a curved faucet.
    const wash=kitchenWash;
    box(wash.x,.43,wash.z,2*wash.halfX,.76,2*wash.halfZ,sage).castShadow=true;
    for(let i=0;i<4;i++){
        const px=wash.x-1.59+i*1.06;
        box(px,.56,wash.z-wash.halfZ-.012,.96,.70,.048,cabinetEdge);
        box(px,.80,wash.z-wash.halfZ-.056,.38,.045,.06,rim);
    }
    const rimHeight=wash.surface-.056,sinkX=wash.x+.15;
    box(wash.x,rimHeight,wash.z-.47,4.35,.108,.25,steel);
    box(wash.x,rimHeight,wash.z+.445,4.35,.108,.30,steel);
    box(sinkX-1.56,rimHeight,wash.z,1.48,.108,.69,steel);
    box(sinkX+1.28,rimHeight,wash.z,1.46,.108,.69,steel);
    box(sinkX-.135,rimHeight-.135,wash.z,1.46,.025,.67,recess);
    box(sinkX-.135,rimHeight-.062,wash.z,.047,.150,.665,steel);
    for(const edgeZ of [wash.z-.316,wash.z+.316])box(sinkX-.135,rimHeight-.062,edgeZ,1.46,.150,.042,steel);
    for(const bx of [sinkX-.50,sinkX+.23]){
        const drain=cylinder(bx,rimHeight-.119,wash.z,.07,.07,.022,iron);
        drain.receiveShadow=true;
    }
    for(let i=0;i<7;i++)box(sinkX+1.02+i*.105,wash.surface+.005,wash.z,.023,.012,.48,recess);
    cylinder(sinkX,rimHeight+.085,wash.z+.49,.072,.086,.061,rim);
    const faucet=new THREE.CatmullRomCurve3([
        new THREE.Vector3(sinkX,1.05,wash.z+.49),
        new THREE.Vector3(sinkX,1.45,wash.z+.49),
        new THREE.Vector3(sinkX,1.57,wash.z+.33),
        new THREE.Vector3(sinkX,1.46,wash.z+.16),
        new THREE.Vector3(sinkX,1.37,wash.z+.145)
    ]);
    scene.add(new THREE.Mesh(new THREE.TubeGeometry(faucet,22,.044,12,false),rim));
    for(const side of [-1,1]){
        cylinder(sinkX+side*.195,1.10,wash.z+.46,.058,.061,.11,rim);
        box(sinkX+side*.198,1.165,wash.z+.434,.041,.029,.139,steel);
    }
    box(4.48,1.86,7.67,.33,.52,.175,enamel);
    box(4.48,1.76,7.566,.22,.14,.048,recess);

    const cart=kitchenCooling;
    for(const side of [-1,1])for(const end of [-1,1]){
        const px=cart.x+side*(cart.halfX-.07),pz=cart.z+end*(cart.halfZ-.09);
        box(px,1.05,pz,.052,1.91,.052,steel);
        cylinder(px,.115,pz,.086,.086,.062,iron).rotation.z=Math.PI/2;
    }
    for(const y of [.46,.74,1.02,1.30,1.58,1.86]){
        for(const side of [-1,1])box(cart.x+side*.414,y,cart.z,.067,.034,1.17,steel);
    }
    box(cart.x,1.99,cart.z,1.03,.06,1.23,steel);
}
