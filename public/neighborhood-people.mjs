// Vecinos con proporciones de película animada: cabezas grandes, ojos expresivos y ropa mullida.
// Cada hueso es una sola malla pintada, así una calle llena sigue siendo liviana.
import * as THREE from './vendor/three.module.js';
import {Sculpture,blob,color,paints} from './film-look.mjs?v=1';

const boneNames=['pelvis','chest','left','right','armL','armR','shinL','shinR','footL','footR','elbowL','elbowR','handL','handR','head','eyeL','eyeR'];
// Medidas de la pierna: con ellas se calcula cuánto dobla cada rodilla para que el pie apoye donde debe.
const HIP=.74,THIGH=.33,SHIN=.31,ANKLE=.10;
const castCache=new Map();
const mirrorBindings=new WeakMap();
const mix=(a,b,t)=>color(a).lerp(color(b),t);
const tint=(value,k)=>color(value).multiplyScalar(k);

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
function rings(rows,segments,point){
    const p=[],index=[],c=[];
    for(let row=0;row<=rows;row++)for(let col=0;col<=segments;col++){
        const [x,y,z,paint]=point(row/rows,2*Math.PI*col/segments);p.push(x,y,z);if(paint)c.push(paint.r,paint.g,paint.b);
        if(row<rows&&col<segments){const a=row*(segments+1)+col,b=a+segments+1;index.push(a,a+1,b,a+1,b+1,b);}
    }
    const g=new THREE.BufferGeometry();
    g.setAttribute('position',new THREE.Float32BufferAttribute(p,3));if(c.length)g.setAttribute('color',new THREE.Float32BufferAttribute(c,3));
    g.setIndex(index);g.computeVertexNormals();
    // Cierra la costura de la vuelta para que no se vea una línea.
    const n=g.attributes.normal,A=new THREE.Vector3(),B=new THREE.Vector3();
    for(let row=0;row<=rows;row++){const a=row*(segments+1),b=a+segments;A.fromBufferAttribute(n,a).add(B.fromBufferAttribute(n,b)).normalize();n.setXYZ(a,A.x,A.y,A.z);n.setXYZ(b,A.x,A.y,A.z);}
    return g;
}
const turned=(profile,steps=14,segments=20)=>rings(steps,segments,(t,a)=>{
    const y=THREE.MathUtils.lerp(profile[0][0],profile.at(-1)[0],t);
    return [sample(profile,y,1)*Math.sin(a),y,sample(profile,y,2)*Math.cos(a)];
});
const oval=(w,h,d,detail=2)=>blob(1,detail).scale(w,h,d);

// altura, ancho, frente, nuca
const HEAD=[[.03,.03,.04,.03],[.06,.10,.115,.085],[.11,.163,.165,.125],[.18,.214,.200,.165],[.26,.236,.210,.200],
    [.35,.237,.206,.220],[.44,.222,.192,.216],[.52,.180,.155,.178],[.575,.118,.103,.116],[.605,.052,.046,.050],[.614,.003,.003,.003]];
const EYE_X=.096,EYE_Y=.322;
function relief(x,y){
    const side=Math.abs(x);
    return .020*bump(side,y,.125,.212,.07,.055)-.012*bump(side,y,EYE_X,EYE_Y+.01,.06,.06)+.012*bump(x,y,0,.155,.09,.045)+.010*bump(side,y,.09,.415,.08,.035);
}
function front(x,y){
    const w=sample(HEAD,y,1);
    return sample(HEAD,y,2)*Math.sqrt(Math.max(0,1-(x/w)**2))+relief(x,y);
}

