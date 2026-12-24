// Vista previa aritmética local. La revisión definitiva siempre la hace el servidor.
export function calculateWorksheet(given, formulas) {
  const cache = {}, active = new Set(), directReferences = {};
  const cellValue = name => {
    if (Object.hasOwn(cache, name)) return cache[name];
    if (Object.hasOwn(given, name)) return given[name];
    const formula = formulas[name]?.trim();
    if (!formula) throw Error(`Completá ${name} para calcular.`);
    if (active.has(name)) throw Error('Hay una referencia circular.');
    active.add(name);
    try { return cache[name] = evaluate(formula, name); }
    finally { active.delete(name); }
  };
  function evaluate(raw, name) {
    const references = new Set();
    raw = raw.trim().toUpperCase();
    if (raw.length > 150 || !raw.startsWith('=')) throw Error('Comenzá la fórmula con =.');
    const expression = raw.slice(1); let offset = 0; const tokens = [];
    while (offset < expression.length) {
      const match = /^\s*(\$?[A-Z]+\$?[0-9]+|SUMA|SUM|[0-9]+(?:\.[0-9]+)?|[()+*/:;\-])\s*/.exec(expression.slice(offset));
      if (!match) throw Error('Revisá la fórmula o la función utilizada.');
      tokens.push(match[1].replaceAll('$', '')); offset += match[0].length;
      if (tokens.length > 80) throw Error('La fórmula es demasiado larga.');
    }
    let pos = 0, depth = 0;
    const peek = () => tokens[pos];
    const take = token => peek() === token ? (++pos, true) : false;
    const address = token => /^B(?:[2-9]|1[0-9]|2[0-6])$/.test(token || '');
    function factor() {
      if (++depth > 20) throw Error('La fórmula tiene demasiados paréntesis.');
      try {
        if (take('-')) return -factor();
        if (take('+')) return factor();
        if (take('(')) { const value = addition(); if (!take(')')) throw Error('Falta cerrar un paréntesis.'); return value; }
        const token = tokens[pos++];
        if (!token) throw Error('La fórmula está incompleta.');
        if (/^[0-9]+(?:\.[0-9]+)?$/.test(token)) return Number(token);
        if (token === 'SUMA' || token === 'SUM') return sum();
        if (address(token)) { references.add(token); return cellValue(token); }
        throw Error('Usá las celdas de la columna B de esta planilla.');
      } finally { depth--; }
    }
    function multiply() {
      let value = factor();
      while (peek() === '*' || peek() === '/') {
        const op = tokens[pos++], next = factor();
        if (op === '/' && next === 0) throw Error('No se puede dividir entre cero.');
        value = op === '*' ? value * next : value / next;
      }
      return value;
    }
    function addition() {
      let value = multiply();
      while (peek() === '+' || peek() === '-') { const op = tokens[pos++], next = multiply(); value = op === '+' ? value + next : value - next; }
      return value;
    }
    function sum() {
      if (!take('(')) throw Error('Escribí un paréntesis después de SUMA.');
      let total = 0;
      do {
        const start = peek();
        if (address(start) && tokens[pos + 1] === ':') {
          pos += 2; const end = tokens[pos++];
          if (!address(end) || Number(end.slice(1)) < Number(start.slice(1))) throw Error('Revisá el rango de SUMA.');
          for (let i = Number(start.slice(1)); i <= Number(end.slice(1)); i++) { const cell = `B${i}`; references.add(cell); total += cellValue(cell); }
        } else total += addition();
      } while (take(';'));
      if (!take(')')) throw Error('Revisá el cierre de SUMA.');
      return total;
    }
    const value = addition();
    if (pos !== tokens.length || !Number.isFinite(value)) throw Error('Revisá la estructura de la fórmula.');
    directReferences[name] = [...references].sort();
    return value;
  }
  const results = {};
  for (const [name, formula] of Object.entries(formulas)) {
    if (!formula.trim()) continue;
    try { results[name] = { value: cellValue(name), references: directReferences[name] || [] }; }
    catch (error) { results[name] = { error: error.message }; }
  }
  return results;
}

// Los mismos objetivos didácticos que comprueba el servidor, sin sustituir su validación.
export function assessWorksheet(given, formulas, layout = 'legacy') {
  const examples = {
    B5:'=SUMA(B2:B4)', B15:'=B16/B17', B18:'=SUMA(B19:B26)',
    B8:'=SUMA(B5:B7)+B15+B18', B10:'=B8/B9',
    B13:'=B8+B11*B12', B14:'=B13/B9'
  };
  const planExamples = {
    B4:'=B2/B3', B13:'=SUMA(B5:B12)', B17:'=SUMA(B14:B16)',
    B20:'=B4+B13+SUMA(B17:B19)', B22:'=B20/B21',
    B25:'=B20+B23*B24', B26:'=B25/B21'
  };
  const values = calculateWorksheet(given, formulas), expected = calculateWorksheet(given, layout === 'plan3' ? planExamples : layout === 'actual3' ? {B7:'=SUMA(B4:B6)',B10:'=SUMA(B2:B3)+SUMA(B7:B9)',B12:'=B10/B11'} : examples);
  for (const [name, result] of Object.entries(values)) {
    if (result.error || !expected[name] || expected[name].error) continue;
    if (JSON.stringify(result.references) !== JSON.stringify(expected[name].references))
      result.validationError = 'Revisá qué celdas utilizaste en la fórmula.';
    else if (Math.abs(result.value - expected[name].value) > 0.000001)
      result.validationError = 'El resultado no coincide. Revisá la operación y las celdas utilizadas.';
  }
  return values;
}
