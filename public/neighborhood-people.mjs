import * as THREE from './vendor/three.module.js';
import {mergeGeometries} from './vendor/utils/BufferGeometryUtils.js';

const cloth = color => new THREE.MeshStandardMaterial({color,roughness:.92});
const finish = (color,roughness) => new THREE.MeshStandardMaterial({color,roughness});
const plum = new THREE.Color('#ba735f');
const white = finish('#f9ede0',.49);
const pupil = finish('#201514',.28);
const glint = new THREE.MeshBasicMaterial({color:'#fff5e4',toneMapped:false});
const apronFabric = cloth('#ded2b9');
const apronEdge = cloth('#baa98d');
const thread = cloth('#e8d8bc');
const leather = finish('#48352c',.60);
const rubber = cloth('#49463e');
const brass = finish('#c09b61',.48);
const ball = new THREE.SphereGeometry(1,24,16);
const smallBall = new THREE.SphereGeometry(1,16,11);
const fineBall = new THREE.SphereGeometry(1,10,7);
const cube = new THREE.BoxGeometry(1,1,1);
const castCache = new Map();
const mirrorBindings = new WeakMap();
const boneNames=['left','right','armL','armR','shinL','shinR','elbowL','elbowR','handL','handR','head','eyeL','eyeR'];

const headProfile = [
    [.049,.010,.043,.035], [.068,.077,.104,.082], [.11,.134,.145,.123],
    [.16,.173,.169,.151], [.23,.196,.178,.171], [.30,.202,.170,.189],
    [.37,.204,.168,.187], [.432,.194,.161,.170], [.49,.167,.138,.145],
    [.533,.119,.095,.103], [.561,.053,.042,.050], [.57,.003,.003,.004]
];

function sample(profile,y,column) {
    let i=0;
    while (i<profile.length-2 && y>profile[i+1][0]) i++;
    const [p,a,b,q]=[profile[Math.max(0,i-1)],profile[i],profile[i+1],profile[Math.min(profile.length-1,i+2)]];
    const span=b[0]-a[0],t=THREE.MathUtils.clamp((y-a[0])/span,0,1);
    const change=b[column]-a[column];
    const left=(b[column]-p[column])*span/(b[0]-p[0]);
    const right=(q[column]-a[column])*span/(q[0]-a[0]);
    return a[column]+t*(left+t*(3*change-2*left-right+t*(-2*change+left+right)));
}

const bump=(x,y,cx,cy,w,h)=>Math.exp(-(((x-cx)/w)**2+((y-cy)/h)**2));
function facialRelief(x,y) {
    const side=Math.abs(x);
    return .047*bump(x,y,0,.233,.039,.038)
        +.024*bump(x,y,0,.278,.031,.093)
        +.019*bump(side,y,.118,.232,.066,.056)
        -.015*bump(side,y,.095,.31,.064,.037);
}
function faceFront(x,y) {
    const width=sample(headProfile,y,1);
    return sample(headProfile,y,2)*Math.sqrt(Math.max(0,1-(x/width)**2))+facialRelief(x,y);
}
function rings(rows,segments,point) {
    const coordinates=[],indices=[],colors=[];
    for(let row=0;row<=rows;row++)for(let col=0;col<=segments;col++){
        const [x,y,z,color]=point(row/rows,2*Math.PI*col/segments);
        coordinates.push(x,y,z);
        if(color)colors.push(color.r,color.g,color.b);
        if(row<rows&&col<segments){
            const a=row*(segments+1)+col,b=a+segments+1;
            indices.push(a,a+1,b,a+1,b+1,b);
        }
    }
    const geometry=new THREE.BufferGeometry();
    geometry.setAttribute('position',new THREE.Float32BufferAttribute(coordinates,3));
    if(colors.length)geometry.setAttribute('color',new THREE.Float32BufferAttribute(colors,3));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    const normals=geometry.attributes.normal;
    for(let row=0;row<=rows;row++){
        const a=row*(segments+1),b=a+segments;
        const n=new THREE.Vector3().fromBufferAttribute(normals,a).add(new THREE.Vector3().fromBufferAttribute(normals,b)).normalize();
        normals.setXYZ(a,n.x,n.y,n.z);
        normals.setXYZ(b,n.x,n.y,n.z);
    }
    return geometry;
}
function bodyShape(profile,steps=22) {
    return rings(steps,28,(t,angle)=>{
        const y=THREE.MathUtils.lerp(profile[0][0],profile.at(-1)[0],t);
        return [sample(profile,y,1)*Math.sin(angle),y,sample(profile,y,2)*Math.cos(angle)];
    });
}
function mesh(parent,geometry,material,x=0,y=0,z=0,name='') {
    const object=new THREE.Mesh(geometry,material);
    object.position.set(x,y,z);
    object.name=name;
    parent.add(object);
    return object;
}
function oval(parent,material,x,y,z,w,h,d,name='') {
    const size=Math.max(w,h,d);
    const shape=size<.028?fineBall:size<.096?smallBall:ball;
    const object=mesh(parent,shape,material,x,y,z,name);
    object.scale.set(w,h,d);
    return object;
}
function tile(parent,material,x,y,z,w,h,d) {
    const object=mesh(parent,cube,material,x,y,z);
    object.scale.set(w,h,d);
    return object;
}
function curve(parent,points,radius,material) {
    const path=new THREE.CatmullRomCurve3(points.map(p=>new THREE.Vector3(...p)));
    return mesh(parent,new THREE.TubeGeometry(path,Math.max(12,points.length*4),radius,7,false),material);
}
function clothFold(parent,material,points,width) {
    return curve(parent,points,width,material);
}

