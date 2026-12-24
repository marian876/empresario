// Casas, locales y objetos de la calle, con formas mullidas y colores de película animada.
import * as THREE from './vendor/three.module.js';
import {Sculpture,blob,color,scatter,repaint,ROUND_FONT} from './film-look.mjs?v=1';

function standard(tint, options = {}) {
    return new THREE.MeshStandardMaterial({color: tint, roughness: .7, ...options});
}
const WALLS = ['#ffdc9c', '#f9a58e', '#a5dccd', '#a9cef2', '#f7bccb', '#fdeed3', '#cfc0ee', '#fdc68c'];
const ROOFS = ['#e2654a', '#3a8f9a', '#a4597a', '#d9553f', '#5b78b8'];
const ACCENTS = ['#2f9c95', '#e8604c', '#4d7fd1', '#f2a33c', '#8a63c9', '#4fa65a'];
const BLOOMS = ['#ff6f91', '#ffd23f', '#ffffff', '#ff9a3c', '#c792ff'];
const LEAVES = ['#5fb548', '#7ccb52', '#48a052'];
const CREAM = '#fff5e2';
const wrap = (list, i) => list[((i % list.length) + list.length) % list.length];
/** Colores de cada local: carpintería, toldo y emblema. */
export const SHOP_STYLE = {
    equipment: {trim: '#1f9e98', awning: '#16b3a6', emblem: '🛠️'}, market: {trim: '#58a63f', awning: '#6cc04a', emblem: '🧺'},
    bakery: {trim: '#ec6a4c', awning: '#ff7a59', emblem: '🍪'}, shop: {trim: '#3f86dc', awning: '#4f9bf0', emblem: '🏪'},
    printers: {trim: '#7a5fd0', awning: '#8f74e8', emblem: '🖨️'}, filaments: {trim: '#e2568a', awning: '#f56f9f', emblem: '🧵'},
    workshop: {trim: '#e08a2b', awning: '#ffa63f', emblem: '🚀'}, accessories: {trim: '#2c9db8', awning: '#3fb9d6', emblem: '✨'}
};

function arch(w, h, round) {
    const r = Math.min(round, w / 2, h / 2), shape = new THREE.Shape();
    shape.moveTo(-w / 2, -h / 2).lineTo(w / 2, -h / 2).lineTo(w / 2, h / 2 - r);
    shape.absarc(w / 2 - r, h / 2 - r, r, 0, Math.PI / 2).lineTo(-w / 2 + r, h / 2);
    shape.absarc(-w / 2 + r, h / 2 - r, r, Math.PI / 2, Math.PI);
    shape.closePath();return shape;
}
const slab = (shape, depth, bevel = .03) => new THREE.ExtrudeGeometry(shape, {depth, bevelEnabled: bevel > 0, bevelSize: bevel, bevelThickness: bevel, bevelSegments: 2, curveSegments: 5});
function frame(w, h, round, border, depth) {
    const shape = arch(w, h, round);
    shape.holes.push(new THREE.Path(arch(w - 2 * border, h - 2 * border, Math.max(.02, round - border)).getPoints(5).reverse()));
    return slab(shape, depth);
}