function face(head,look){
    const {skin,hair,eyes,smile,lashes,freckles,wears,figure}=look,brows={boy:1.3,girl:.72}[figure]??1,art=new Sculpture(),base=color(skin),blush=mix(skin,'#ff5d4f',.42);
    art.add(rings(34,40,(t,a)=>{
        const y=.03+t*.584,s=Math.sin(a),f=Math.cos(a),x=sample(HEAD,y,1)*s;
        const z=sample(HEAD,y,f>=0?2:3)*f+Math.max(0,f)**2*relief(x,y);
        const cheek=.8*bump(Math.abs(x),y,.145,.205,.062,.048)*Math.max(0,f);
        return [x,y,z,base.clone().lerp(blush,cheek).multiplyScalar(.86+.16*Math.min(1,t*2.2))];
    }),null,0,0,0,{paint:'satin'});
    // Nariz redondita, orejas y boca.
    const warm=mix(skin,'#ff6a55',.22);
    art.add(oval(.036,.031,.036),warm,0,.244,front(0,.244)+.012,{paint:'satin'});
    for(const s of [-1,1]){
        art.add(oval(.017,.015,.018,1),warm,s*.028,.237,front(.028,.237)+.004,{paint:'satin'});
        art.add(oval(.036,.066,.04),skin,s*.238,.27,-.012,{rz:-s*.22,ry:s*.3,paint:'satin'});
        art.add(oval(.017,.042,.024,1),warm,s*.258,.272,.008,{rz:-s*.22,paint:'satin'});
        if(wears.has('earrings'))art.add(blob(.019,1),'#ffd257',s*.252,.205,.012,{paint:'gloss'});
    }
    const mouth=(fx,fy,lift,tintColor,paint='satin')=>{
        // Superficie apoyada sobre la cara: fx recorre el ancho, fy el alto de la sonrisa.
        const p=[],index=[],n=14;
        for(let i=0;i<=n;i++)for(let j=0;j<=4;j++){
            const u=i/n*2-1,[top,bottom]=fy(u),x=fx*u,y=top+(bottom-top)*j/4;p.push(x,y,front(x,y)+lift);
            if(i<n&&j<4){const a=i*5+j;index.push(a,a+1,a+5,a+1,a+6,a+5);}
        }
        const g=new THREE.BufferGeometry();g.setAttribute('position',new THREE.Float32BufferAttribute(p,3));g.setIndex(index);g.computeVertexNormals();
        art.add(g,tintColor,0,0,0,{paint});
    };
    const curve=u=>.146+.030*u*u;
    if(smile){
        mouth(.078,u=>[curve(u),curve(u)-.052*(1-u*u)**.7],.004,'#6e1f2b');
        mouth(.066,u=>[curve(u)-.001,curve(u)-.018*(1-u*u)**.5],.007,'#fffaf0','gloss');
        mouth(.040,u=>[curve(u)-.034,curve(u)-.034-.017*(1-u*u)**.6],.007,'#f0697a');
    }
    const lip=[-1,-.6,-.2,.2,.6,1].map(u=>[u*.082,curve(u)+(Math.abs(u)===1?.006:0),front(u*.082,curve(u))+.004]);
    art.tube(lip,(smile?.0055:.0075)*(figure==='girl'?1.35:1),figure==='girl'?mix(skin,'#d6284f',.72):mix(skin,'#8f2a35',.62),{paint:'satin',steps:14,sides:6});
    // Cejas gruesas, separadas de la frente para que la expresión se lea de lejos.
    for(const s of [-1,1]){
        const brow=[[-.052,.446],[-.018,.466],[.024,.462],[.062,.430]].map(([dx,y])=>[s*(EYE_X+.004+dx),y,front(EYE_X+.004+dx,y)+.013]);
        art.tube(brow,.0135*brows,tint(hair,.86),{steps:10,sides:7});
        for(const end of [0,3])art.add(blob(.0135*brows,1),tint(hair,.86),...brow[end]);
    }
    if(freckles)for(const s of [-1,1])for(const [x,y] of [[.075,.222],[.105,.232],[.135,.220],[.092,.202],[.122,.198]])art.add(oval(.0065,.0065,.004,1),mix(skin,'#8a3a1c',.5),s*x,y,front(x,y)+.002,{paint:'satin'});
    if(wears.has('glasses')){
        const z=front(EYE_X,EYE_Y)+.040;
        for(const s of [-1,1]){
            art.add(new THREE.TorusGeometry(.090,.0095,8,30),'#3a3350',s*(EYE_X+.006),EYE_Y-.004,z,{ry:s*.16,paint:'gloss'});
            art.tube([[s*.190,EYE_Y+.01,z-.018],[s*.235,EYE_Y+.005,z-.10],[s*.250,.315,-.01]],.0085,'#3a3350',{steps:10,sides:6});
        }
        art.tube([[-.016,EYE_Y+.012,z+.012],[0,EYE_Y+.022,z+.016],[.016,EYE_Y+.012,z+.012]],.0085,'#3a3350',{steps:6,sides:6});
    }
    const skinMesh=art.meshes();skinMesh.forEach(m=>head.add(m));
    for(const s of [-1,1]){
        const eye=new THREE.Group();eye.name=s<0?'eyeL':'eyeR';
        eye.position.set(s*EYE_X,EYE_Y,front(EYE_X,EYE_Y)-.036);eye.rotation.y=s*.13;head.add(eye);
        const ball=new Sculpture(),inward=0,dark=tint(eyes,.38);
        ball.add(oval(.078,.090,.062,3),'#fffdf8',0,0,0,{paint:'gloss'});
        ball.add(oval(.053,.057,.026,3),dark,inward,-.002,.043,{paint:'gloss'});
        ball.add(oval(.047,.050,.026,3),eyes,inward,-.004,.0455,{paint:'gloss',top:tint(eyes,.55)});
        ball.add(oval(.027,.031,.014,2),'#120c12',inward,-.002,.0605,{paint:'gloss'});
        ball.add(oval(.0135,.015,.006,1),'#ffffff',inward-.018,.023,.0725,{paint:'glow'});
        ball.add(oval(.006,.007,.004,1),'#ffffff',inward+.019,-.021,.0705,{paint:'glow'});
        // Pestaña superior apoyada en el borde del ojo: mirada abierta y tierna.
        const lash=[];
        for(let i=0;i<=10;i++){const a=Math.PI*(.90-.80*i/10);lash.push([Math.cos(a)*.0715,Math.sin(a)*.083,.031]);}
        ball.tube(lash,lashes?.0068:figure==='girl'?.0058:.0045,'#3a2422',{steps:18,sides:6});
        if(figure==='girl'&&!lashes)for(const i of [9,10]){const [x,y,z]=lash[s>0?i:10-i];ball.tube([[x,y,z],[x+s*.008,y+.005,z+.005],[x+s*.014,y+.012,z+.003]],.0032,'#3a2422',{steps:4,sides:5});}
        if(lashes)for(const i of [8,9,10]){const [x,y,z]=lash[s>0?i:10-i];ball.tube([[x,y,z],[x+s*.012,y+.006,z+.006],[x+s*.022,y+.018,z+.004]],.003,'#3a2422',{steps:4,sides:5});}
        ball.meshes().forEach(m=>eye.add(m));
    }
}

