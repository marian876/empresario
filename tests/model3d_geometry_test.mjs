import assert from 'node:assert/strict';
import {parsePrintModel,fitPrintModel,estimateModelDimensions} from '../public/model3d.mjs';
import {zipSync,strToU8} from '../public/vendor/libs/fflate.module.js';
import * as THREE from '../public/vendor/three.module.js';
const stl=`solid prueba
facet normal 0 0 1
outer loop
vertex 0 0 0
vertex 20 0 0
vertex 0 10 12
endloop
endfacet
endsolid prueba`;
const data=new TextEncoder().encode(stl);
const model=fitPrintModel(parsePrintModel(data.buffer,'stl'));
model.updateMatrixWorld(true);
const bounds=new THREE.Box3().setFromObject(model),size=bounds.getSize(new THREE.Vector3());
assert.ok(Math.abs(bounds.min.y-.23)<1e-6,'la pieza se apoya en la placa');
assert.ok(Math.abs(size.x/size.y-20/12)<1e-6,'conserva las proporciones y usa Z como altura');
assert.ok(size.x<=.82001&&size.y<=.70001&&size.z<=.65001,'cabe en la impresora visual');
assert.throws(()=>parsePrintModel(new TextEncoder().encode('solid empty\nendsolid').buffer,'stl'),/No se pudo interpretar|vacío/);
const stlDims=await estimateModelDimensions(model,'stl',data.buffer);assert.deepEqual([stlDims.width,stlDims.depth,stlDims.height],[20,10,12]);assert.match(stlDims.assumption,/asumieron milímetros/);
const archive=zipSync({'3D/3dmodel.model':strToU8('<model unit="inch"></model>')});
const inches=await estimateModelDimensions({userData:{modelSize:[1,2,3]}},'3mf',archive.buffer);assert.deepEqual([inches.width,inches.depth,inches.height],[26,77,51]);
const invalid=zipSync({'3D/3dmodel.model':strToU8('<model unit="desconocida"></model>')});assert.equal(await estimateModelDimensions(model,'3mf',invalid.buffer),null);
console.log('Geometría STL, orientación y medidas 3MF por unidad: correctas');