function makeFace(head,skinColor,skin,lip,hair,eyeColor,style) {
    const base=new THREE.Color(skinColor);
    const cheekColor=base.clone().lerp(plum,.37);
    const scalp=rings(46,52,(t,angle)=>{
        const y=.049+t*.521,sin=Math.sin(angle),front=Math.cos(angle);
        const x=sample(headProfile,y,1)*sin;
        const z=sample(headProfile,y,front>=0?2:3)*front+Math.max(0,front)**2*facialRelief(x,y);
        const cheek=bump(Math.abs(x),y,.133,.236,.067,.05)*Math.max(0,front)*.83;
        const color=base.clone().lerp(cheekColor,cheek).multiplyScalar(.96+.045*t+.026*front);
        return [x,y,z,color];
    });
    const faceMaterial=new THREE.MeshStandardMaterial({vertexColors:true,roughness:.75});
    mesh(head,scalp,faceMaterial,0,0,0,'face');

    const inner=finish(base.clone().lerp(plum,.57),.77);
    const nostril=finish(base.clone().multiplyScalar(.54),.95);
    const warmSkin=finish(base.clone().lerp(new THREE.Color('#f4b58e'),.20),.69);
    for(const side of [-1,1]){
        const ear=oval(head,skin,side*.194,.264,-.012,.038,.069,.036);
        ear.rotation.z=-side*.21;
        oval(head,inner,side*.211,.263,.012,.021,.038,.014);
        curve(head,[[side*.210,.221,.022],[side*.230,.249,.019],[side*.226,.284,.022],[side*.205,.299,.021]],.009,warmSkin);
        if(style==='bob'||style==='bun')oval(head,brass,side*.218,.218,.023,.011,.012,.009);
        oval(head,nostril,side*.021,.217,faceFront(.021,.217)-.0045,.007,.0035,.006).rotation.z=side*.16;
    }

    const smile=[
        [-.067,.166],[-.038,.161],[0,.155],[.038,.161],[.067,.169]
    ];
    const mouthShape=new THREE.Shape();
    mouthShape.moveTo(-.069,.168);
    mouthShape.bezierCurveTo(-.031,.155,.026,.154,.069,.171);
    mouthShape.bezierCurveTo(.037,.129,-.025,.126,-.069,.168);
    const mouth=new THREE.ShapeGeometry(mouthShape,12);
    const mouthPoints=mouth.attributes.position;
    for(let i=0;i<mouthPoints.count;i++)mouthPoints.setZ(i,faceFront(mouthPoints.getX(i),mouthPoints.getY(i))+.006);
    mouth.computeVertexNormals();
    mesh(head,mouth,finish('#593029',.76));
    curve(head,smile.map(([x,y])=>[x,y,faceFront(x,y)+.010]),.006,lip);
    const teeth=new THREE.Shape();
    teeth.moveTo(-.044,.160);
    teeth.bezierCurveTo(-.020,.153,.026,.153,.043,.162);
    teeth.bezierCurveTo(.020,.141,-.016,.142,-.044,.160);
    const teethGeo=new THREE.ShapeGeometry(teeth,9),toothPoints=teethGeo.attributes.position;
    for(let i=0;i<toothPoints.count;i++)toothPoints.setZ(i,faceFront(toothPoints.getX(i),toothPoints.getY(i))+.009);
    teethGeo.computeVertexNormals();
    mesh(head,teethGeo,white);
    curve(head,[[-.038,.143],[0,.134],[.038,.145]].map(([x,y])=>[x,y,faceFront(x,y)+.006]),.005,lip);

    const iris=finish(eyeColor,.32);
    const irisRim=finish(new THREE.Color(eyeColor).multiplyScalar(.43),.41);
    const lidShade=finish(base.clone().lerp(new THREE.Color('#653926'),.43),.85);
    for(const side of [-1,1]){
        const eye=new THREE.Group();
        eye.name=side<0?'eyeL':'eyeR';
        eye.position.set(side*.092,.311,faceFront(side*.092,.31)+.005);
        eye.rotation.y=side*.28;
        head.add(eye);
        const sclera=oval(eye,white,0,0,.001,.057,.039,.023);
        sclera.rotation.z=side*.14;
        oval(eye,irisRim,0,.001,.021,.028,.029,.010);
        oval(eye,iris,0,.001,.028,.022,.023,.006);
        oval(eye,pupil,0,.002,.032,.013,.016,.004);
        oval(eye,glint,-.008,.012,.035,.007,.007,.003);
        oval(eye,glint,.008,-.008,.034,.003,.003,.002);
        const arch=[[-.055,-.004,.005],[-.032,.029,.009],[0,.041,.008],[.031,.030,.007],[.055,.006,.004]];
        curve(eye,arch,.0047,hair);
        curve(eye,[[-.051,-.009,.004],[-.025,-.032,.008],[0,-.036,.009],[.027,-.028,.007],[.053,.003,.004]],.0035,lidShade);
        const eyebrow=[[-.044,.371],[-.016,.391],[.019,.398],[.047,.386]];
        curve(head,eyebrow.map(([dx,y])=>[side*(.089+dx),y,faceFront(.089+dx,y)+.014]),.008,hair);
    }
}

