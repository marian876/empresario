import { assessWorksheet } from './worksheet-calc.mjs?v=20261220-celdas2';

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
  const section = inputs[0]?.closest('section');
  const dirtyNotice = document.createElement('p');
  dirtyNotice.className = 'sheet-status needs-work'; dirtyNotice.hidden = true;
  dirtyNotice.textContent = 'Cambiaste las fórmulas en esta pantalla. Pulsá «Revisar mis fórmulas» para guardarlas y comprobarlas.';
  section?.querySelector('form')?.before(dirtyNotice);
  const format = new Intl.NumberFormat('es-PY', { maximumFractionDigits: 2 });
  const cells = new Map(); let selected = null, barEditing = false;
  for (const input of inputs) {
    const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = input.name; hidden.value = input.value;
    input.after(hidden); input.removeAttribute('name'); input.readOnly = true;
    input.setAttribute('autocomplete', 'off'); input.setAttribute('spellcheck', 'false');
    input.setAttribute('aria-description', 'Seleccioná para ver la fórmula en la barra. Escribí o pegá una fórmula, o usá F2 para editarla.');
    const td = input.closest('td'); td.querySelector('.sheet-result')?.remove();
    const liveError = document.createElement('small'); liveError.className = 'sheet-live-error';
    liveError.id = 'sheet-live-' + input.dataset.cell; liveError.hidden = true;
    liveError.setAttribute('aria-live', 'polite'); input.setAttribute('aria-describedby', liveError.id); td.append(liveError);
    cells.set(input, { hidden, td, liveError, editing: false, original: '' });
  }
  function recalculate() {
    const formulas = Object.fromEntries(inputs.map(input => [input.dataset.cell, cells.get(input).hidden.value]));
    const values = assessWorksheet(given, formulas);
    for (const input of inputs) {
      const cell = cells.get(input), result = values[input.dataset.cell], serverError = cell.td.querySelector('.sheet-error');
      const editing = cell.editing || (input === selected && barEditing);
      if (!cell.editing) input.value = result?.error ? '#ERROR' : result ? format.format(result.value) : '';
      const error = !editing && (result?.error || result?.validationError || serverError?.textContent.trim());
      cell.td.classList.toggle('has-error', !!error);
      input.setAttribute('aria-invalid', error ? 'true' : 'false');
      cell.liveError.hidden = !(result?.error || result?.validationError) || editing || !!serverError;
      cell.liveError.textContent = result?.error || result?.validationError || '';
    }
  }
  function select(input) {
    if (selected && selected !== input) cells.get(selected).td.classList.remove('selected');
    selected = input; cells.get(input).td.classList.add('selected');
    label.textContent = input.dataset.cell; bar.disabled = false; bar.value = cells.get(input).hidden.value;
  }
  function edited(input, formula) {
    cells.get(input).hidden.value = formula;
    section?.querySelectorAll('.sheet-error').forEach(error => error.remove());
    const previousStatus = section?.querySelector('.sheet-status:not(.needs-work)');
    if (previousStatus) previousStatus.hidden = true;
    dirtyNotice.hidden = false;
    if (selected === input && bar.value !== formula) bar.value = formula;
    recalculate();
  }
  function beginEdit(input, initial) {
    const cell = cells.get(input); select(input);
    cell.original = cell.hidden.value; cell.editing = true; input.readOnly = false;
    input.value = initial; input.setSelectionRange(input.value.length, input.value.length);
    if (initial !== cell.original) edited(input, initial);
  }
  function finishEdit(input, cancel = false) {
    const cell = cells.get(input); if (!cell.editing) return;
    const formula = cancel ? cell.original : input.value;
    cell.editing = false; input.readOnly = true;
    if (formula !== cell.hidden.value) edited(input, formula);
    else { if (selected === input) bar.value = formula; recalculate(); }
  }
  inputs.forEach(input => {
    input.addEventListener('focus', () => select(input));
    input.addEventListener('pointerup', event => { if (event.pointerType === 'touch' && !cells.get(input).editing) { select(input); bar.focus(); } });
    input.addEventListener('dblclick', () => beginEdit(input, cells.get(input).hidden.value));
    input.addEventListener('blur', () => finishEdit(input));
    input.addEventListener('input', () => { if (cells.get(input).editing) edited(input, input.value); });
    input.addEventListener('paste', event => {
      if (cells.get(input).editing) return;
      event.preventDefault(); beginEdit(input, event.clipboardData.getData('text').slice(0, input.maxLength));
    });
    input.addEventListener('keydown', event => {
      const cell = cells.get(input);
      if (event.key === 'Enter') { event.preventDefault(); finishEdit(input); return; }
      if (event.key === 'Escape' && cell.editing) { event.preventDefault(); finishEdit(input, true); return; }
      if (cell.editing) return;
      if (event.key === 'F2') { event.preventDefault(); beginEdit(input, cell.hidden.value); return; }
      if (event.key === 'Backspace' || event.key === 'Delete') { event.preventDefault(); beginEdit(input, ''); return; }
      if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
        event.preventDefault(); beginEdit(input, event.key);
      }
    });
  });
  bar.addEventListener('focus', () => { barEditing = true; recalculate(); });
  bar.addEventListener('blur', () => { barEditing = false; recalculate(); });
  bar.addEventListener('input', () => { if (selected) edited(selected, bar.value); });
  bar.addEventListener('keydown', event => { if (event.key === 'Enter' && selected) { event.preventDefault(); selected.focus(); } });
  window.addEventListener('pageshow', recalculate);
  recalculate();
}
