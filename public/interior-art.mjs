// Interiores de película: colores alegres, bordes redondeados y luz de tarde. Todo color liso,
// para que cada local se arme en pocas órdenes de dibujo.
import * as THREE from './vendor/three.module.js';
import {ROUND_FONT,blob,softBox} from './film-look.mjs?v=1';
import {kitchenIsland,kitchenBaking,kitchenWash,kitchenCooling} from './kitchen-layout.mjs?v=cocina-1';

const themes = {
    equipment:  {paint:'#43b3ae', wall:'#fff0d6', accent:'#ff8661', cabinet:'#2f9c9b', floor:['#fff3df','#f8cfa8']},
    market:     {paint:'#7cc05c', wall:'#fff3d4', accent:'#ff7a5c', cabinet:'#5faa49', floor:['#fff5e0','#f6d79c']},
    bakery:     {paint:'#8fd6c5', wall:'#fff2dc', accent:'#ff8f70', cabinet:'#5fbfae', floor:['#fff6e8','#bfe4da']},
    shop:       {paint:'#5aa7e0', wall:'#fff1da', accent:'#ffc145', cabinet:'#3f8bcb', floor:['#fff5e4','#f5cdb0']},
    printers:   {paint:'#8d7be0', wall:'#f7f0ff', accent:'#ffc145', cabinet:'#7362cc', floor:['#fbf5ff','#d5cbf4']},
    filaments:  {paint:'#ff9a5c', wall:'#fff3df', accent:'#35b0a8', cabinet:'#ef7f42', floor:['#fff6e6','#fbd3b0']},
    workshop:   {paint:'#4f9fd8', wall:'#eff8ff', accent:'#ff8661', cabinet:'#3c82bd', floor:['#f7fbff','#c4dff2']},
    accessories:{paint:'#ee7f9f', wall:'#fff1ee', accent:'#58bfae', cabinet:'#dc6388', floor:['#fff6f1','#f8cbd2']}
};

function surface(color, options = {}) {
    return new THREE.MeshStandardMaterial({color, roughness:.78, ...options});
}
const shade = (color, k) => new THREE.Color(color).multiplyScalar(k);
const blend = (a, b, t) => new THREE.Color(a).lerp(new THREE.Color(b), t);

const canvasTexture = canvas => {
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
};

