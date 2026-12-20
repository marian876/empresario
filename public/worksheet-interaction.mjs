// Ayudas para editar fórmulas sin ejecutar contenido del usuario.
export function canInsertReference(formula, start, end) {
  if (!formula.trimStart().startsWith('=') || start == null || end == null) return false;
  if (start !== end) return true;
  return /[=+\-*/(;:]\s*$/.test(formula.slice(0, start));
}
export function insertAt(formula, start, end, text, limit = 150) {
  const value = formula.slice(0, start) + text + formula.slice(end);
  if (value.length > limit) return null;
  return { value, caret: start + text.length };
}
export function referenceRange(first, last) {
  const valid = cell => /^B(?:[2-9]|1[0-9]|2[0-6])$/.test(cell);
  if (!valid(first) || !valid(last)) return null;
  const a = Number(first.slice(1)), b = Number(last.slice(1));
  return a === b ? first : `B${Math.min(a, b)}:B${Math.max(a, b)}`;
}
export function functionSuggestions(formula, caret) {
  if (!formula.trimStart().startsWith('=') || caret == null || formula[caret] === '(') return [];
  const match = /(?:^|[=+\-*/(;])\s*([a-z]+)$/i.exec(formula.slice(0, caret));
  if (!match) return [];
  const word = match[1].toUpperCase(), start = caret - match[1].length;
  return [
    { name:'SUMA', help:'Suma números o un rango de celdas.', syntax:'SUMA(número1; [número2]; …)' },
    { name:'SUM', help:'Equivalente en inglés de SUMA.', syntax:'SUM(número1; [número2]; …)' }
  ].filter(item => item.name.startsWith(word)).map(item => ({...item, start, end:caret}));
}