// Each lock is a tapered ribbon with a convex cross section and a few grooves.
function hairLock(parent,points,width,depth,material,shade) {
    const path=new THREE.CatmullRomCurve3(points.map(p=>new THREE.Vector3(...p)));
    const center=new THREE.Vector3(0,.282,-.017);
    const trace=[];
    const geometry=rings(18,12,(t,angle)=>{
        const p=path.getPointAt(t),tangent=path.getTangentAt(t);
        const radial=p.clone().sub(center).normalize();
        const side=radial.clone().cross(tangent).normalize();
        const normal=tangent.clone().cross(side).normalize();
        const taper=.19+.81*Math.sin(Math.PI*t)**.65;
        if(angle===0)trace.push({p,normal,side,taper});
        const groove=1+.042*Math.cos(4*angle+1.8*t);
        const v=p.clone().addScaledVector(side,Math.sin(angle)*width*taper).addScaledVector(normal,Math.cos(angle)*depth*taper*groove);
        return [v.x,v.y,v.z];
    });
    geometry.computeVertexNormals();
    const attribute=geometry.attributes.normal;
    const vertex=geometry.attributes.position;
    const middle=Math.floor(vertex.count/2);
    const segment=trace[Math.floor(trace.length/2)];
    if(new THREE.Vector3().fromBufferAttribute(attribute,middle).dot(new THREE.Vector3().fromBufferAttribute(vertex,middle).sub(segment.p))<0){
        const index=geometry.index.array;
        for(let i=0;i<index.length;i+=3)[index[i+1],index[i+2]]=[index[i+2],index[i+1]];
        geometry.computeVertexNormals();
    }
    mesh(parent,geometry,material);
    for(const offset of [-.27,.26]){
        const strand=trace.slice(2,-2).filter((_,i)=>i%3===0).map(({p,side,normal,taper})=>
            p.clone().addScaledVector(side,width*taper*offset).addScaledVector(normal,depth*taper*.98).toArray());
        curve(parent,strand,.003,shade);
    }
}

