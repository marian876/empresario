// Vista previa aritmética local. La revisión definitiva siempre la hace el servidor.
export function calculateWorksheet(given, formulas) {
  const cache = {}, active = new Set();
  const cellValue = name => {
    if (Object.hasOwn(cache, name)) return cache[name];
    if (Object.hasOwn(given, name)) return given[name];
    const formula = formulas[name]?.trim();
    if (!formula) throw Error(`Completá ${name} para calcular.`);
    if (active.has(name)) throw Error('Hay una referencia circular.');
    active.add(name);
    try { return cache[name] = evaluate(formula); }
    finally { active.delete(name); }
  };
  function evaluate(raw) {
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
        if (address(token)) return cellValue(token);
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
          for (let i = Number(start.slice(1)); i <= Number(end.slice(1)); i++) total += cellValue(`B${i}`);
        } else total += addition();
      } while (take(';'));
      if (!take(')')) throw Error('Revisá el cierre de SUMA.');
      return total;
    }
    const value = addition();
    if (pos !== tokens.length || !Number.isFinite(value)) throw Error('Revisá la estructura de la fórmula.');
    return value;
  }
  const results = {};
  for (const [name, formula] of Object.entries(formulas)) {
    if (!formula.trim()) continue;
    try { results[name] = { value: cellValue(name) }; }
    catch (error) { results[name] = { error: error.message }; }
  }
  return results;
}