function flowers(art, x, y, z, width, seed, depth = .13) {
    const n = Math.round(width / .2);
    for (let i = 0; i < n; i++) {
        const dx = (i + .5) * width / n - width / 2, lift = .05 * Math.sin(i * 2.3 + seed);
        art.add(blob(.15), wrap(LEAVES, i + seed), x + dx, y + lift, z, {top: '#a4e06a', scale: [1, .85, .95]});
        art.add(blob(.075, 0), wrap(BLOOMS, seed + (i % 3)), x + dx + .03, y + .12 + lift, z + depth * .7, {top: '#fff3d8'});
        art.add(blob(.06, 0), wrap(BLOOMS, seed + (i % 3)), x + dx - .07, y + .03 - lift, z + depth);
    }
}
function windowAt(art, x, y, z, w, h, {accent, seed, planted, shutters = true, round = w / 2, far}) {
    art.add(slab(arch(w - .1, h - .1, round), .02, 0), '#5fb4dc', x, y, z + .01, {paint: 'gloss', top: '#d8f4ff'});
    if (far) {art.add(slab(arch(w + .12, h + .12, round), .02, 0), CREAM, x, y, z - .02);return;}
    art.add(frame(w + .16, h + .16, round + .08, .13, .1), CREAM, x, y, z);
    art.box(.075, h - .06, .08, CREAM, x, y, z + .07);
    art.box(w - .06, .075, .08, CREAM, x, y - h * .06, z + .07);
    // Reflejo pintado, como un trazo de pincel sobre el vidrio.
    for (const [dx, len] of [[-.2, .42], [-.07, .24]]) art.box(.055, len, .012, '#ffffff', x + dx * w, y - h * .27, z + .045, {rz: -.55, r: .004});
    if (shutters) for (const s of [-1, 1]) {
        const sx = x + s * (w / 2 + .3);
        art.box(.42, h, .085, accent, sx, y - .04, z + .07, {ry: -s * .16});
        for (let i = 0; i < 4; i++) art.box(.3, .1, .06, accent, sx, y - h * .36 + i * h * .22, z + .115, {ry: -s * .16, rx: -.35, top: '#ffffff'});
    }
    art.box(w + .42, .13, .3, CREAM, x, y - h / 2 - .1, z + .12, {r: .05});
    if (planted) {
        art.box(w + .16, .27, .32, '#d9683f', x, y - h / 2 + .06, z + .26, {r: .07, top: '#f58a58'});
        flowers(art, x, y - h / 2 + .27, z + .26, w + .1, seed);
    }
}
/** Tejas grandes y onduladas: una sola lámina escalonada por vertiente. */
function tiles(art, width, length, base, rise, tint, far) {
    const rows = far ? 3 : 6, waves = far ? 0 : Math.round(length / .52), columns = far ? 1 : waves * 6, run = width / 2 + .38;
    for (const side of [-1, 1]) {
        const p = [], c = [], index = [], tone = new THREE.Color(), main = color(tint);
        for (let row = 0; row < rows; row++) for (const edge of [0, 1]) for (let i = 0; i <= columns; i++) {
            const t = (row + edge) / rows, phase = far ? 0 : i / 6 + (row % 2) / 2;
            const bump = far ? .04 : .11 * Math.abs(Math.cos(phase * Math.PI));
            const droop = edge && !far ? .10 * Math.abs(Math.cos(phase * Math.PI)) : 0;
            const curl = .22 * t * t * t;
            p.push((i / columns - .5) * (length + .5), base + rise * (1 - t) + curl + bump + (edge ? .085 : 0) - .16 * t, side * (run * t + droop));
            const tile = Math.floor(phase + .5) * 7 + row * 13;
            tone.copy(main).offsetHSL(((tile % 5) - 2) * .006, 0, ((tile % 7) - 3) * .013).multiplyScalar(edge ? 1.12 : .74).toArray(c, c.length);
        }
        const stride = columns + 1;
        for (let line = 0; line < rows * 2 - 1; line++) for (let i = 0; i < columns; i++) {
            const a = line * stride + i, b = a + stride;
            if (side > 0) index.push(a, b, a + 1, b, b + 1, a + 1); else index.push(a, a + 1, b, b, a + 1, b + 1);
        }
        const g = new THREE.BufferGeometry();
        g.setAttribute('position', new THREE.Float32BufferAttribute(p, 3));g.setAttribute('color', new THREE.Float32BufferAttribute(c, 3));
        g.setIndex(index);g.computeVertexNormals();art.add(g);
        const under = [], faces = [];
        for (let k = 0; k <= 4; k++) for (const e of [-1, 1]) {const t = k / 4;under.push(e * (length / 2 + .22), base + rise * (1 - t) + .22 * t * t * t - .16 * t - .03, side * run * t);}
        for (let k = 0; k < 4; k++) {const a = k * 2;if (side > 0) faces.push(a, a + 1, a + 2, a + 1, a + 3, a + 2); else faces.push(a, a + 2, a + 1, a + 1, a + 2, a + 3);}
        const soffit = new THREE.BufferGeometry();soffit.setAttribute('position', new THREE.Float32BufferAttribute(under, 3));soffit.setIndex(faces);soffit.computeVertexNormals();
        art.add(soffit, color(tint).multiplyScalar(.6).getStyle());
    }
}
function awning(art, x, y, z, width, tint, reach = 1.2) {
    const n = Math.max(4, Math.round(width / .36)), step = width / n;
    const profile = Array.from({length: 6}, (_, i) => {const a = i / 5;return [reach * a, -.62 * a ** 1.7];});
    for (let i = 0; i < n; i++) {
        const cloth = i % 2 ? '#fff8ea' : tint, left = x - width / 2 + i * step;
        for (const face of [1, -1]) {
            const p = [], index = [];
            for (const [dz, dy] of profile) p.push(left, y + dy, z + dz, left + step, y + dy, z + dz);
            // Festón redondeado de cada franja.
            const top = p.length / 3 - 2, [dz, dy] = profile.at(-1);
            for (let k = 1; k < 6; k++) {const a = Math.PI * k / 6;p.push(left + step / 2 - Math.cos(a) * step / 2, y + dy - .06 - Math.sin(a) * .15, z + dz + .02);}
            for (let k = 0; k < 5; k++) {const a = k * 2;index.push(a, a + 2, a + 1, a + 1, a + 2, a + 3);}
            for (let k = 0; k < 5; k++) index.push(top + 1, k ? top + 1 + k : top, top + 2 + k);
            if (face < 0) index.reverse();
            const g = new THREE.BufferGeometry();g.setAttribute('position', new THREE.Float32BufferAttribute(p, 3));g.setIndex(index);g.computeVertexNormals();
            art.add(g, face > 0 ? cloth : color(cloth).multiplyScalar(.72).getStyle());
        }
    }
    art.box(width + .1, .1, .12, CREAM, x, y + .02, z + .04);
}
function signTexture(text, emblem, tint, hanging) {
    const c = document.createElement('canvas');c.width = 1024;c.height = hanging ? 420 : 200;
    const g = c.getContext('2d');g.fillStyle = tint;g.fillRect(0, 0, c.width, c.height);
    const glow = g.createLinearGradient(0, 0, 0, c.height);glow.addColorStop(0, '#ffffff50');glow.addColorStop(.5, '#ffffff00');glow.addColorStop(1, '#00000022');
    g.fillStyle = glow;g.fillRect(0, 0, c.width, c.height);
    g.textAlign = 'center';g.textBaseline = 'middle';g.lineJoin = 'round';
    let size = hanging ? 150 : 128;const room = hanging ? 960 : 800;
    do {g.font = `800 ${size}px ${ROUND_FONT}`;size -= 4;} while (g.measureText(text).width > room - 40);
    const x = 512 + (hanging ? 0 : 60), y = hanging ? 300 : 104;
    g.strokeStyle = '#3b2b4a55';g.lineWidth = 16;g.strokeText(text, x, y + 7);g.fillStyle = '#fffaf0';g.fillText(text, x, y);
    const width = g.measureText(text).width;g.font = `${hanging ? 170 : 116}px system-ui`;
    g.fillText(emblem, hanging ? 512 : x - width / 2 - 86, hanging ? 118 : 104);
    const t = new THREE.CanvasTexture(c);t.colorSpace = THREE.SRGBColorSpace;t.anisotropy = 8;return t;
}