function makeHair(head,color,style,reverse) {
    const hair=finish(color,.52);
    const sheen=finish(new THREE.Color(color).lerp(new THREE.Color('#c88b5a'),.145),.49);
    const shade=finish(new THREE.Color(color).lerp(new THREE.Color('#db9b65'),.255),.58);
    const long=style==='bob'||style==='bun';
    const cap=rings(28,44,(t,angle)=>{
        const front=Math.cos(angle),fringe=.83+.44*(1-front)+.14*reverse*Math.sin(angle)*Math.max(0,front);
        const edge=fringe+(long?.34:.19)*Math.max(0,-front);
        const phi=Math.min(.997,t+.002)*edge;
        return [-.225*Math.sin(phi)*Math.sin(angle),.295+.291*Math.cos(phi),-.018+.221*Math.sin(phi)*Math.cos(angle)];
    });
    mesh(head,cap,hair);
    const mirror=points=>points.map(([x,y,z])=>[x*reverse,y,z]);
    const swept=[
        [[[-.097,.548,.125],[-.012,.519,.18],[.098,.474,.178],[.177,.423,.146],[.203,.359,.084]],.062,.030],
        [[[-.120,.541,.089],[-.027,.558,.137],[.093,.537,.125],[.171,.486,.112],[.210,.412,.063]],.067,.026],
        [[[-.106,.562,.026],[-.022,.586,.063],[.084,.561,.073],[.187,.500,.048],[.201,.437,.013]],.062,.024],
        [[[-.096,.539,.123],[-.154,.500,.143],[-.187,.435,.122],[-.201,.353,.070]],.056,.028],
        [[[-.118,.548,.078],[-.174,.509,.089],[-.211,.425,.054],[-.204,.351,-.002]],.046,.024]
    ];
    swept.forEach(([points,width,depth],i)=>hairLock(head,mirror(points),width,depth,i%3===0?sheen:hair,shade));
    for(const side of [-1,1]){
        const x=side;
        const end=style==='bob'?.129:.232;
        hairLock(head,[[x*.148,.504,-.069],[x*.202,.421,-.079],[x*.214,.304,-.087],[x*.182,end,-.097]],
            long?.075:.052,.028,hair,sheen);
        hairLock(head,[[x*.147,.483,-.116],[x*.203,.383,-.121],[x*.196,.272,-.136],[x*.148,end-.025,-.157]],
            long?.069:.049,.033,hair,sheen);
        if(style==='bob')hairLock(head,[[x*.095,.443,-.184],[x*.143,.353,-.192],[x*.155,.234,-.184],[x*.098,.133,-.171]],
            .067,.034,hair,sheen);
    }
    if(style==='bun'){
        oval(head,hair,.028,.265,-.221,.103,.113,.091);
        curve(head,[[-.039,.28,-.283],[.023,.342,-.302],[.092,.284,-.282],[.053,.20,-.288]],.009,sheen);
    }else if(style==='waves'){
        for(let i=0;i<5;i++){
            const x=(i-2)*.067,y=.525+.045*Math.sin(i*Math.PI/5);
            const lock=oval(head,i%2?hair:sheen,x,y,-.070,.103,.056,.094);
            lock.rotation.y=i*.51;
        }
    }
}