export function interiorFittings({place, scene}) {
    const theme = themes[place];
    const cabinet = surface(theme.cabinet, {roughness:.55});
    const panel = surface(blend(theme.cabinet,'#ffffff',.30), {roughness:.55});
    const shelf = surface('#f3b877', {roughness:.6});
    const darkwood = surface('#c67c45', {roughness:.6});
    const paint = surface(theme.paint);
    const wainscot = surface(blend(theme.paint,'#ffffff',.16));
    const wall = surface(theme.wall);
    const cream = surface('#fffaf0');
    const accent = surface(theme.accent, {roughness:.6});
    const brass = surface('#ffcb5e', {roughness:.35});
    const lampLining = surface('#fff1c7', {emissive:'#ffd58a', emissiveIntensity:.9});
    const bulb = new THREE.MeshBasicMaterial({color:'#fff8e0', toneMapped:false});

    /** Caja mullida: «r» es el radio visible del borde. */
    function box(x,y,z,w,h,d,material,r=Math.min(.07,Math.min(w,h,d)*.3)) {
        const mesh = new THREE.Mesh(softBox(w,h,d,r),material);
        mesh.position.set(x,y,z);scene.add(mesh);return mesh;
    }
    function round(geometry,material,x,y,z) {
        const mesh = new THREE.Mesh(geometry,material);
        mesh.position.set(x,y,z);scene.add(mesh);return mesh;
    }

    // Piso damero de baldosas esmaltadas, con brillo suave en cada pieza.
    const tileCanvas = document.createElement('canvas');
    tileCanvas.width = tileCanvas.height = 256;
    const ctx = tileCanvas.getContext('2d');
    for (let row=0; row<2; row++) for (let column=0; column<2; column++) {
        const x = column*128, y = row*128, base = theme.floor[(row+column)%2];
        ctx.fillStyle = shade(base,.86).getStyle();
        ctx.fillRect(x,y,128,128);
        const glaze = ctx.createLinearGradient(x,y,x+128,y+128);
        glaze.addColorStop(0,blend(base,'#ffffff',.45).getStyle());
        glaze.addColorStop(.4,base);
        glaze.addColorStop(1,shade(base,.96).getStyle());
        ctx.fillStyle = glaze;
        ctx.beginPath();ctx.roundRect(x+2,y+2,124,124,12);ctx.fill();
    }
    const tile = canvasTexture(tileCanvas);
    tile.wrapS = tile.wrapT = THREE.RepeatWrapping;
    tile.repeat.set(6,8.4);
    tile.anisotropy = 8;
    const floor = surface('#ffffff', {map:tile, roughness:.42});

    function room() {
        box(0,-.1,1,10,.2,14,floor,.01).receiveShadow = true;
        for (const side of [-1,1]) {
            box(side*5,2.5,1,.2,5,14,wall,.01).receiveShadow = true;
            box(side*4.87,.75,1,.09,1.5,13.96,wainscot).receiveShadow = true;
            box(side*4.80,.13,1,.14,.26,13.93,cream);
            box(side*4.83,1.53,1,.16,.11,13.95,cream);
            box(side*4.82,4.79,1,.24,.22,13.98,cream,.08);
        }
        box(0,2.5,8,10,5,.2,wall,.01).receiveShadow = true;
        box(0,5.10,1,10,.2,14,cream,.01);
        box(0,.64,7.86,9.86,1.28,.10,wainscot).receiveShadow = true;
        box(0,1.31,7.82,9.87,.11,.17,cream);
        box(0,.15,7.82,9.88,.26,.16,cream);
        box(0,4.79,7.80,9.88,.22,.22,cream,.08);
        for (const z of [-5.68,-1.2,3.45]) box(0,4.80,z,9.96,.30,.34,shelf,.09);
        bunting(-3.4,3.9);bunting(1.2,3.9);
    }

    /** Guirnalda de banderines entre las dos paredes. */
    function bunting(z,height) {
        const n=16,colors=[accent,cream,paint,brass],at=t=>height+.62*(2*t-1)**2;
        const cord=new THREE.CatmullRomCurve3(Array.from({length:n+1},(_,i)=>new THREE.Vector3(-4.7+9.4*i/n,at(i/n),z)));
        round(new THREE.TubeGeometry(cord,48,.012,5),cream,0,0,0);
        const flag=new THREE.Shape();flag.moveTo(-.17,0);flag.lineTo(.17,0);flag.quadraticCurveTo(.09,-.17,0,-.36);flag.quadraticCurveTo(-.09,-.17,-.17,0);
        const geometry=new THREE.ExtrudeGeometry(flag,{depth:.012,bevelEnabled:false,curveSegments:4});
        for (let i=0; i<n; i++) {
            const t=(i+.5)/n,slope=.62*4*(2*t-1)/9.4;
            const mesh=round(geometry,colors[i%4],-4.7+9.4*t,at(t),z);
            mesh.rotation.z=Math.atan(slope);mesh.rotation.x=(i%3-1)*.09;
        }
    }

    function runner() {
        // Alfombra redondeada con guarda.
        const lay=(w,d,y,material)=>{
            const s=new THREE.Shape(),r=.42,a=w/2,b=d/2;
            s.moveTo(-a+r,-b);s.lineTo(a-r,-b);s.quadraticCurveTo(a,-b,a,-b+r);s.lineTo(a,b-r);s.quadraticCurveTo(a,b,a-r,b);s.lineTo(-a+r,b);s.quadraticCurveTo(-a,b,-a,b-r);s.lineTo(-a,-b+r);s.quadraticCurveTo(-a,-b,-a+r,-b);
            const mesh=round(new THREE.ExtrudeGeometry(s,{depth:.014,bevelEnabled:false,curveSegments:8}).rotateX(-Math.PI/2),material,0,y,-.64);
            mesh.receiveShadow=true;
        };
        lay(2.6,7.5,.004,accent);lay(2.32,7.22,.010,cream);lay(2.16,7.06,.016,paint);lay(1.5,6.4,.022,wainscot);
    }

    function counter() {
        box(0,.57,4.9,7.55,1.12,1.25,cabinet,.10).castShadow = true;
        box(0,.09,4.85,7.62,.18,1.33,cream,.05);
        box(0,1.155,4.88,7.95,.15,1.62,shelf,.07).castShadow = true;
        for (let i=-2; i<=2; i++) {
            const x = i*1.47;
            box(x,.60,4.262,1.30,.74,.07,panel,.035).receiveShadow = true;
            round(blob(.055,2),brass,x,.80,4.205);
        }
        // Volado de colores bajo la tapa.
        for (let i=0; i<19; i++) {
            const drop=round(new THREE.CylinderGeometry(.205,.205,.05,20,1,false,0,Math.PI).rotateX(Math.PI/2).rotateZ(-Math.PI/2),i%2?cream:accent,-3.69+i*.41,1.085,4.16);
            drop.scale.y=.85;
        }
        // Tarima: quien atiende queda a la vista por encima del mostrador.
        box(0,.12,6.35,3.2,.24,1.5,shelf,.05);
    }

    function sideShelves(side) {
        box(side*4.66,2.13,1.41,.42,4.26,9.35,paint,.05).receiveShadow = true;
        box(side*4.13,.17,1.4,1.30,.34,9.30,cream,.06).receiveShadow = true;
        for (const z of [-3.22,6.02]) box(side*4.20,2.12,z,1.10,3.95,.16,cream,.07).receiveShadow = true;
        for (let row=0; row<4; row++) {
            const y=.65+row*.85;
            box(side*4.01,y,1.4,1.14,.12,9.16,shelf,.05).receiveShadow = true;
            for (const z of [-2.98,.9,4.75]) box(side*4.36,y-.14,z,.34,.16,.09,cream);
        }
        // Cornisa con volado de colores, por encima de la última fila.
        box(side*4.28,4.30,1.4,1.16,.16,9.45,shelf,.07);
        const scallop=new THREE.CylinderGeometry(.272,.272,.05,18,1,false,0,Math.PI).rotateZ(Math.PI/2).rotateX(Math.PI/2);
        for (let i=0; i<17; i++) {
            const tip=round(scallop,i%2?cream:accent,side*3.74,4.23,-2.96+i*.545);
            tip.scale.y=.95;
        }
    }

    function displayPedestal(x) {
        box(x,.49,-4.75,1.65,.97,.70,cabinet,.09).receiveShadow = true;
        box(x,.09,-4.75,1.74,.18,.78,cream);
        box(x,1,-4.75,1.84,.12,.86,shelf,.055).receiveShadow = true;
        box(x,.55,-4.40,1.34,.58,.06,panel,.03);
    }

    function plaque(lines) {
        const y=4.0,z=7.70;
        box(0,y,z,3.86,1.26,.16,brass,.08);
        box(0,y,z-.07,3.66,1.08,.12,accent,.06);
        for (let i=0; i<26; i++) {
            const t=i/26*2*(3.76+1.17),w=3.76,h=1.17;
            const [px,py]=t<w?[t-w/2,h/2]:t<w+h?[w/2,h/2-(t-w)]:t<2*w+h?[w/2-(t-w-h),-h/2]:[-w/2,-h/2+(t-2*w-h)];
            round(blob(.042,1),bulb,px,y+py,z-.095);
        }
        const canvas=document.createElement('canvas');
        canvas.width=1024;canvas.height=304;
        const ctx=canvas.getContext('2d');
        ctx.textAlign='center';ctx.lineJoin='round';
        ctx.font=`900 112px ${ROUND_FONT}`;
        ctx.strokeStyle='#6b2f3a';ctx.lineWidth=18;
        ctx.strokeText(lines[0],512,122,940);
        ctx.fillStyle='#fffbea';
        ctx.fillText(lines[0],512,122,940);
        ctx.fillStyle='#4a2130';
        ctx.font=`800 52px ${ROUND_FONT}`;
        ctx.fillText(lines[1],512,198,930);
        ctx.font=`700 42px ${ROUND_FONT}`;
        ctx.fillText(lines[2],512,258,930);
        const sign=new THREE.Mesh(new THREE.PlaneGeometry(3.55,1.054),new THREE.MeshBasicMaterial({
            map:canvasTexture(canvas),transparent:true,depthWrite:false,polygonOffset:true,polygonOffsetFactor:-2
        }));
        sign.position.set(0,y,z-.136);
        sign.rotation.y=Math.PI;
        scene.add(sign);
    }

    function pendant(x,z,drop,material) {
        const y=4.76-drop;
        const profile=[[0,.25],[.07,.25],[.10,.22],[.19,.18],[.28,.09],[.34,-.02],[.37,-.09],[.375,-.115],[.35,-.125]];
        round(new THREE.LatheGeometry(profile.map(([r,h])=>new THREE.Vector2(r,h)),26),material,x,y,z);
        round(new THREE.CylinderGeometry(.013,.013,4.94-y,8),cream,x,(y+4.94)/2,z);
        round(blob(.05,1),brass,x,y+.26,z);
        round(new THREE.CylinderGeometry(.345,.345,.014,26),lampLining,x,y-.113,z);
        round(blob(.115,2),bulb,x,y-.125,z).scale.y=.75;
    }

    function lights() {
        for (const [i,x] of [-3.03,0,3.03].entries()) pendant(x,.25,.80,i%2?accent:paint);
        for (const x of [-2.34,2.34]) pendant(x,3.48,.62,accent);
        const fill=new THREE.HemisphereLight('#fffaf2','#f3cdb8',2.2);
        const front=new THREE.DirectionalLight('#ffe9c4',1.25);
        front.position.set(1.9,4.0,-7);
        scene.add(fill,front);
        const warm=new THREE.SpotLight('#ffeccf',84,18,.98,.75,2);
        warm.position.set(0,4.48,-.6);
        warm.target.position.set(0,0,3.6);
        warm.castShadow=true;
        warm.shadow.mapSize.set(1024,1024);
        warm.shadow.camera.near=.3;
        warm.shadow.camera.far=15;
        warm.shadow.bias=-.00017;
        warm.shadow.normalBias=.025;
        warm.shadow.radius=5;
        scene.add(warm,warm.target);
        const back=new THREE.PointLight('#ffe4c0',13,9,2);
        back.position.set(0,3.5,5.6);
        scene.add(back);
    }

    function decoration() {
        const pot=surface('#ff9d6e'), soil=surface('#7a4a3a');
        const greens=['#5fb84a','#7fcf5a','#46a052'].map(color=>surface(color));
        for (const side of [-1,1]) {
            const x=side*3.44,z=6.54,y=1.18;
            box(x,.57,z,.60,1.12,.60,cabinet,.08);
            box(x,1.14,z,.70,.12,.70,shelf,.05);
            round(new THREE.CylinderGeometry(.25,.17,.30,20),pot,x,y+.15,z);
            round(new THREE.TorusGeometry(.245,.035,8,24).rotateX(Math.PI/2),pot,x,y+.29,z);
            round(new THREE.CylinderGeometry(.22,.22,.02,18),soil,x,y+.29,z);
            for (let i=0; i<11; i++) {
                const angle=i*2.4+side*.6,ring=i<7?1:.45;
                const leaf=round(blob(.2,2),greens[i%3],x+Math.cos(angle)*.17*ring,y+.44+(i<7?0:.16)+(i%3)*.04,z+Math.sin(angle)*.17*ring);
                leaf.scale.set(.55,1.25,.24);
                leaf.rotation.set(.62*ring,Math.PI/2-angle,0,'YXZ');
            }
            // Cuadrito con una casita y un corazón: nada de texto, solo color.
            box(side*2.9,3.05,7.80,.86,.74,.08,shelf,.035);
            box(side*2.9,3.05,7.755,.68,.56,.03,cream,.012);
            box(side*2.9-.09,2.97,7.735,.26,.22,.03,accent,.012);
            const roof=round(new THREE.ConeGeometry(.21,.15,4).rotateY(Math.PI/4).scale(1,1,.12),paint,side*2.9-.09,3.155,7.735);roof.rotation.y=0;
            round(blob(.055,2),brass,side*2.9+.18,3.18,7.735).scale.z=.3;
        }
    }

    return {shelf,darkwood,paint,room,runner,counter,sideShelves,displayPedestal,plaque,lights,decoration};
}