/** Mechón modelado: grueso en el medio y con punta suave. */
function lock(art,points,width,depth,tone,light){
    const path=new THREE.CatmullRomCurve3(points.map(p=>new THREE.Vector3(...p))),center=new THREE.Vector3(0,.3,-.02),low=color(tone),high=color(light);
    const g=rings(16,12,(t,a)=>{
        const p=path.getPointAt(t),along=path.getTangentAt(t),out=p.clone().sub(center).normalize();
        const side=out.clone().cross(along).normalize(),up=along.clone().cross(side).normalize();
        if(up.dot(out)<0)up.negate();
        const k=Math.max(.02,Math.sin(Math.PI*(.12+.88*t))**.62),ridge=1+.10*Math.cos(3*a);
        p.addScaledVector(side,Math.sin(a)*width*k).addScaledVector(up,Math.cos(a)*depth*k*ridge);
        return [p.x,p.y,p.z,low.clone().lerp(high,Math.max(0,Math.cos(a))*.55+.25*Math.cos(3*a)*.4)];
    });
    // El sentido de la malla depende de la curva: se corrige mirando hacia afuera.
    const n=g.attributes.normal,p=g.attributes.position,i=8*13,c=path.getPointAt(.5);
    if(new THREE.Vector3().fromBufferAttribute(n,i).dot(new THREE.Vector3().fromBufferAttribute(p,i).sub(c))<0){g.index.array.reverse();for(let k=0;k<n.count;k++)n.setXYZ(k,-n.getX(k),-n.getY(k),-n.getZ(k));}
    art.add(g,null,0,0,0,{paint:'satin'});
}
function hairdo(head,{hair,style,reverse,wears}){
    const art=new Sculpture(),deep=tint(hair,.72),shine=mix(hair,'#ffc79a',.22),long=['bob','waves','long','braids'].includes(style),flat=style==='buzz'?.955:1;
    art.add(rings(26,48,(t,a)=>{
        const f=Math.cos(a),s=Math.sin(a);
        const nape=THREE.MathUtils.smoothstep(-f,.08,.55);
        const edge=.80+.62*(1-Math.max(0,f))+(long?.92:.74)*nape+.035*Math.cos(13*a)*nape+.10*reverse*s*Math.max(0,f);
        const phi=Math.max(.004,t)*Math.min(edge,long?2.36:2.2),strands=1+.022*Math.cos(11*a+4*t*reverse)*Math.sin(Math.PI*Math.min(1,t*1.1));
        const r=strands*(1+.03*t)*flat;
        const y=.315+.315*Math.cos(phi)*(phi<1.57?1:.86)*flat;
        return [-.262*r*Math.sin(phi)*s,y,-.022+.258*r*Math.sin(phi)*f,deep.clone().lerp(shine,THREE.MathUtils.clamp(.28+.55*Math.cos(phi)+.22*Math.cos(11*a+4*t*reverse),0,1))];
    }),null,0,0,0,{paint:'satin'});
    const l=(points,w,d,light=shine)=>lock(art,points.map(([x,y,z])=>[x*reverse,y,z]),w,d,tint(hair,.86),light);
    if(style==='buzz'){
        // Rapado: solo el casquete, apoyado sobre la cabeza.
    }else if(style==='spiky'){
        for(const s of [-1,1])l([[s*.225,.44,.075],[s*.245,.38,.06],[s*.243,.31,.055],[s*.236,.25,.06]],.024,.016);
        for(const [x,z,lean] of [[-.17,.12,-.05],[-.06,.17,-.02],[.06,.17,.03],[.17,.12,.06],[-.15,.0,-.05],[0,.04,.01],[.15,.0,.05],[-.08,-.12,-.03],[.09,-.12,.04]])
            l([[x*.8,.49,z],[x,.60,z*1.08],[x+lean*.6,.68,z*1.12+.02],[x+lean*1.4,.755-.25*Math.abs(x),z*1.05+.045]],.062,.050);
    }else if(style==='fringe'){
        for(const s of [-1,1])l([[s*.215,.50,.09],[s*.250,.42,.07],[s*.250,.33,.055],[s*.240,.23,.055]],.036,.022);
        for(const x of [-.19,-.115,-.04,.04,.115,.19])l([[x*.35,.635,.0],[x*.75,.625,.13],[x*1.02,.55,.205-.35*x*x],[x*1.14+.012,.445+.012*Math.cos(x*50),.222-1.3*x*x]],.050,.032);
    }else if(style==='sidePart'){
        for(const s of [-1,1])l([[s*.225,.44,.075],[s*.245,.38,.06],[s*.243,.31,.055],[s*.236,.25,.06]],.024,.016);
        l([[-.13,.54,.10],[-.02,.655,.17],[.12,.63,.19],[.215,.50,.15]],.085,.052);
        l([[-.12,.57,.05],[.0,.69,.09],[.15,.655,.10],[.25,.51,.06]],.085,.050);
        l([[-.10,.58,-.03],[.03,.69,.0],[.17,.64,.0],[.25,.49,-.03]],.085,.045);
        l([[-.11,.53,.13],[-.19,.53,.12],[-.235,.45,.08],[-.24,.36,.03]],.055,.034);
    }else if(style==='bob'||style==='long'){
        l([[-.10,.56,.12],[.03,.60,.19],[.16,.53,.19],[.235,.38,.14],[.245,.25,.10]],.080,.040);
        l([[-.07,.57,.13],[-.17,.53,.16],[-.235,.39,.13],[-.25,.24,.09]],.072,.038);
        for(const s of [-1,1]){
            l([[s*.19,.48,-.02],[s*.275,.34,-.01],[s*.285,.17,.01],[s*.215,.075,.05]],.082,.052);
            l([[s*.14,.45,-.16],[s*.23,.30,-.17],[s*.235,.15,-.15],[s*.15,.06,-.10]],.092,.055);
        }
        l([[0,.45,-.23],[0,.30,-.265],[0,.15,-.24],[0,.055,-.17]],.115,.055);
        if(style==='long')art.add(oval(.205,.235,.075),tint(hair,.8),0,.09,-.205,{paint:'satin',top:shine});
        if(style==='long')for(const x of [-.17,-.085,0,.085,.17])l([[x,.42,-.21],[x*1.25,.20,-.27],[x*1.25,-.02,-.25],[x*1.1,-.17-.02*Math.cos(x*20),-.205]],.075,.045);
    }else if(style==='waves'){
        // Rulos grandes y redondos.
        for(let i=0;i<34;i++){
            const h=.97-1.18*(i+.5)/34,a=i*2.39996,s=Math.sqrt(Math.max(0,1-h*h)),x=Math.sin(a)*s,z=Math.cos(a)*s;
            if(z>.35&&h<.50)continue;
            const r=.072+.016*((i*7)%3);art.add(blob(r,2),tint(hair,.8),x*.245,.335+h*.30,-.035+z*.235,{paint:'satin',top:shine});
        }
    }else{
        l([[-.02,.575,.12],[.11,.575,.17],[.21,.47,.13],[.245,.34,.05]],.080,.036);
        l([[.02,.575,.12],[-.10,.575,.17],[-.205,.47,.13],[-.245,.34,.05]],.080,.036);
        if(style==='pony'){
            art.add(new THREE.TorusGeometry(.052,.022,8,20),'#ff8f5a',0,.49,-.262,{rx:-.5});
            l([[0,.49,-.25],[0,.50,-.36],[.02,.30,-.43],[-.01,.06,-.37]],.085,.075);
            l([[0,.48,-.25],[.03,.45,-.35],[.05,.27,-.38],[.04,.10,-.33]],.055,.05);
        }else if(style==='braids'){
            for(const s of [-1,1]){
                for(let i=0;i<7;i++)art.add(oval(.052-.003*i,.040,.046-.003*i,2),tint(hair,i%2?.8:.95),s*(.262+.010*i),.27-i*.056,.005+.012*i,{rz:s*(i%2?.5:-.5),paint:'satin',top:shine});
                art.add(new THREE.TorusGeometry(.026,.013,7,16).rotateX(Math.PI/2),'#ff8f5a',s*.328,-.118,.085);
                art.add(blob(.034,2).scale(.8,1.2,.8),tint(hair,.86),s*.332,-.155,.09,{paint:'satin'});
            }
        }else{
        const coil=(r,y,k)=>art.add(new THREE.TorusGeometry(r,k,12,26).rotateX(Math.PI/2),tint(hair,.86),0,y,-.07,{paint:'satin',top:shine,rx:-.25});
        coil(.072,.655,.055);coil(.045,.715,.046);art.add(blob(.05,2),shine,0,.745,-.085,{paint:'satin'});
        art.add(new THREE.TorusGeometry(.082,.018,8,22).rotateX(Math.PI/2),'#ff8f5a',0,.612,-.062,{rx:-.25});
        }
    }
    if(wears.has('headband'))art.tube(Array.from({length:13},(_,i)=>{const a=Math.PI*(i/12-.5);return [Math.sin(a)*(style==='waves'?.325:.288),.345+Math.cos(a)*(style==='waves'?.335:.285),.045];}),.021,'#ff6f91',{steps:30,sides:8});
    if(wears.has('bow')){
        for(const s of [-1,1])art.add(oval(.062,.044,.026,2),'#ff6f91',.17+s*.055,.565+s*-.022,.10,{rz:s*.35-.35});
        art.add(blob(.024,1),'#ffb3c6',.17,.565,.118);
    }
    art.meshes().forEach(m=>head.add(m));
}