const torsoProfile=[
    [.94,.123,.094],[.99,.161,.116],[1.11,.174,.134],[1.24,.204,.145],
    [1.38,.211,.134],[1.45,.180,.106],[1.51,.104,.083],[1.535,.076,.067]
];
function shirtFront(x,y) {
    const width=sample(torsoProfile,y,1);
    return sample(torsoProfile,y,2)*Math.sqrt(Math.max(0,1-(x/width)**2));
}
function panel(parent,outline,depth,material) {
    const shape=new THREE.Shape();
    shape.moveTo(...outline[0]);
    for(const point of outline.slice(1))shape.lineTo(...point);
    shape.closePath();
    const geometry=new THREE.ShapeGeometry(shape);
    const positions=geometry.attributes.position;
    for(let i=0;i<positions.count;i++)positions.setZ(i,depth(positions.getX(i),positions.getY(i)));
    geometry.computeVertexNormals();
    return mesh(parent,geometry,material);
}
function buttons(parent,x,ys,material) {
    for(const y of ys)oval(parent,material,x,y,shirtFront(x,y)+.010,.010,.010,.006);
}

function uniform(group,shirt,skin,apron,outerwear) {
    const shirtShade=cloth(shirt.color.clone().multiplyScalar(.76));
    const seam=cloth(shirt.color.clone().lerp(new THREE.Color('#dbc4aa'),.2));
    const depth=(x,y)=>shirtFront(x,y)+.011;
    const torso=mesh(group,bodyShape(torsoProfile),shirt,0,0,0,'torso');
    torso.receiveShadow=true;
    const neckShape=new THREE.CylinderGeometry(.067,.082,.116,20).scale(1,1,.89);
    mesh(group,neckShape,skin,0,1.507,0);
    for(const side of [-1,1]){
        const collarMaterial=outerwear==='jacket'?seam:thread;
        panel(group,[[0,1.493],[side*.079,1.521],[side*.121,1.475],[side*.068,1.414]],depth,collarMaterial);
        clothFold(group,seam,[[side*.14,1.334,.092],[side*.16,1.251,.088],[side*.151,1.174,.068]],.004);
    }
    clothFold(group,shirtShade,[[0,1.435,.118],[0,1.31,.149],[0,1.18,.147],[0,1.04,.122]],.009);
    buttons(group,0,[1.36,1.28,1.20,1.12],thread);

    if(apron){
        for(const side of [-1,1]){
            clothFold(group,apronEdge,[[side*.126,1.473,.078],[side*.112,1.416,.122],[side*.085,1.342,.147]],.019);
            clothFold(group,apronFabric,[[side*.125,1.48,.083],[side*.109,1.421,.128],[side*.084,1.343,.151]],.013);
        }
        const outline=[[-.183,1.015],[-.160,1.125],[-.117,1.365],[.117,1.365],[.160,1.125],[.183,1.015],[.164,.843],[-.165,.843]];
        const apronDepth=(x,y)=>y<.97?.145:Math.max(.112,shirtFront(x,y)+.029);
        // Extra rows keep the apron in front of the curved shirt at chest height.
        for(const [a,b,w1,w2] of [[.843,1.015,.165,.183],[1.015,1.125,.183,.160],[1.125,1.25,.160,.139],[1.25,1.365,.139,.117]]){
            panel(group,[[-w1,a],[0,a],[w1,a],[w2,b],[0,b],[-w2,b]],apronDepth,apronFabric);
        }
        clothFold(group,apronEdge,outline.concat([outline[0]]).map(([x,y])=>[x,y,apronDepth(x,y)+.004]),.006);
        panel(group,[[-.069,.963],[.081,.963],[.091,1.069],[-.075,1.069]],(x,y)=>apronDepth(x,y)+.012,apronEdge);
        clothFold(group,thread,[[-.072,1.063,.165],[.014,1.063,.188],[.088,1.063,.165]],.004);
        for(const side of [-1,1]){
            oval(group,brass,side*.092,1.352,apronDepth(side*.092,1.352)+.008,.012,.012,.007);
        }
        const pin=tile(group,brass,-.063,1.316,apronDepth(.063,1.316)+.017,.063,.022,.007);
        pin.rotation.z=.07;
    }else if(outerwear==='jacket'){
        for(const side of [-1,1]){
            const pocket=[[-.034,1.112],[.038,1.108],[.044,1.19],[-.036,1.19]].map(([dx,y])=>[side*(.106+dx),y]);
            panel(group,pocket,depth,shirtShade);
            clothFold(group,seam,pocket.slice(2).map(([x,y])=>[x,y,depth(x,y)+.006]),.004);
        }
    }else if(outerwear==='satchel'){
        const bag=oval(group,leather,-.173,1.064,-.068,.132,.143,.081);
        bag.rotation.z=-.14;
        clothFold(group,leather,[[.157,1.418,.068],[.083,1.321,.136],[-.018,1.214,.147],[-.136,1.078,.071]],.013);
        clothFold(group,seam,[[.164,1.418,.074],[.092,1.321,.143],[-.009,1.214,.152],[-.130,1.078,.081]],.0038);
    }
    return shirtShade;
}

