import * as THREE from './vendor/three.module.js';
import {mergeGeometries} from './vendor/utils/BufferGeometryUtils.js';

function standard(color, options = {}) {
    return new THREE.MeshStandardMaterial({color, roughness: .83, ...options});
}

// Batch trim and roof details per building to keep the walk smooth.
function detailBatch(scene) {
    const parts = new Map();
    const transform = new THREE.Object3D();
    function add(geometry, material, x, y, z, tilt = 0, yaw = 0) {
        transform.position.set(x, y, z);
        transform.rotation.set(tilt, yaw, 0, 'YXZ');
        transform.updateMatrix();
        geometry.applyMatrix4(transform.matrix);
        if (!geometry.index) geometry.setIndex(Array.from({length: geometry.attributes.position.count}, (_, i) => i));
        if (!parts.has(material)) parts.set(material, []);
        parts.get(material).push(geometry);
    }
    return {
        add,
        box(x, y, z, width, height, depth, material, tilt = 0, yaw = 0) {
            add(new THREE.BoxGeometry(width, height, depth), material, x, y, z, tilt, yaw);
        },
        finish(castShadow = true) {
            for (const [material, geometries] of parts) {
                const geometry = mergeGeometries(geometries);
                geometries.forEach(part => part.dispose());
                const mesh = new THREE.Mesh(geometry, material);
                mesh.castShadow = castShadow;
                mesh.receiveShadow = true;
                scene.add(mesh);
            }
        }
    };
}