const BUILDS=[{w:1,belly:0},{w:.88,belly:-.012},{w:1.16,belly:.045}];
function sculpt(look){
    const {shirt='#748677',skin='#c88e6d',pants='#536264',hair='#563420',eyes='#725034',style='sidePart',apron=false,outerwear='shirt',reverse=1,exact=false,figure}=look,girl=figure==='girl',headWidth=look.headWidth??{boy:1.03,girl:.98}[figure]??1;
    const dressy=['bob','bun'].includes(style),{lashes=dressy,freckles=false,extras=dressy?['earrings']:[]}=look,wears=new Set(extras);
    // Arriba y abajo se combinan; el vestido ocupa los dos lugares.
    const dress=outerwear==='dress'&&!apron,legs=apron||dress?'':look.legs??'pants',overalls=legs==='overalls',bag=!apron&&(outerwear==='satchel'||wears.has('bag'));
    const seed=[...shirt+hair].reduce((n,ch)=>n+ch.charCodeAt(0),0),build=figure?BUILDS[0]:BUILDS[seed%3],group=new THREE.Group();
    const bone=(name,parent,x,y,z)=>{const b=new THREE.Group();b.name=name;b.position.set(x,y,z);parent.add(b);return b;};
    // La cadera lleva las piernas; el pecho gira aparte y lleva brazos y cabeza.
    const pelvis=bone('pelvis',group,0,HIP,0),chest=bone('chest',pelvis,0,.06,0),onHips=[0,-HIP,0],onChest=[0,-HIP-.06,0];
    // Colores más vivos y piel más luminosa que las fotos: así respira el dibujo animado.
    const vivid=(value,s,l)=>{const c=color(value),h={};if(exact)return c;c.getHSL(h);return c.setHSL(h.h,Math.min(1,h.s*s),THREE.MathUtils.clamp(h.l*l,.03,.72));};
    const cloth=vivid(shirt,1.7,1.5),denim=vivid(pants,1.7,1.35),flesh=vivid(skin,1.0,1.27),eyeTone=vivid(eyes,1.35,1.9);
    const clothLight=mix(cloth,'#ffffff',.24),clothDark=tint(cloth,.72);
    const named=(art,name,parent,at=[0,0,0])=>{for(const m of art.meshes()){m.name=name;m.position.set(...at);parent.add(m);}};

    // Varón: hombros anchos y torso recto. Mujer: hombros angostos, cintura marcada y cadera.
    const profile=figure==='boy'?[[.74,.135,.105],[.79,.166,.126],[.90,.173,.134],[1.02,.187,.136],[1.12,.197,.126],[1.19,.170,.108],[1.25,.104,.086],[1.28,.074,.070]]
        :girl?[[.74,.150,.112],[.80,.177,.130],[.89,.158,.120],[.98,.147,.117],[1.07,.152,.120],[1.14,.153,.110],[1.20,.130,.095],[1.25,.084,.076],[1.28,.060,.060]]
        :[[.74,.135,.105],[.79,.172*build.w,.128+build.belly],[.90,.176*build.w,.136+build.belly],[1.02,.172*build.w,.132+build.belly*.5],[1.13,.176*build.w,.120],[1.20,.150,.104],[1.25,.095,.082],[1.28,.068,.066]];
    const depth=(x,y)=>sample(profile,y,2)*Math.sqrt(Math.max(0,1-(x/sample(profile,y,1))**2));
    // Con vestido, pollera o short las piernas van descubiertas, con medias.
    const bareLegs=dress||['skirt','shorts'].includes(legs),football=outerwear==='sport'&&legs==='shorts',shoulder={boy:.190,girl:.150}[figure]??.172*build.w,limb={boy:1.06,girl:.88}[figure]??1;
    const seat=dress?cloth:denim;
    const hips=new Sculpture().add(oval(.165*build.w,.092,.112+build.belly*.6),seat,0,.76,0);named(hips,'hips',pelvis,onHips);
    const torso=new Sculpture().add(turned(profile,18,26),cloth);
    torso.add(new THREE.TorusGeometry(1,.13,8,28).rotateX(Math.PI/2).scale(.165*build.w,.13,.125+build.belly),clothDark,0,.785,0);
    named(torso,'torso',chest,onChest);
    const body=new Sculpture(),edge=(x,y,out=.008)=>[x,y,depth(x,y)+out];
    body.add(new THREE.CylinderGeometry(...({boy:[.066,.078]}[figure]??(girl?[.050,.058]:[.058,.068])),.13,16),flesh,0,1.30,0,{paint:'satin'});
    if(outerwear==='jacket'&&!apron){
        // Buzo con capucha y bolsillo.
        body.add(new THREE.TorusGeometry(.095,.042,10,24).rotateX(Math.PI/2),clothLight,0,1.245,-.02,{rx:-.28});
        if(!overalls)body.tube([edge(-.1,.93,.012),edge(-.07,.985,.016),edge(.07,.985,.016),edge(.1,.93,.012)],.012,clothDark);
        for(const s of [-1,1]){body.tube([edge(s*.035,1.205,.03),edge(s*.045,1.13,.022),edge(s*.04,1.05,.018)],.007,'#fff6e2');body.add(blob(.012,1),'#fff6e2',...edge(s*.04,1.045,.018));}
    }else if(outerwear==='sport'&&!apron){
        // Camiseta de fútbol con cuello, vivos y el número 10.
        const white='#fffaf0';
        body.add(new THREE.TorusGeometry(.078,.014,8,24).rotateX(Math.PI/2),white,0,1.243,.004,{rx:.12});
        for(const s of [-1,1])body.tube([edge(s*.135,1.10,.005),edge(s*.128,1.0,.005),edge(s*.13,.90,.005),edge(s*.135,.81,.005)],.011,white);
        if(!overalls)body.tube([edge(-.062,1.095,.006),edge(-.036,1.125,.006),edge(-.036,1.06,.006),edge(-.036,.985,.006)],.011,white,{steps:20});
        if(!overalls)body.tube(Array.from({length:17},(_,i)=>{const a=i/16*Math.PI*2;return edge(.030+.032*Math.sin(a),1.055+.068*Math.cos(a),.006);}),.011,white,{steps:32});
    }else{
        for(const s of [-1,1])body.add(oval(.056,.018,.034,1),clothLight,s*.045,1.245,.062,{rz:s*.55,rx:.6});
        for(const y of [1.17,1.08,.99])if(!apron)body.add(oval(.011,.011,.006,1),'#fff6e2',...edge(0,y,.004),{paint:'satin'});
        if(!apron)body.tube([edge(0,1.225,.002),edge(0,1.10,.003),edge(0,.96,.003),edge(0,.82,.003)],.005,clothDark);
    }
    if(outerwear==='stripes'&&!apron)for(const y of [.86,.965,1.07]){
        const band=[0,.013,.027,.040].map(d=>[y+d,sample(profile,y+d,1)+.0035,sample(profile,y+d,2)+.0035]);
        body.add(turned(band,3,26),'#fff8ea');
    }
    if(overalls){
        // Jardinero: pechera con bolsillo, breteles y botones.
        const bib=[[.80,.150],[.88,.140],[.97,.122],[1.06,.105]],n=10,pts=[],index=[];
        bib.forEach(([y,half],row)=>{for(let i=0;i<=n;i++){const x=(i/n*2-1)*half;pts.push(x,y,depth(x,y)+.014);if(row<3&&i<n){const a=row*(n+1)+i;index.push(a,a+1,a+n+1,a+1,a+n+2,a+n+1);}}});
        const g=new THREE.BufferGeometry();g.setAttribute('position',new THREE.Float32BufferAttribute(pts,3));g.setIndex(index);g.computeVertexNormals();
        body.add(g,denim).tube([edge(-.105,1.06,.015),edge(0,1.062,.017),edge(.105,1.06,.015)],.009,mix(denim,'#ffffff',.3));
        body.box(.10,.075,.012,mix(denim,'#ffffff',.14),0,.94,depth(0,.94)+.018,{r:.006});
        for(const s of [-1,1]){
            body.tube([edge(s*.09,1.05,.018),edge(s*.10,1.15,.016),[s*.092,1.235,.02],[s*.07,1.20,-.088],[s*.04,1.05,-.135],[s*.05,.82,-.135]],.017,denim,{steps:26});
            body.add(blob(.016,1),'#ffd257',...edge(s*.088,1.045,.028),{paint:'gloss'});
        }
    }
    if(dress){
        const skirt=new Sculpture().add(turned([[.44,.262,.250],[.54,.232,.215],[.66,.198,.172],[.76,.178*build.w,.140+build.belly],[.83,.172*build.w,.130+build.belly]],12,30),cloth);
        skirt.add(new THREE.TorusGeometry(1,.045,8,34).rotateX(Math.PI/2).scale(.262,.2,.250),clothLight,0,.445,0);
        skirt.add(new THREE.TorusGeometry(1,.1,8,28).rotateX(Math.PI/2).scale(.170*build.w,.17,.132+build.belly),clothLight,0,.815,0);
        skirt.meshes().forEach(m=>{m.position.set(...onHips);pelvis.add(m);});
    }
    if(legs==='skirt'){
        // Pollera tableada, con cinturilla.
        const rows=[[.47,.262,.246],[.56,.234,.214],[.67,.203,.176],[.77,.183,.146],[.82,.178,.136]],skirt=new Sculpture();
        skirt.add(rings(14,96,(t,a)=>{const y=.47+t*.35,fold=1+.045*(1-t)*Math.cos(16*a);return [sample(rows,y,1)*fold*Math.sin(a),y,sample(rows,y,2)*fold*Math.cos(a),mix(denim,'#ffffff',.10+.12*Math.cos(16*a)*(1-t))];}),null);
        skirt.add(new THREE.TorusGeometry(1,.1,8,28).rotateX(Math.PI/2).scale(.180,.2,.138),tint(denim,.75),0,.815,0);
        skirt.meshes().forEach(m=>{m.position.set(...onHips);pelvis.add(m);});
    }
    if(bag){
        body.tube([[.13,1.215,-.03],edge(.09,1.17,.014),edge(0,1.05,.016),edge(-.11,.92,.016),[-.185*build.w,.83,.02]],.015,'#9a5a34',{steps:22});
        body.tube([[.13,1.215,-.03],[.09,1.14,-.125],[0,1.02,-.145],[-.11,.90,-.13],[-.185*build.w,.83,-.02]],.015,'#9a5a34',{steps:22});
        body.box(.09,.19,.22,'#b06a3c',-.225*build.w,.76,0,{r:.035,top:'#d98d56'}).box(.1,.10,.225,'#8c4f2e',-.227*build.w,.815,0,{r:.035});
        body.add(blob(.016,1),'#ffd257',-.28*build.w,.775,0,{paint:'gloss'});
    }
    if(apron){
        const cream='#fff4dc',panel=(rows,out,tone,top)=>{
            const p=[],index=[],n=10;
            rows.forEach(([y,w,z],r)=>{for(let i=0;i<=n;i++){const x=(i/n*2-1)*w;p.push(x,y,(z??depth(x,y))*(z?Math.sqrt(Math.max(.2,1-(x/.30)**2)):1)+out);if(r<rows.length-1&&i<n){const a=r*(n+1)+i;index.push(a,a+1,a+n+1,a+1,a+n+2,a+n+1);}}});
            const g=new THREE.BufferGeometry();g.setAttribute('position',new THREE.Float32BufferAttribute(p,3));g.setIndex(index);g.computeVertexNormals();body.add(g,tone,0,0,0,{top});
        };
        const belly=.150+build.belly;
        panel([[.55,.185,belly+.03],[.66,.175,belly+.018],[.78,.158,belly+.004],[.88,.140],[1.0,.116],[1.13,.096]],.016,'#f3dcb8',cream);
        body.tube([[-.17*build.w,.86,.05],edge(-.10,.865,.022),edge(0,.865,.024),edge(.10,.865,.022),[.17*build.w,.86,.05]],.014,cloth);
        for(const s of [-1,1])body.tube([edge(s*.088,1.12,.02),edge(s*.098,1.19,.018),[s*.085,1.25,.02],[s*.06,1.255,-.07]],.013,cream);
        // Bolsillo con corazoncito bordado.
        body.box(.15,.10,.02,cloth,0,.735,belly+.038,{r:.009,rx:-.12});
        for(const s of [-1,1])body.add(oval(.017,.017,.008,1),'#ff6b6b',s*.013,1.045,depth(0,1.045)+.024);
        body.add(oval(.017,.024,.008,1),'#ff6b6b',0,1.027,depth(0,1.027)+.024);
    }
    body.meshes().forEach(m=>{m.position.set(...onChest);chest.add(m);});

    for(const s of [-1,1]){
        const L=s<0?'L':'R',leg=bone(s<0?'left':'right',pelvis,s*.083*build.w,0,0);
        // Muslo y pantorrilla terminan en la misma medida redonda: la rodilla se dobla sin cortarse.
        const thigh=new Sculpture().add(turned([[-THIGH,.062,.066],[-.24,.066,.071],[-.10,.077,.082],[.02,.080,.086],[.06,.05,.06]],9,16),bareLegs?flesh:denim,0,0,0,{paint:bareLegs?'satin':'soft'}).add(blob(1,2).scale(.0625,.064,.067),bareLegs?flesh:denim,0,-THIGH,0,{paint:bareLegs?'satin':'soft'});
        if(bareLegs){
            // Short: se ve en el equipo de fútbol y queda oculto bajo la pollera o el vestido.
            const wide=legs==='shorts'?.014:.004,hem=legs==='shorts'?-.24:-.17;
            thigh.add(turned([[hem,.070+wide*1.6,.075+wide*1.6],[-.10,.080+wide,.085+wide],[.02,.082+wide*.4,.088+wide*.4],[.065,.05,.06]],8,18),seat);
            if(legs==='shorts')thigh.add(new THREE.TorusGeometry(1,.09,7,20).rotateX(Math.PI/2).scale(.092,.09,.097),football?'#fffaf0':mix(denim,'#ffffff',.3),0,hem+.004,0);
        }
        thigh.meshes().forEach(m=>leg.add(m));
        const shin=bone('shin'+L,leg,0,-THIGH,0),low=new Sculpture().add(turned(bareLegs?[[-.285,.043,.046],[-.20,.050,.055],[-.09,.059,.066],[0,.062,.066],[.03,.045,.05]]:[[-.275,.060,.062],[-.20,.056,.060],[-.09,.061,.068],[0,.062,.066],[.03,.045,.05]],9,16),bareLegs?flesh:denim,0,0,0,{paint:bareLegs?'satin':'soft'});
        if(bareLegs){
            const top=football?-.10:-.215,sock=football?cloth:'#fffaf0';
            low.add(turned([[-.295,.045,.048],[-.20,.0545,.0595],[-.10,.0635,.0705]].filter(r=>r[0]<top-.001).concat([[top,top>-.15?.0635:.054,top>-.15?.0705:.059]]),7,16),sock).add(new THREE.TorusGeometry(1,.13,7,18).rotateX(Math.PI/2).scale(top>-.15?.062:.053,.09,top>-.15?.069:.058),football?'#fffaf0':'#ffe9d6',0,top,0);
        }else low.add(new THREE.TorusGeometry(.055,.016,7,16).rotateX(Math.PI/2),mix(denim,'#ffffff',.35),0,-.262,0);
        low.add(new THREE.CylinderGeometry(.036,.038,.07,10),'#fff6e4',0,-.29,0);
        low.meshes().forEach(m=>shin.add(m));
        const foot=bone('foot'+L,shin,0,-SHIN,0),shoe=seed%2?'#ff7058':'#3fa7d6',boot=new Sculpture();
        boot.add(oval(.070,.062,.088),shoe,0,-.030,-.004,{top:mix(shoe,'#ffffff',.25)}).add(oval(.078,.050,.095),shoe,0,-.042,.080);
        boot.add(oval(.060,.030,.05,1),'#ffffff',0,-.038,.136);
        for(const z of [.045,.075])boot.add(new THREE.CapsuleGeometry(.008,.055,2,6).rotateZ(Math.PI/2),'#ffffff',0,.012-(z-.045)*.35,z);
        boot.meshes().forEach(m=>foot.add(m));
        named(new Sculpture().add(oval(.086,.022,.145),'#fff6e4',0,-.070,.046),'sole',foot);

        const arm=bone('arm'+L,chest,s*shoulder,1.165-HIP-.06,0),bare=apron||!['jacket','satchel','longsleeve'].includes(outerwear);
        const sleeve=new Sculpture().add(turned([[-.20,.047,.049],[-.15,.050,.053],[-.07,.056,.060],[0,.060,.066],[.04,.045,.052],[.058,.01,.012]],10,16),cloth);
        sleeve.add(blob(1,2).scale(.047,.049,.049),bare?flesh:cloth,0,-.20,0,{paint:bare?'satin':'soft'});
        if(bare)sleeve.add(new THREE.TorusGeometry(.048,.012,7,16).rotateX(Math.PI/2),clothDark,0,-.165,0);
        sleeve.meshes().forEach(m=>arm.add(m));
        const elbow=bone('elbow'+L,arm,0,-.20,0),fore=new Sculpture();
        fore.add(turned([[-.19,.031,.031],[-.10,.040,.041],[0,.046,.048],[.03,.03,.03]],7,14),bare?flesh:cloth,0,0,0,{paint:bare?'satin':'soft'});
        if(!bare)fore.add(new THREE.TorusGeometry(.036,.014,7,16).rotateX(Math.PI/2),clothDark,0,-.172,0);
        fore.meshes().forEach(m=>elbow.add(m));
        arm.scale.set(limb,1,limb);leg.scale.set(girl?.90:limb,1,girl?.90:limb);
        const hand=bone('hand'+L,elbow,0,-.20,0);
        const palm=new Sculpture().add(oval(.030,.046,.041),flesh,0,-.018,0,{paint:'satin'});
        for(let i=0;i<3;i++)palm.add(new THREE.CapsuleGeometry(.0145,.036,3,8),flesh,-s*.006,-.066+Math.abs(i-1)*.006,(i-1)*.026,{rz:-s*.22,paint:'satin'});
        palm.add(new THREE.CapsuleGeometry(.0145,.030,3,8),flesh,-s*.016,-.026,.042,{rx:-.75,paint:'satin'});
        palm.meshes().forEach(m=>hand.add(m));
    }
    const head=new THREE.Group();head.name='head';head.position.set(0,1.285-HIP-.06,.012);head.scale.set(1.08*headWidth,1.08,1.08);chest.add(head);
    face(head,{skin:flesh,hair,eyes:eyeTone,style,smile:look.smile??(apron||seed%2===0),lashes,freckles,wears,figure});
    hairdo(head,{hair:vivid(hair,1.15,1.15),style,reverse,wears});
    group.traverse(m=>{if(m.isMesh)m.receiveShadow=false;});
    return group;
}