export function streetArchitecture(scene) {
    const benches = [], planters = [[], []], lamps = [];
    /** Arma una construcción mirando a +Z y la gira hacia su vereda. */
    function place(art, x, z, turn, shade, shadows = true) {
        for (const mesh of art.meshes(shade)) {
            mesh.position.set(x, 0, z);mesh.rotation.y = turn;mesh.castShadow = shadows;scene.add(mesh);
        }
    }
    function facade({x, z, turn, width = 9.4, depth = 6.1, height, style, shop = null, far = false}) {
        const art = new Sculpture(), front = depth / 2, wall = wrap(WALLS, style * 3), accent = shop ? SHOP_STYLE[shop.place].trim : wrap(ACCENTS, style * 5 + 1);
        const roofTint = wrap(ROOFS, style * 2 + (style >> 1)), rise = 1.75 + (style % 3) * .25, ground = shop ? 4.86 : .2;
        const bright = color(wall).lerp(color('#ffffff'), .22).getStyle();
        art.add(new THREE.BoxGeometry(width - .1, height - ground, depth - .1, 1, far ? 1 : 8, 1), wall, 0, (height + ground) / 2, 0, {top: bright});
        if (shop) {
            for (const s of [-1, 1]) art.add(new THREE.BoxGeometry(.1, ground, depth - .15), wall, s * (width / 2 + .13), ground / 2, -.04, {top: bright});
            art.add(new THREE.BoxGeometry(width, ground, .1), wall, 0, ground / 2, -front);
        }
        // Hastiales redondeados a los costados.
        for (const s of [-1, 1]) {
            const gable = new THREE.Shape().moveTo(-depth / 2, 0).quadraticCurveTo(-depth * .2, rise * .62, 0, rise + .05).quadraticCurveTo(depth * .2, rise * .62, depth / 2, 0).closePath();
            art.add(new THREE.ExtrudeGeometry(gable, {depth: .12, bevelEnabled: false, curveSegments: 5}).rotateY(Math.PI / 2), bright, s * (width / 2 - .1) - .06, height - .02, 0);
        }
        tiles(art, depth, width, height, rise, roofTint, far);
        if (!far) {
            art.add(new THREE.CapsuleGeometry(.17, width + .3, 4, 10).rotateZ(Math.PI / 2), color(roofTint).lerp(color('#fff'), .25).getStyle(), 0, height + rise + .1, 0);
            const cx = (style % 2 ? 1 : -1) * width * .27;
            art.box(.78, 1.7, .72, '#f0dcc0', cx, height + rise * .72, front * .3, {r: .1, top: '#fff3de'});
            art.box(.98, .22, .92, accent, cx, height + rise * .72 + .9, front * .3, {r: .08});
            art.add(new THREE.CylinderGeometry(.19, .15, .34, 12), '#e2764e', cx, height + rise * .72 + 1.16, front * .3);
        }
        // Zócalo y molduras gorditas; los pilares de las esquinas suavizan el volumen.
        if (!shop) art.box(width + .16, .62, depth + .16, '#e9cdb0', 0, .4, 0, {r: .12});
        if (!far) for (const s of [-1, 1]) art.box(.5, height - ground - .05, .5, CREAM, s * (width / 2 - .17), (height + ground) / 2, front - .17, {r: .14});
        art.box(width + .36, .3, .42, CREAM, 0, height - .1, front + .05, {r: .12});
        const above = {accent, seed: style, far};
        if (shop) {
            for (const dx of [-2.95, 0, 2.95]) windowAt(art, dx, height - 1.18, front, 1.05, 1.25, {...above, planted: dx !== 0, seed: style + dx});
            shopFront(art, front, shop, accent);
        } else {
            const floors = Math.max(1, Math.floor((height - 1.2) / 2.5)), door = style % 3 - 1;
            for (let level = 0; level < floors; level++) for (const bay of [-1, 0, 1]) {
                if (!level && bay === door) continue;
                windowAt(art, bay * width * .3, 1.95 + level * 2.65, front, 1.08, 1.45, {...above, planted: (level + bay + style) % 2 === 0, seed: style + bay + level * 2, round: style % 2 ? .54 : .22});
            }
            if (floors > 1 && !far) art.box(width + .12, .17, .2, CREAM, 0, 3.12, front + .02, {r: .06});
            const dx = door * width * .3, doorTint = wrap(ACCENTS, style * 5 + 3);
            art.add(frame(1.62, 2.55, .81, .2, .2), CREAM, dx, 1.42, front);
            art.add(slab(arch(1.24, 2.2, .62), .08), doorTint, dx, 1.36, front + .02, {paint: 'satin', top: color(doorTint).lerp(color('#fff'), .25).getStyle()});
            if (!far) {
                for (const px of [-.27, .27]) art.box(.36, .72, .06, doorTint, dx + px, .85, front + .15, {paint: 'satin', top: color(doorTint).lerp(color('#fff'), .4).getStyle()});
                art.add(slab(arch(.72, .5, .25), .02, .01), '#ffe9a8', dx, 1.9, front + .13, {paint: 'glow'});
                art.add(blob(.075, 2), '#ffd257', dx + .42, 1.28, front + .2, {paint: 'gloss'});
                art.box(1.9, .2, .75, '#f0d9bd', dx, .34, front + .3, {r: .07});
                if (style % 2) awning(art, dx, 3.02, front, 1.9, accent, .8);
                // Ladrillos que asoman bajo el revoque.
                for (let i = 0; i < 7; i++) art.box(.36, .15, .07, i % 2 ? '#e58a62' : '#f0a27a', width * .15 * (style % 2 ? 1 : -1) + (i % 3) * .4 - .4 + (i > 2 ? .2 : 0) , 3.45 + Math.floor(i / 3) * .19, front, {r: .03});
            }
        }
        place(art, x, z, turn, (px, y) => (.76 + .24 * Math.min(1, y / 1.7)) * (y < height && y > height - .9 && !far ? .93 : 1), !far);
    }
    function shopFront(art, front, shop, trim) {
        const light = color(trim).lerp(color('#ffffff'), .3).getStyle(), dark = color(trim).multiplyScalar(.72).getStyle(), o = {paint: 'satin'};
        for (const dx of [-4.5, -1.62, -.93, .93, 1.62, 4.5]) {
            art.box(.3, 4.05, .3, trim, dx, 2.1, front + .1, {...o, r: .1, top: light});
            art.box(.42, .3, .42, dark, dx, .35, front + .12, {...o, r: .08});
        }
        for (const dx of [-3, 3]) {
            art.box(2.6, .5, .28, trim, dx, .42, front + .08, {...o, r: .08});
            for (const inner of [-.62, .62]) art.box(1.0, .24, .1, light, dx + inner, .42, front + .24, {...o, r: .05});
            art.box(2.75, .13, .5, CREAM, dx, .72, front + .15, {r: .05});
            for (const m of [-.4, .4]) art.box(.075, 2.8, .09, CREAM, dx + m, 2.05, front + .12);
            art.box(2.5, .14, .5, wrap(['#d9683f', '#c65f3a'], dx > 0), dx, .87, front + .32, {r: .05});
            flowers(art, dx, .98, front + .34, 2.3, dx > 0 ? 2 : 0, .16);
        }
        art.box(9.5, .95, .34, trim, 0, 4.42, front + .1, {...o, r: .12, top: light});
        art.box(9.75, .2, .56, CREAM, 0, 4.95, front + .14, {r: .08});
        awning(art, 0, 3.98, front + .2, 9.2, SHOP_STYLE[shop.place].awning);
        for (const s of [-1, 1]) {
            art.tube([[s * 3.4, 5.02, front + .1], [s * 3.4, 5.16, front + .55], [s * 3.4, 5.0, front + .8]], .03, '#5b4a63');
            art.add(new THREE.CylinderGeometry(.06, .2, .2, 12), trim, s * 3.4, 4.92, front + .82, {rx: .35, paint: 'satin'});
            art.add(blob(.08), '#fff2b8', s * 3.4, 4.83, front + .85, {paint: 'glow'});
        }
    }
    function building({side, x, z, height, style, shop, far}) {facade({x, z, turn: -side * Math.PI / 2, height, style, shop, far});}
    function shopSigns({side, face, z, shop}) {
        const {trim, emblem} = SHOP_STYLE[shop.place], board = new Sculpture();
        const turn = -side * Math.PI / 2, wide = signTexture(shop.name, emblem, trim, false), tall = signTexture(shop.name, emblem, trim, true);
        const group = new THREE.Group();group.position.set(face, 0, z);group.rotation.y = turn;
        const plate = new Sculpture().add(slab(arch(4.3, .86, .43), .1, .05), CREAM, 0, 4.44, .27);for (const mesh of plate.meshes()) group.add(mesh);
        const blade = new THREE.Group();blade.position.set(side * 3.95, .62, 0);group.add(blade);
        // Cartel colgante, para reconocer el local desde lejos caminando por la calle.
        board.tube([[0, 5.75, .05], [0, 5.8, 1.0], [0, 5.72, 1.95]], .055, '#5b4a63', {sides: 9});
        board.tube([[0, 5.1, .05], [0, 5.3, .5], [0, 5.74, .95]], .035, '#5b4a63');
        for (const dz of [.42, 1.72]) board.box(.035, .24, .035, '#5b4a63', 0, 5.62, dz);
        board.box(.2, .98, 2.05, CREAM, 0, 5.02, 1.07, {r: .1});
        for (const mesh of board.meshes()) {mesh.castShadow = true;blade.add(mesh);}
        const label = (map, w, h) => new THREE.Mesh(new THREE.PlaneGeometry(w, h), new THREE.MeshStandardMaterial({map, roughness: .55, emissive: '#ffffff', emissiveMap: map, emissiveIntensity: .22}));
        const flat = label(wide, 3.9, .762);flat.position.set(0, 4.44, .43);group.add(flat);
        for (const s of [-1, 1]) {const p = label(tall, 1.9, .78);p.position.set(s * .108, 5.02, 1.07);p.rotation.y = s * Math.PI / 2;blade.add(p);}
        scene.add(group);
    }
    function bench(side, x, z) {benches.push({x, y: .26, z, turn: side > 0 ? 0 : Math.PI});}
    function planter(x, z, style) {planters[style & 1].push({x, y: .26, z, turn: style * 1.7});}
    function lamp(x, z, side) {lamps.push({x, y: .26, z, turn: side > 0 ? Math.PI : 0});}
    /** Dibuja de una vez todos los objetos repetidos. */
    function finish() {
        const seat = new Sculpture();
        for (const dx of [-.19, 0, .19]) seat.box(.17, .08, 1.5, '#e9954f', dx, .36, 0, {top: '#ffbe7a'});
        for (const y of [.58, .78]) seat.box(.08, .16, 1.5, '#e9954f', .29 + (y - .58) * .3, y, 0, {rz: -.2, top: '#ffbe7a'});
        for (const dz of [-.55, .55]) seat.tube([[-.24, .02, dz], [-.2, .3, dz], [.2, .31, dz], [.31, .55, dz], [.4, .9, dz]], .045, '#2f7f86').tube([[.2, .3, dz], [.3, .02, dz]], .045, '#2f7f86');
        scatter(scene, seat, benches);
        planters.forEach((places, i) => {
            const pot = new Sculpture();
            pot.add(new THREE.LatheGeometry([[0, 0], [.16, 0], [.21, .03], [.27, .3], [.31, .34], [.31, .42], [.27, .45], [0, .43]].map(p => new THREE.Vector2(...p)), 16), i ? '#4fb0c6' : '#ef7f52', 0, 0, 0, {paint: 'satin', top: i ? '#8fdbe8' : '#ffab7d'});
            for (let k = 0; k < 7; k++) {
                const a = k * 2.4, r = k ? .17 : 0;
                pot.add(blob(.17), wrap(LEAVES, k), Math.cos(a) * r, .53 + (k ? .02 : .14), Math.sin(a) * r, {top: '#a9e56f'});
                pot.add(blob(.075, 0), wrap(BLOOMS, k + i * 2), Math.cos(a + .4) * (r + .08), .68 + (k ? 0 : .13), Math.sin(a + .4) * (r + .08), {top: '#fff3d8'});
            }
            scatter(scene, pot, places);
        });
        const post = new Sculpture(), iron = '#3e6f7c';
        post.add(new THREE.LatheGeometry([[0, 0], [.2, 0], [.21, .1], [.13, .2], [.11, .42], [.06, .5], [.05, 1.6], [.075, 1.66], [.05, 1.72], [.045, 2.9], [0, 2.9]].map(p => new THREE.Vector2(...p)), 14), iron, 0, 0, 0, {paint: 'satin', top: '#69a3ab'});
        post.tube([[0, 2.85, 0], [.03, 3.2, 0], [.25, 3.38, 0], [.46, 3.25, 0]], .035, '#69a3ab', {sides: 8});
        post.add(new THREE.LatheGeometry([[0, .2], [.07, .18], [.2, .05], [.27, -.05], [.25, -.07], [0, -.03]].map(p => new THREE.Vector2(...p)), 16), '#69a3ab', .48, 3.12, 0, {paint: 'satin'});
        post.add(blob(.16, 2), '#fff0b4', .48, 2.99, 0, {paint: 'glow'});
        scatter(scene, post, lamps);
    }
    return {building, facade, shopSigns, bench, planter, lamp, finish};
}