export function streetArchitecture(scene, woodMap, plasterMap) {
    const limestone = standard('#d6bd98', {map: plasterMap});
    const sandstone = standard('#ae9376', {map: plasterMap});
    const shutters = ['#7d5037', '#9f6945', '#6d5442', '#986341'].map(color => standard(color, {map: woodMap}));
    const clay = ['#a85535', '#b96a45', '#8c4933', '#bd7951'].map(color => standard(color));
    const plants = ['#466033', '#6d8242', '#8a9756'].map(color => standard(color));
    const blossoms = ['#df967f', '#d4b77a', '#f4d5ae'].map(color => standard(color));
    const iron = standard('#343933', {metalness: .35});
    const glass = standard('#5e7a83', {roughness: .32, metalness: .23});
    const curtain = standard('#b4a086', {map: woodMap});
    const soil = standard('#534638');

    function flowerBox(batch, x, y, z, side, width, seed) {
        batch.box(x, y, z, .29, .24, width, clay[seed % clay.length]);
        batch.box(x, y + .11, z, .32, .06, width + .04, clay[(seed + 1) % clay.length]);
        batch.box(x, y + .146, z, .25, .025, width - .05, soil);
        for (let i = 0; i < Math.round(width / .16); i++) {
            const dz = (i + .5) * .16 - width / 2;
            const dy = .19 + .06 * Math.sin(i * 2 + seed);
            batch.add(new THREE.IcosahedronGeometry(.12, 1).scale(1, .76, 1), plants[(i + seed) % 3], x, y + dy, z + dz);
            if (i % 2 === 0) {
                batch.add(new THREE.IcosahedronGeometry(.065, 1).scale(.9, .77, 1), blossoms[(seed + i) % 3],
                    x - .075 * side, y + dy + .09, z + dz);
            }
        }
    }

    function homeWindow(batch, side, face, z, y, variant, planted) {
        const wood = shutters[variant % shutters.length];
        const at = offset => face - side * offset;
        batch.box(at(.025), y, z, .14, 1.32, 1.28, sandstone);
        batch.box(at(.112), y, z, .04, 1.16, 1.10, glass);
        batch.box(at(.139), y, z + .381, .02, 1.09, .25, curtain);
        for (const dz of [-.56, 0, .56]) batch.box(at(.19), y, z + dz, .10, 1.21, .065, wood);
        for (const dy of [-.6, -.14, .29, .6]) batch.box(at(.19), y + dy, z, .10, .07, 1.15, wood);

        for (const sign of [-1, 1]) {
            const hingeZ = z + sign * .83;
            batch.box(at(.23), y, hingeZ, .12, 1.19, .43, wood);
            for (let slat = -4; slat <= 4; slat++) {
                batch.box(at(.30), y + slat * .108, hingeZ, .038, .037, .32, sandstone, -.3);
            }
            for (const dy of [-.43, .43]) batch.box(at(.328), y + dy, hingeZ - sign * .14, .032, .06, .085, iron);
        }
        batch.box(at(.22), y - .66, z, .47, .13, 1.57, limestone);
        batch.box(at(.15), y + .68, z, .31, .15, 1.42, limestone);
        if (planted) flowerBox(batch, at(.34), y - .45, z, side, 1.17, variant);
    }

    function roof(batch, x, z, height, variant) {
        const width = 6.53, length = 9.83, rise = .88;
        const slope = Math.atan(rise / (width / 2));
        const panelWidth = Math.hypot(width / 2, rise);
        for (const side of [-1, 1]) {
            const face = x + side * width / 2;
            batch.add(new THREE.BoxGeometry(panelWidth, .13, length).rotateZ(-side * slope), clay[variant % 4],
                x + side * width / 4, height + rise / 2 + .08, z);
            for (let column = -17; column <= 17; column++) {
                const tone = clay[(Math.abs(column * 5 + variant * 3) % 7 + variant) % 4];
                // The curved tile edges are exposed on the eaves.
                batch.box(face + side * .06, height + .05, z + column * .281, .30, .15, .27, tone);
                batch.add(new THREE.CylinderGeometry(.086, .106, panelWidth, 7).rotateZ(Math.PI / 2 - side * slope),
                    tone, x + side * width / 4, height + rise / 2 + .18, z + column * .281);
            }
            batch.box(face, height - .078, z, .24, .22, length, limestone);
            for (let dentil = -8; dentil <= 8; dentil++) {
                batch.box(face - side * .055, height - .25, z + dentil * .56, .22, .17, .19, sandstone);
            }
        }
        const gable = new THREE.Shape().moveTo(-width / 2, 0).lineTo(0, rise).lineTo(width / 2, 0).closePath();
        batch.add(new THREE.ExtrudeGeometry(gable, {depth: length - .13, bevelEnabled: false}), sandstone,
            x, height + .015, z - (length - .13) / 2);
        batch.add(new THREE.CylinderGeometry(.13, .13, length, 10).rotateX(Math.PI / 2), clay[(variant + 1) % 4],
            x, height + rise + .12, z);
    }

    function building({side, x, z, face, height, style, shop}) {
        const batch = detailBatch(scene);
        const at = offset => face - side * offset;
        roof(batch, x, z, height, style);

        for (const dz of [-4.49, 4.49]) {
            for (let y = shop ? 5.24 : .68; y < height - .34; y += .43) {
                const notch = Math.floor(y * 10) % 2;
                batch.box(at(.1), y, z + dz, .26, .36, notch ? .47 : .64, notch ? sandstone : limestone);
            }
        }
        batch.box(at(.12), shop ? 5.1 : .43, z, .24, .23, 9.48, limestone);
        if (shop) {
            for (const dz of [-2.95, 0, 2.95]) homeWindow(batch, side, face, z + dz, height - 1.25, style + (dz < 0 ? 2 : 0), dz !== 0);
        } else {
            const floors = Math.floor((height - 1) / 2);
            for (let level = 0; level < floors; level++) {
                const floorY = 1.6 + level * 2.02;
                const bays = level ? [-2.68, 0, 2.68] : [-2.68, 2.68];
                for (const dz of bays) homeWindow(batch, side, face, z + dz, floorY,
                    style + level, level > 0 && (style + Math.round(dz) + level) % 3 !== 0);
                if (level > 0 && style % 3 === 0) batch.box(at(.10), floorY - .9, z, .22, .09, 9.38, limestone);
            }
            const wood = shutters[style % shutters.length];
            batch.box(at(.034), 1.29, z, .18, 2.15, 1.46, sandstone);
            batch.box(at(.14), 1.26, z, .13, 2.00, 1.24, wood);
            for (const dx of [-.39, 0, .39]) batch.box(at(.215), 1.27, z + dx, .045, 1.93, .065, wood);
            for (const y of [.43, 1.31, 2.08]) batch.box(at(.223), y, z, .05, .085, 1.19, sandstone);
            batch.add(new THREE.SphereGeometry(.042, 8, 6), iron, at(.26), 1.3, z + .31);
            batch.box(at(.28), .305, z, .51, .10, 1.60, limestone);
            batch.box(at(.22), 2.42, z, .53, .17, 1.71, limestone);
        }
        batch.finish();
    }

    function shopTrim(side, face, z, trim, style) {
        const batch = detailBatch(scene);
        const at = offset => face - side * offset;
        const wood = shutters[style % shutters.length];
        for (const dz of [-4.44, -1.65, -.83, .83, 1.65, 4.44]) {
            batch.box(at(.34), 1.98, z + dz, .26, 3.3, .17, trim);
            for (const y of [.38, 3.61]) batch.box(at(.40), y, z + dz, .33, .20, .29, trim);
        }
        for (const dz of [-3, 3]) {
            for (const mullion of [-.40, .40]) batch.box(at(.36), 2.05, z + dz + mullion, .095, 2.8, .055, trim);
            batch.box(at(.45), .63, z + dz, .43, .09, 2.48, trim);
            batch.box(at(.22), .34, z + dz, .12, .40, 2.04, trim);
            for (const inset of [-.53, .53]) {
                batch.box(at(.29), .34, z + dz + inset, .045, .27, .90, wood);
                batch.box(at(.323), .34, z + dz + inset, .055, .20, .83, trim);
            }
        }
        for (const [y, width, depth] of [[4.0, .11, .50], [4.41, .36, .46], [4.66, .12, .58], [4.79, .07, .65]]) {
            batch.box(at(depth / 2), y, z, depth, width, 9.43, trim);
        }
        batch.finish();
    }

    function bench(side, x, z) {
        const batch = detailBatch(scene);
        for (const offset of [-.17, -.06, .06, .17]) batch.box(x + offset, .60, z, .095, .052, 1.38, shutters[1]);
        for (const y of [.79, .91, 1.03]) batch.box(x + .24 * side, y, z, .071, .084, 1.38, shutters[1]);
        for (const dz of [-.54, .54]) {
            batch.box(x - .14 * side, .42, z + dz, .05, .35, .061, iron);
            batch.box(x + .24 * side, .66, z + dz, .049, .83, .063, iron);
            batch.box(x + .025 * side, .58, z + dz, .42, .05, .064, iron);
            batch.box(x + .025 * side, .75, z + dz, .32, .05, .069, iron);
            batch.box(x - .13 * side, .667, z + dz, .05, .18, .06, iron);
        }
        batch.finish();
    }

    function planter(x, z, style) {
        const batch = detailBatch(scene);
        batch.add(new THREE.CylinderGeometry(.235, .15, .32, 14), clay[style % 4], x, .42, z);
        batch.add(new THREE.CylinderGeometry(.255, .25, .055, 14), clay[(style + 1) % 4], x, .57, z);
        batch.add(new THREE.CylinderGeometry(.225, .225, .025, 14), soil, x, .60, z);
        for (let i = 0; i < 9; i++) {
            const angle = i * 2.4, radius = .13 + .03 * Math.sin(i);
            const dx = Math.cos(angle) * radius, dz = Math.sin(angle) * radius;
            batch.add(new THREE.IcosahedronGeometry(.105, 1).scale(1, .58, .79),
                plants[(style + i) % 3], x + dx, .65 + i % 3 * .05, z + dz, angle / 6);
            if (i % 2 === 0) batch.add(new THREE.IcosahedronGeometry(.063, 1), blossoms[(style + i) % 3],
                x + dx, .78 + i % 3 * .05, z + dz);
        }
        batch.finish();
    }

    return {building, shopTrim, bench, planter};
}

export function streetCar(color, variant = 0) {
    const group = new THREE.Group();
    const wheels = [];
    const paint = new THREE.MeshPhysicalMaterial({color, roughness: .31, metalness: .22, clearcoat: .52, clearcoatRoughness: .28});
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
    return {group, wheels};
}