export function createPerson(target,look={}) {
    const {phase:_,...style}=look,key=JSON.stringify(style);
    if(!castCache.has(key))castCache.set(key,sculpt(look));
    const group=castCache.get(key).clone(true);
    const rig=Object.fromEntries(boneNames.map(name=>[name,group.getObjectByName(name)]));
    const person={group,rig,left:rig.left,right:rig.right,armL:rig.armL,armR:rig.armR,
        phase:look.phase??0, serving:!!look.apron};
    target.add(group);
    posePerson(person,0,0,0);
    return person;
}

/** Ubica el tobillo en (z, y) y resuelve cadera, rodilla y pie. */
function stand(rig,side,L,z,y,pitch){
    const down=y-rig.pelvis.position.y,reach=Math.min(Math.hypot(z,down),(THIGH+SHIN)*.998);
    const acos=v=>Math.acos(THREE.MathUtils.clamp(v,-1,1));
    const hip=Math.atan2(z,-down)+acos((THIGH**2+reach**2-SHIN**2)/(2*THIGH*reach)),knee=Math.PI-acos((THIGH**2+SHIN**2-reach**2)/(2*THIGH*SHIN));
    rig[side].rotation.x=-hip;rig['shin'+L].rotation.x=knee;rig['foot'+L].rotation.x=pitch+hip-knee;
}
const ease=t=>t*t*(3-2*t);
/** Recorrido de un pie en una vuelta. «run» va de 0 (caminar) a 1 (correr: hay un momento sin apoyo). */
function step(cycle,length,run){
    const t=cycle-Math.floor(cycle),duty=THREE.MathUtils.lerp(.61,.40,run),lift=THREE.MathUtils.lerp(.045,.07,run);
    const heel=THREE.MathUtils.lerp(-.30,.10,run),toe=THREE.MathUtils.lerp(.55,.95,run);
    if(t<duty){
        const k=t/duty,push=ease(THREE.MathUtils.clamp((k-.55)/.45,0,1));
        return {z:length*(.5-k),y:ANKLE+lift*push,pitch:heel*(1-ease(Math.min(1,k/.2)))+toe*push};
    }
    // En el aire, el pie arranca y llega con la misma velocidad que tiene apoyado: no hay tirones.
    const k=(t-duty)/(1-duty),slope=-(1-duty)/duty,k2=k*k,k3=k2*k;
    const z=-.5*(2*k3-3*k2+1)+slope*(k3-2*k2+k)+.5*(3*k2-2*k3)+slope*(k3-k2);
    return {z:length*z,y:ANKLE+lift*(1-ease(Math.min(1,k*1.6)))+THREE.MathUtils.lerp(.062,.21,run)*Math.sin(Math.PI*k)**1.5,
        pitch:toe*(1-ease(Math.min(1,k*1.35)))+heel*ease(THREE.MathUtils.clamp((k-.45)/.55,0,1))};
}