export function streetCar(color, variant = 0) {
    const group = new THREE.Group();
    const wheels = [];
    const paint = new THREE.MeshPhysicalMaterial({color, roughness: .26, clearcoat: .8, clearcoatRoughness: .16});
    const chrome = standard('#d4cfb9', {roughness: .27, metalness: .58});
    const seam = standard('#2e3c3a', {roughness: .46});
    const rubber = standard('#252723');
    const whitewall = standard('#dbd1b5');
    const glass = standard('#3a6871', {roughness: .22, metalness: .24});
    const gleam = standard('#96b4b3', {roughness: .38, metalness: .1});
    const headlight = standard('#fff0c2', {emissive: '#b19052', emissiveIntensity: .40, roughness: .24});
    const braking = standard('#a22b24', {emissive: '#8c1f12', emissiveIntensity: .30});
    function part(geometry, material, x = 0, y = 0, z = 0, parent = group) {
        const mesh = new THREE.Mesh(geometry, material);
        mesh.position.set(x, y, z);
        mesh.receiveShadow = true;
        parent.add(mesh);
        return mesh;
    }
    function shape(points, material) {
        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute('position', new THREE.Float32BufferAttribute(points.flat(), 3));
        geometry.setIndex([0, 1, 2, 0, 2, 3]);
        geometry.computeVertexNormals();
        return part(geometry, material);
    }
    function bar(a, b, radius, material) {
        const from = new THREE.Vector3(...a);
        const to = new THREE.Vector3(...b);
        const direction = to.clone().sub(from);
        const middle = from.add(to).multiplyScalar(.5);
        const mesh = part(new THREE.CylinderGeometry(radius, radius, direction.length(), 8), material, middle.x, middle.y, middle.z);
        mesh.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), direction.normalize());
        return mesh;
    }
    function loft(stations, material) {
        const points = [];
        const triangles = [];
        const segments = 28;
        stations.forEach(([z, width, bottom, top], ring) => {
            for (let i = 0; i < segments; i++) {
                const a = i * 2 * Math.PI / segments;
                const c = Math.cos(a), s = Math.sin(a);
                points.push(width * Math.sign(c) * Math.abs(c) ** .63,
                    (top + bottom) / 2 + (top - bottom) / 2 * Math.sign(s) * Math.abs(s) ** .70, z);
                if (ring) {
                    const first = (ring - 1) * segments + i, next = (ring - 1) * segments + (i + 1) % segments;
                    triangles.push(first, next, first + segments, next, next + segments, first + segments);
                }
            }
        });
        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute('position', new THREE.Float32BufferAttribute(points, 3));
        geometry.setIndex(triangles);
        geometry.computeVertexNormals();
        part(geometry, material);
    }
    const hood = variant % 2 === 0 ? .84 : .91;
    loft([
        [-1.71, .01, .59, .61], [-1.66, .47, .43, .75], [-1.52, .71, .38, .83],
        [-1.19, .79, .36, .91], [-.54, .79, .35, .95], [.38, .79, .35, .95],
        [.94, .81, .36, hood + .05], [1.36, .77, .39, hood],
        [1.56, .64, .43, hood - .07], [1.69, .31, .51, hood - .12], [1.72, .01, .57, .58]
    ], paint);
    loft([[-.83, .01, 1.46, 1.47], [-.71, .49, 1.4, 1.51], [-.46, .56, 1.4, 1.55],
        [.25, .55, 1.4, 1.55], [.50, .47, 1.40, 1.50], [.56, .01, 1.42, 1.44]], paint);

    for (const side of [-1, 1]) {
        const x = value => side * value;
        const topFront = [x(.44), 1.433, .47];
        const lowFront = [x(.59), .95, .85];
        const topBack = [x(.447), 1.435, -.70];
        const lowBack = [x(.60), .94, -1.10];
        const windows = [lowFront, topFront, topBack, lowBack];
        shape(side === -1 ? windows : [...windows].reverse(), glass);
        bar(topFront, lowFront, .039, paint);
        bar(topBack, lowBack, .047, paint);
        bar([x(.545), 1.44, -.12], [x(.621), .94, -.16], .026, paint);
        bar(lowFront, lowBack, .020, chrome);
        bar([x(.794), .79, -.85], [x(.794), .79, .65], .011, chrome);
        bar([x(.797), .738, -.38], [x(.797), .738, -.14], .022, chrome);
        part(new THREE.SphereGeometry(.077, 12, 8).scale(1.15, .61, .53), chrome, x(.72), 1.03, .72);
        bar([x(.62), .96, .68], [x(.70), 1.02, .72], .016, chrome);
        for (const end of [-1, 1]) {
            const z = end * 1.05;
            const wheel = new THREE.Group();
            wheel.position.set(x(.76), .32, z);
            group.add(wheel);
            wheels.push(wheel);
            part(new THREE.CylinderGeometry(.32, .32, .19, 22).rotateZ(Math.PI / 2), rubber, 0, 0, 0, wheel);
            part(new THREE.CylinderGeometry(.229, .229, .192, 20).rotateZ(Math.PI / 2), whitewall, 0, 0, 0, wheel);
            part(new THREE.SphereGeometry(.154, 16, 12).scale(.25, 1, 1), chrome, x(.09), 0, 0, wheel);
            for (let i = 0; i < 5; i++) {
                const a = i * Math.PI * .4;
                part(new THREE.SphereGeometry(.017, 7, 6), seam, x(.121), Math.sin(a) * .104, Math.cos(a) * .104, wheel);
            }
            const arch = new THREE.TorusGeometry(.329, .036, 7, 16, Math.PI * 1.06).rotateY(Math.PI / 2);
            part(arch, paint, x(.80), .35, z);
        }
        part(new THREE.SphereGeometry(.155, 20, 14).scale(1, 1, .40), chrome, x(.485), .69, 1.55);
        part(new THREE.SphereGeometry(.126, 20, 14).scale(1, 1, .31), headlight, x(.485), .69, 1.60);
        part(new THREE.SphereGeometry(.103, 16, 10).scale(.65, 1.16, .36), braking, x(.485), .65, -1.60);
    }
    const farGlass = glass.clone();
    farGlass.side = THREE.DoubleSide;
    shape([[-.59, .955, .846], [.59, .955, .846], [.44, 1.433, .476], [-.44, 1.433, .476]], farGlass);
    shape([[.60, .94, -1.105], [-.60, .94, -1.105], [-.447, 1.435, -.704], [.447, 1.435, -.704]], farGlass);
    const reflection = gleam.clone();
    reflection.side = THREE.DoubleSide;
    shape([[-.40, .991, .827], [-.18, .991, .827], [.09, 1.403, .500], [-.03, 1.403, .500]], reflection);
    for (const y of [.56, .61, .66]) bar([-.30, y, 1.705], [.30, y, 1.705], .016, chrome);
    part(new THREE.BoxGeometry(.64, .14, .056), seam, 0, .61, 1.689);
    for (const end of [-1, 1]) {
        const bumper = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-.68, .46, end * 1.45),
            new THREE.Vector3(-.46, .46, end * 1.68),
            new THREE.Vector3(0, .46, end * 1.78),
            new THREE.Vector3(.46, .46, end * 1.68),
            new THREE.Vector3(.68, .46, end * 1.45)
        ]);
        part(new THREE.TubeGeometry(bumper, 16, .054, 10, false), chrome);
        part(new THREE.BoxGeometry(.27, .115, .035), whitewall, 0, .52, end * 1.755);
    }
    // Proporciones de juguete: más alto y ancho, con ruedas grandes.
    for (const wheel of wheels) {repaint(wheel);wheel.position.multiply({x: 1.1, y: 1.17, z: .95});wheel.scale.setScalar(1.17);}
    repaint(group, [1.1, 1.24, .95]);
    group.traverse(part => {part.castShadow = false;});
    return {group, wheels};
}