function arm(group,side,shirt,shirtShade,skin,apron) {
    const pivot=new THREE.Group();
    pivot.name=side<0?'armL':'armR';
    pivot.position.set(side*.213,1.405,0);
    group.add(pivot);
    const sleeve=bodyShape([[-.248,.038,.047],[-.218,.054,.056],[-.165,.057,.060],[-.08,.067,.071],[-.022,.065,.072],[.024,.043,.052],[.051,.009,.012]]);
    mesh(pivot,sleeve,shirt,side*.022,0,0);
    const elbow=new THREE.Group();
    elbow.name=side<0?'elbowL':'elbowR';
    elbow.position.set(side*.028,-.227,.005);
    pivot.add(elbow);
    const forearm=oval(elbow,apron?skin:shirt,0,-.089,.005,.052,.136,.056);
    forearm.rotation.z=side*.045;
    const cuff=mesh(elbow,new THREE.CylinderGeometry(.057,.055,.032,18),shirtShade,0,apron?-.027:-.176,.004);
    cuff.scale.z=.99;
    const wrist=new THREE.Group();
    wrist.name=side<0?'handL':'handR';
    wrist.position.set(0,-.205,.008);
    elbow.add(wrist);
    oval(wrist,skin,0,-.012,0,.039,.051,.027);
    oval(wrist,skin,-side*.031,-.019,.015,.016,.031,.014).rotation.z=-side*.29;
    for(let finger=0;finger<4;finger++){
        const x=(finger-1.5)*.014;
        oval(wrist,skin,x,-.045-.004*Math.sin(finger),.006,.010,.026,.010).rotation.z=side*.055;
    }
    return pivot;
}

function leg(group,side,trousers) {
    const pivot=new THREE.Group();
    pivot.name=side<0?'left':'right';
    pivot.position.set(side*.108,.898,0);
    group.add(pivot);
    oval(pivot,trousers,side*.006,-.146,0,.107,.252,.103);
    const shin=new THREE.Group();
    shin.name=side<0?'shinL':'shinR';
    shin.position.set(side*.009,-.402,-.005);
    pivot.add(shin);
    oval(shin,trousers,0,-.128,0,.078,.248,.077);
    const cuff=mesh(shin,new THREE.CylinderGeometry(.068,.071,.045,16),trousers,0,-.373,.004);
    cuff.scale.z=1.03;
    oval(shin,leather,0,-.422,.059,.087,.064,.144);
    oval(shin,leather,0,-.415,.004,.080,.072,.078);
    oval(shin,rubber,0,-.470,.059,.091,.021,.146,'sole');
    for(const z of [.064,.087,.110])oval(shin,thread,0,-.374,z,.045,.007,.008);
    return pivot;
}

function batchParts(root) {
    const children=[...root.children];
    const buckets=new Map();
    for(const child of children){
        if(child.isGroup){batchParts(child);continue;}
        if(!child.isMesh||child.name)continue;
        const suffix=Object.keys(child.geometry.attributes).sort().join('-');
        const key=child.material.id+':'+suffix;
        if(!buckets.has(key))buckets.set(key,[]);
        buckets.get(key).push(child);
    }
    for(const parts of buckets.values()){
        if(parts.length<2)continue;
        const geometries=parts.map(part=>{
            part.updateMatrix();
            const geometry=part.geometry.clone();
            if(!geometry.index)geometry.setIndex(Array.from({length:geometry.attributes.position.count},(_,i)=>i));
            return geometry.applyMatrix4(part.matrix);
        });
        const merged=mergeGeometries(geometries);
        geometries.forEach(geo=>geo.dispose());
        if(!merged)continue;
        mesh(root,merged,parts[0].material);
        parts.forEach(part=>part.removeFromParent());
    }
}