/** Acciones que puede hacer una persona parada; el servidor acepta estas mismas. */
export const GESTURES=['wave','clap','cheer','dance'];
function act(name,rig,time,k){
    const mix=(joint,axis,value)=>{joint.rotation[axis]=THREE.MathUtils.lerp(joint.rotation[axis],value,k);};
    if(name==='wave'){
        mix(rig.armR,'x',0);mix(rig.armR,'z',2.05);mix(rig.elbowR,'x',0);mix(rig.elbowR,'z',.72+.30*Math.sin(time*9));rig.head.rotation.z+=k*.08;
        return;
    }
    const beat=Math.sin(time*(name==='clap'?15:name==='cheer'?8:6.4));
    for(const [L,s] of [['L',-1],['R',1]]){
        const arm=rig['arm'+L],elbow=rig['elbow'+L];
        if(name==='clap'){mix(arm,'x',-.98);mix(arm,'z',-s*(.27+.11*beat));mix(elbow,'x',-.42);mix(elbow,'z',0);}
        else if(name==='cheer'){mix(arm,'x',-.12);mix(arm,'z',s*(2.55+.16*beat));mix(elbow,'x',-.15);mix(elbow,'z',s*.25);}
        else{mix(arm,'x',-.75-.45*s*beat);mix(arm,'z',s*.42);mix(elbow,'x',-1.35);mix(elbow,'z',0);}
    }
    if(name==='cheer')rig.head.rotation.x-=k*.12;
    if(name==='dance'){rig.head.rotation.z+=k*.13*beat;rig.chest.rotation.z-=k*.13*beat;rig.chest.rotation.y+=k*.28*beat;}
}

