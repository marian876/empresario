import assert from 'node:assert/strict';
import { calculateWorksheet, assessWorksheet } from '../public/worksheet-calc.mjs';
const given={B2:5000,B3:9300,B4:13800,B6:8000,B7:44000,B9:10,B16:522000,B17:1000,B19:15,B20:76,B21:0,B22:0,B23:0,B24:17,B25:0,B26:0};
const f={B5:'=suma(B2:B4)',B15:'=B16/B17',B18:'=SUMA(B19:B26)',B8:'=SUMA(B5:B7)+B15+B18',B10:'=B8/B9'};
let r=calculateWorksheet(given,f);
assert.equal(r.B5.value,28100);assert.equal(r.B15.value,522);assert.equal(r.B18.value,108);assert.equal(r.B8.value,80730);assert.equal(r.B10.value,8073);
r=calculateWorksheet({...given,B2:8000},f);assert.equal(r.B5.value,31100);assert.equal(r.B8.value,83730);
r=calculateWorksheet(given,{B5:'=SUMA(B2:B4)',B8:'=B5+B6+B7+B15+B18'});assert.match(r.B8.error,/B15/);assert.equal(r.B5.value,28100);
r=calculateWorksheet(given,{B5:'=B8',B8:'=B5'});assert.match(r.B5.error,/circular/);
r=calculateWorksheet(given,{B5:'=1/0'});assert.match(r.B5.error,/cero/);
r=calculateWorksheet(given,{B5:'=alert(1)'});assert.ok(r.B5.error);
r=calculateWorksheet(given,{B5:'=SUMA($B$2;B3;B4)'});assert.equal(r.B5.value,28100);
r=assessWorksheet(given,{B5:'=SUMA(B2:B3)'});assert.match(r.B5.validationError,/celdas/);
r=assessWorksheet(given,{B5:'=B2-B3+B4'});assert.match(r.B5.validationError,/resultado/);
r=assessWorksheet(given,{B5:'=SUMA(B2:B4)'});assert.equal(r.B5.validationError,undefined);
console.log('Vista previa de fórmulas, dependencias y errores: correcta');

const planGiven={B2:522000,B3:1000,B5:15,B6:76,B7:0,B8:0,B9:0,B10:17,B11:0,B12:0,B14:5000,B15:9300,B16:13800,B18:8000,B19:44000,B21:10,B23:10000,B24:2};
const plan={B4:'=B2/B3',B13:'=SUMA(B5:B12)',B17:'=SUMA(B14:B16)',B20:'=B4+B13+SUMA(B17:B19)',B22:'=B20/B21',B25:'=B20+B23*B24',B26:'=B25/B21'};
const ordered=assessWorksheet(planGiven,plan,'plan3');
assert.equal(ordered.B20.value,80730);assert.equal(ordered.B26.value,10073);
assert.ok(Object.values(ordered).every(item=>!item.error&&!item.validationError));
assert.ok(assessWorksheet(planGiven,{...plan,B20:'=SUMA(B17:B19)+B4'},'plan3').B20.validationError);

const actualGiven={B2:522,B3:108,B4:5000,B5:9300,B6:13800,B8:8000,B9:44000,B11:10};
const actual=assessWorksheet(actualGiven,{B7:'=SUMA(B4:B6)',B10:'=SUMA(B2:B3;B7:B9)',B12:'=B10/B11'},'actual3');
assert.equal(actual.B10.value,80730);assert.equal(actual.B12.value,8073);
assert.ok(Object.values(actual).every(item=>!item.error&&!item.validationError));