function sculpt(look) {
    const {
        shirt='#748677',skin='#c88e6d',pants='#536264',hair='#563420',eyes='#725034',
        style='sidePart',apron=false,outerwear='shirt',reverse=1,headWidth=1
    }=look;
    const group=new THREE.Group(),shirtMaterial=cloth(shirt),skinMaterial=finish(skin,.72),trousers=cloth(pants);
    oval(group,trousers,0,.918,0,.215,.134,.139,'hips');
    const shirtShade=uniform(group,shirtMaterial,skinMaterial,apron,outerwear);
    for(const side of [-1,1]){leg(group,side,trousers);arm(group,side,shirtMaterial,shirtShade,skinMaterial,apron);}
    const head=new THREE.Group();
    head.name='head';
    head.position.set(0,1.466,0);
    head.scale.set(headWidth,1,1);
    group.add(head);
    makeFace(head,skin,skinMaterial,finish(new THREE.Color(skin).lerp(new THREE.Color('#8a413b'),.58),.68),finish(hair,.56),eyes,style);
    makeHair(head,hair,style,reverse);
    batchParts(group);
    return group;
}

export function createPerson(target,look={}) {
    const key=JSON.stringify(look);
    if(!castCache.has(key))castCache.set(key,sculpt(look));
    const group=castCache.get(key).clone(true);
    const rig=Object.fromEntries(boneNames.map(name=>[name,group.getObjectByName(name)]));
    const person={group,rig,left:rig.left,right:rig.right,armL:rig.armL,armR:rig.armR,
        phase:look.phase??0, serving:!!look.apron};
    target.add(group);
    posePerson(person,0,0,0);
    return person;
}

export function posePerson(person,time,stride=0,attention=0) {
    const {rig,phase,serving}=person;
    const wave=Math.sin(time*8+phase);
    const walking=stride>.01;
    rig.left.rotation.x=wave*.31*stride;
    rig.right.rotation.x=-wave*.31*stride;
    rig.shinL.rotation.x=Math.max(0,-wave)*.29*stride;
    rig.shinR.rotation.x=Math.max(0,wave)*.29*stride;
    rig.armL.rotation.x=-wave*.20*stride-(serving&&!walking?.26:0);
    rig.armR.rotation.x=wave*.20*stride-(serving&&!walking?.36:0);
    rig.armL.rotation.z=serving&&!walking?.16:-.075;
    rig.armR.rotation.z=serving&&!walking?-.18:.075;
    rig.elbowL.rotation.x=-(walking?.13:serving?1.15:.10);
    rig.elbowR.rotation.x=-(walking?.16:serving?1.12:.13);
    rig.elbowL.rotation.y=serving&&!walking?.46:0;
    rig.elbowR.rotation.y=serving&&!walking?-.46:0;
    rig.handL.rotation.x=rig.handR.rotation.x=serving&&!walking?-.10:0;
    rig.head.rotation.y=attention+Math.sin(time*.95+phase)*.035;
    rig.head.rotation.x=Math.sin(time*1.6+phase)*.019;
    rig.head.rotation.z=Math.sin(time*1.04+phase)*.024;
    const clock=(time+phase*.23+.6)%4.7;
    const blink=clock<.16?1-.94*Math.sin(Math.PI*clock/.16):1;
    rig.eyeL.scale.y=rig.eyeR.scale.y=blink;
}

export function syncPerson(copy,person) {
    if(!copy)return;
    copy.visible=person.group.visible;
    copy.position.copy(person.group.position);
    copy.rotation.copy(person.group.rotation);
    if(!mirrorBindings.has(copy)){
        mirrorBindings.set(copy,boneNames.map(name=>[copy.getObjectByName(name),person.rig[name]]));
    }
    for(const [target,source] of mirrorBindings.get(copy)){
        target.rotation.copy(source.rotation);
        target.scale.copy(source.scale);
    }
}