export function kitchenDisplay(scene) {
    // Electrodomésticos esmaltados de colores, con herrajes dorados.
    const coats=['#ff8f70','#5cc4b4','#ffd166','#7fb7ee'].map(tone=>surface(tone,{roughness:.32}));
    let next=0;
    const steel = surface('#fff6e6', {roughness:.34});
    const polished = surface('#ffcf6b', {roughness:.3});
    const darkMetal = surface('#5d4a66', {roughness:.5});
    const enamel = surface('#fffaf0',{roughness:.35});
    const glass = surface('#ffb347',{transparent:true,opacity:.42,depthWrite:false,roughness:.15,emissive:'#ff8a2a',emissiveIntensity:.35});
    const seal = surface('#8a4b3c',{roughness:.9});
    const quartz = surface('#e9d9b4',{roughness:.45});
    const displayFill = surface('#3a423b',{roughness:.32});
    const displayDigits = new THREE.MeshBasicMaterial({color:'#9dffd0'});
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
        part(parent,softBox(w,h,d),material,x,y,z);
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
        const model=assembly(x,y,z,angle),coat=coats[next++%4];
        const [w,h,d]=commercial?[1.68,1.83,.92]:[.66,.49,.42];
        const sill = d/2;
        const sideWidth=.080*w;
        const bottomBar= h*(commercial?.14:.19);
        const header=h*(commercial?.14:.07);
        const insetW=w*.80;
        const windowH=h-bottomBar-header;
        const windowY=bottomBar+windowH/2;
        // The housing has a recess so the glass reveals the oven racks.
        part(model,rounded(w,h,d*.77,.07),coat,0,h/2,-d*.115,true);
        box(model,w,bottomBar,.135,coat,0,bottomBar/2,sill-.063);
        box(model,w,header,.14,coat,0,h-header/2,sill-.062);
        for(const sign of [-1,1]){
            box(model,sideWidth,windowH,.14,coat,sign*(w-sideWidth)/2,windowY,sill-.064);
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
        const model=assembly(x,y,z,angle),coat=coats[next++%4];
        part(model,rounded(.54,.075,.40,.034),coat,0,.045,0,true);
        part(model,rounded(.127,.355,.17,.055),coat,-.173,.23,-.048,true);
        part(model,rounded(.453,.145,.225,.07),coat,-.006,.41,-.046,true);
        part(model,rounded(.22,.028,.196,.01),enamel,.035,.488,-.047);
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

export function kitchenFixtures({scene,box,cylinder}) {
    const steel=surface('#fff4e2',{roughness:.42});
    const rim=surface('#ffcb5e',{roughness:.34});
    const recess=surface('#9fb9c4',{roughness:.5});
    const sage=surface('#5fbfae',{roughness:.6});
    const cabinetEdge=surface('#a4e2d3',{roughness:.6});
    const beech=surface('#f3b877',{roughness:.6});
    const iron=surface('#6b5570',{roughness:.5});
    const enamel=surface('#fffaf0',{roughness:.5});
    const coral=surface('#ff8f70',{roughness:.45});

    // Ceramic backsplash shared by the oven bay and the wash station.
    const ceramic=document.createElement('canvas');
    ceramic.width=480;ceramic.height=288;
    const ctx=ceramic.getContext('2d');
    ctx.fillStyle='#e9cfae';ctx.fillRect(0,0,480,288);
    for(let row=0;row<6;row++)for(let col=-1;col<5;col++){
        const x=col*120+(row%2)*60,y=row*48;
        const tone=(row*3+col*5+10)%7===0?'#ffb59b':(row+col*2+6)%5===0?'#a9e0d6':'#fff8ea';
        const glaze=ctx.createLinearGradient(x,y,x,y+48);
        glaze.addColorStop(0,'#ffffff');glaze.addColorStop(.25,tone);glaze.addColorStop(1,tone);
        ctx.fillStyle=glaze;ctx.beginPath();ctx.roundRect(x+2,y+2,116,44,9);ctx.fill();
        ctx.fillStyle='#fffaf044';ctx.fillRect(x+3,y+2,114,2);
    }
    const wallTiles=canvasTexture(ceramic);
    wallTiles.wrapS=wallTiles.wrapT=THREE.RepeatWrapping;
    wallTiles.repeat.set(3,1.4);
    wallTiles.anisotropy=8;
    const ceramicMaterial=surface('#fffbec',{map:wallTiles,roughness:.35});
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
    // Campana redondeada, como la chimenea de un dibujo.
    const bell=[[.30,.62],[.31,.40],[.36,.22],[.52,.06],[.80,-.08],[.98,-.18],[1.0,-.24]].map(([radius,h])=>new THREE.Vector2(radius,h));
    const hood=new THREE.Mesh(new THREE.LatheGeometry(bell,40).scale(1.36,1,.64),coral);
    hood.position.set(baking.x,3.21,7.21);hood.castShadow=true;scene.add(hood);
    box(baking.x,3.005,7.21,2.72,.10,1.30,rim);
    box(baking.x,2.952,7.18,2.52,.024,1.09,recess);
    for(let i=-5;i<=5;i++)box(baking.x+i*.19,2.941,7.18,.031,.019,.88,steel);
    box(baking.x,4.25,7.45,.62,1.0,.50,coral);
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