/** Camina o corre según lo que avanza de verdad, para que los pies no patinen. «gesture» es una de GESTURES. */
export function posePerson(person,time,stride=0,attention=0,gesture=''){
    const {rig,phase,serving}=person,p=person.group.position,last=person.motion;
    const dt=last?THREE.MathUtils.clamp(time-last.time,0,.1):0;
    const m=person.motion??={cycle:phase*.37,walk:stride>.01?1:0,speed:1,act:0,name:'',x:p.x,z:p.z};
    const moved=Math.hypot(p.x-m.x,p.z-m.z),target=stride>.01?1:0;
    if(gesture&&gesture!==m.name&&m.act<.05)m.name=gesture;
    if(dt>0){
        const pace=moved>1e-4&&moved<1?moved/dt:0;
        if(target&&pace)m.speed+=(Math.min(pace,9)-m.speed)*Math.min(1,dt*8);
        m.walk+=(target-m.walk)*Math.min(1,dt*9);m.act+=((gesture&&gesture===m.name?1:0)-m.act)*Math.min(1,dt*7);
    }
    const run=THREE.MathUtils.smoothstep(m.speed,4.5,6),duty=THREE.MathUtils.lerp(.61,.40,run);
    const length=THREE.MathUtils.lerp(THREE.MathUtils.clamp(.27+.15*m.speed,.32,.72),.80,run);
    if(m.walk>.03)m.cycle+=Math.min(m.speed/(length/duty),3.1)*dt;
    Object.assign(m,{time,x:p.x,z:p.z});
    const w=m.walk,turn=m.cycle*Math.PI*2,idle=1-w,slow=time*1.15+phase*2,k=ease(Math.min(1,m.act))*idle;
    // La cadera se desliza casi pareja: sube apenas al pasar sobre el pie firme. Solo al correr hay rebote.
    const leg=THIGH+SHIN,reach=Math.sqrt((leg*.995)**2-(length*.46)**2);
    const middle=duty/2,glide=Math.cos((m.cycle-middle)*Math.PI*4);
    const strideHeight=THREE.MathUtils.lerp(ANKLE+Math.max(reach,leg*.90)+.012+.006*glide,HIP-.045-.030*glide,run);
    const hop=m.name==='cheer'?k*.10*Math.abs(Math.sin(time*8)):0,sway=m.name==='dance'?k*Math.sin(time*6.4):0,dip=m.name==='dance'?k*(.035+.02*Math.cos(time*12.8)):0;
    rig.pelvis.position.y=THREE.MathUtils.lerp(HIP-.003-.002*Math.sin(slow*2),strideHeight,w)+hop-dip;
    rig.pelvis.position.x=w*(1-run*.6)*.018*Math.sin(turn+.4)+idle*.016*Math.sin(slow*.6)+sway*.055;
    rig.pelvis.rotation.set(0,w*(.12+.10*run)*Math.cos(turn),w*.035*Math.sin(turn+.4)+idle*.018*Math.sin(slow*.6)+sway*.09,'YXZ');
    rig.chest.rotation.set(w*(.045+.20*run)+idle*.012*Math.sin(slow*2),-w*(.22+.18*run)*Math.cos(turn),-w*.045*Math.sin(turn+.4)-idle*.03*Math.sin(slow*.6),'YXZ');
    for(const [side,L,offset] of [['left','L',0],['right','R',.5]]){
        const f=step(m.cycle+offset,length,run);
        stand(rig,side,L,f.z*w,THREE.MathUtils.lerp(ANKLE,f.y,w)+hop,f.pitch*w+hop*3);
        rig[side].rotation.z=-rig.pelvis.rotation.z;
        // El brazo acompaña a la pierna contraria y el codo se cierra al ir hacia adelante.
        const forward=-Math.cos((m.cycle+offset)*Math.PI*2),s=L==='L'?-1:1,ready=serving?idle:0;
        rig['arm'+L].rotation.set(-w*((.38+.42*run)*forward+.04-.12*run)-ready*.34-idle*(1-ready)*.05,0,s*(.13+.03*idle*Math.sin(slow+s)));
        rig['elbow'+L].rotation.set(-w*(.36+1.05*run+(.24+.20*run)*forward)-idle*(ready?1.18:.24),ready?-s*.5*idle:0,0);
        rig['hand'+L].rotation.set(-.10*w*forward-.06,0,s*.05);
    }
    rig.head.rotation.y=attention+w*.10*Math.cos(turn)+idle*.09*Math.sin(slow*.43);
    // La cabeza compensa la inclinación del cuerpo y mira al frente.
    rig.head.rotation.x=-w*(.04+.17*run)+Math.sin(time*1.6+phase)*.015;
    rig.head.rotation.z=idle*.035*Math.sin(slow*.7)+w*.02*Math.sin(turn+.4);
    if(k>.01)act(m.name,rig,time,k);
    const clock=(time+phase*.23+.6)%4.7,blink=clock<.16?1-.94*Math.sin(Math.PI*clock/.16):1;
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
        target.position.copy(source.position);
        target.scale.copy(source.scale);
    }
}
