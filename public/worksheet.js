import { calculateWorksheet } from './worksheet-calc.mjs';

const bar = document.querySelector('#formula-bar'), label = document.querySelector('#cell-label');
if (bar && label) {
  const inputs = [...document.querySelectorAll('.formula-cell')];
  const given = {};
  document.querySelectorAll('.cost-sheet tbody tr').forEach(row => {
    const number = row.querySelector('th')?.textContent.trim(), cell = row.querySelector('.sheet-given');
    if (!number || !cell) return;
    const value = cell.textContent.trim().replace(/^G\.\s*/, '').replaceAll('.', '').replace(',', '.');
    if (/^-?\d+(?:\.\d+)?$/.test(value)) given['B' + number] = Number(value);
  });
  let selected = null;
  const section = inputs[0]?.closest('section');
  const dirtyNotice = document.createElement('p');
  dirtyNotice.className = 'sheet-status needs-work'; dirtyNotice.hidden = true;
  dirtyNotice.textContent = 'Cambiaste las fórmulas en esta pantalla. Pulsá «Revisar mis fórmulas» para guardarlas y comprobarlas.';
  section?.querySelector('form')?.before(dirtyNotice);
  const format = new Intl.NumberFormat('es-PY', { maximumFractionDigits: 2 });
  function recalculate() {
    const formulas = Object.fromEntries(inputs.map(input => [input.dataset.cell, input.value]));
    const values = calculateWorksheet(given, formulas);
    for (const input of inputs) {
      const td = input.closest('td'); let output = td.querySelector('.sheet-result');
      if (!output) { output = document.createElement('small'); output.className = 'sheet-result'; output.setAttribute('aria-live', 'polite'); td.append(output); }
      const result = values[input.dataset.cell];
      output.textContent = result?.error ? result.error : result ? 'Resultado: ' + format.format(result.value) : '';
      output.classList.toggle('preview-error', !!result?.error);
    }
  }
  function edited(input) {
    section?.querySelectorAll('.sheet-error').forEach(error => error.remove());
    const previousStatus = section?.querySelector('.sheet-status:not(.needs-work)');
    if (previousStatus) previousStatus.hidden = true;
    dirtyNotice.hidden = false;
    if (selected === input) bar.value = input.value;
    recalculate();
  }
  inputs.forEach(input => {
    input.addEventListener('focus', () => {
      if (selected) selected.closest('td').classList.remove('selected');
      selected = input; selected.closest('td').classList.add('selected');
      label.textContent = input.dataset.cell; bar.disabled = false; bar.value = input.value;
    });
    input.addEventListener('input', () => edited(input));
  });
  bar.addEventListener('input', () => { if (selected) { selected.value = bar.value; edited(selected); } });
  recalculate();
}
