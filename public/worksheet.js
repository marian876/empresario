import { assessWorksheet } from './worksheet-calc.mjs?v=20261224-bloques';
import { canInsertReference, insertAt, referenceRange, functionSuggestions, formatSheetMoney, parseSheetValue, nextFormulaIndex } from './worksheet-interaction.mjs?v=20261220-formato';

const bar = document.querySelector('#formula-bar'), label = document.querySelector('#cell-label');
if (bar && label) {
  const inputs = [...document.querySelectorAll('.formula-cell')];
  const given = {};
  document.querySelectorAll('.cost-sheet tbody tr').forEach(row => {
    const number = row.querySelector('th')?.textContent.trim(), cell = row.querySelector('.sheet-given');
    if (!number || !cell) return;
    const value = parseSheetValue(cell.textContent);
    if (value !== null) given['B' + number] = value;
  });
  const section = inputs[0]?.closest('section');
  const dirtyNotice = document.createElement('p');
  dirtyNotice.className = 'sheet-status needs-work'; dirtyNotice.hidden = true;
  dirtyNotice.textContent = 'Cambiaste las fórmulas en esta pantalla. Pulsá «Guardar» para guardarlas y comprobarlas.';
  section?.querySelector('form')?.before(dirtyNotice);
  const cells = new Map(); let selected = null, barEditing = false;
  const table = section?.querySelector('.cost-sheet');
  const referenceCells = new Map();
  table?.querySelectorAll('tbody tr').forEach(row => {
    const number = row.querySelector('th')?.textContent.trim();
    const td = row.querySelector('.sheet-given, .sheet-edit');
    if (number && td && /^([2-9]|1[0-9]|2[0-6])$/.test(number)) referenceCells.set('B' + number, td);
  });
  const menu = document.createElement('div'); menu.className = 'formula-suggestions';
  menu.setAttribute('role', 'listbox'); menu.setAttribute('aria-label', 'Sugerencias de funciones'); menu.hidden = true;
  document.body.append(menu);
  let suggestions = [], suggestionIndex = 0, suggestionEditor = null, dragReference = null, consumeClick = false;
  function hideSuggestions() { menu.hidden = true; suggestions = []; suggestionEditor = null; }
  function updateSuggestions(editor) {
    if (!editor || editor.selectionStart !== editor.selectionEnd) { hideSuggestions(); return; }
    const matches = functionSuggestions(editor.value, editor.selectionStart);
    if (!matches.length) { hideSuggestions(); return; }
    suggestions = matches; suggestionIndex = 0; suggestionEditor = editor;
    menu.replaceChildren();
    matches.forEach((item, index) => {
      const button = document.createElement('button'); button.type = 'button'; button.setAttribute('role', 'option');
      const name = document.createElement('strong'); name.textContent = item.name;
      const description = document.createElement('span'); description.textContent = item.help;
      button.append(name, description); button.addEventListener('pointerdown', event => event.preventDefault());
      button.addEventListener('click', () => acceptSuggestion(index)); menu.append(button);
    });
    const rect = editor.getBoundingClientRect();
    menu.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - 290)) + 'px';
    menu.style.top = Math.min(rect.bottom + 4, window.innerHeight - 95) + 'px';
    menu.hidden = false; updateSuggestionSelection();
  }
  function updateSuggestionSelection() {
    [...menu.children].forEach((button, index) => button.setAttribute('aria-selected', String(index === suggestionIndex)));
  }
  function acceptSuggestion(index = suggestionIndex) {
    const editor = suggestionEditor, item = suggestions[index];
    if (!editor || !item || !selected) return;
    const insertion = insertAt(editor.value, item.start, item.end, item.name + '()');
    if (!insertion) { hideSuggestions(); return; }
    editor.value = insertion.value; edited(selected, insertion.value);
    editor.focus({preventScroll:true}); const caret = item.start + item.name.length + 1;
    editor.setSelectionRange(caret, caret); hideSuggestions();
  }
  function suggestionKey(event, editor) {
    if (menu.hidden || suggestionEditor !== editor) return false;
    if (event.key === 'Escape') { event.preventDefault(); hideSuggestions(); return true; }
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault(); suggestionIndex = (suggestionIndex + (event.key === 'ArrowDown' ? 1 : -1) + suggestions.length) % suggestions.length;
      updateSuggestionSelection(); return true;
    }
    if (event.key === 'Enter' || event.key === 'Tab') { event.preventDefault(); acceptSuggestion(); return true; }
    return false;
  }
  function clearReferences() { for (const td of referenceCells.values()) td.classList.remove('sheet-reference'); }
  function paintRange(first, last) {
    clearReferences(); const a = Number(first.slice(1)), b = Number(last.slice(1));
    for (let row = Math.min(a,b); row <= Math.max(a,b); row++) referenceCells.get('B'+row)?.classList.add('sheet-reference');
  }
  function hasRange(first, last) {
    const a=Number(first.slice(1)), b=Number(last.slice(1));
    for(let row=Math.min(a,b); row<=Math.max(a,b); row++) if(!referenceCells.has('B'+row)) return false;
    return true;
  }
  function updateReference(last) {
    if (!dragReference || !hasRange(dragReference.first, last)) return;
    const reference = referenceRange(dragReference.first, last);
    const insertion = insertAt(dragReference.formula, dragReference.start, dragReference.end, reference);
    if (!insertion) return;
    const editor=dragReference.editor; editor.value=insertion.value; edited(selected, insertion.value);
    editor.focus({preventScroll:true}); editor.setSelectionRange(insertion.caret, insertion.caret);
    paintRange(dragReference.first, last); hideSuggestions();
  }
  document.addEventListener('pointerdown', event => {
    if (event.button !== 0 || !selected || !table?.contains(event.target)) return;
    const td = event.target.closest('td.sheet-given, td.sheet-edit');
    const first = [...referenceCells].find(([,cell]) => cell === td)?.[0];
    const editor = document.activeElement;
    const active = editor === bar || (editor === selected && cells.get(selected).editing);
    if (!first || !active || td.contains(editor) || !canInsertReference(editor.value, editor.selectionStart, editor.selectionEnd)) return;
    event.preventDefault(); event.stopPropagation();
    dragReference={editor, first, formula:editor.value, start:editor.selectionStart, end:editor.selectionEnd};
    updateReference(first);
  }, true);
  document.addEventListener('pointermove', event => {
    if (!dragReference) return;
    const td=document.elementFromPoint(event.clientX,event.clientY)?.closest('td.sheet-given, td.sheet-edit');
    const last=[...referenceCells].find(([,cell]) => cell===td)?.[0];
    if (last) updateReference(last);
  }, true);
  document.addEventListener('pointerup', event => {
    if (!dragReference) return;
    event.preventDefault(); event.stopPropagation(); dragReference=null; consumeClick=true;
    setTimeout(() => { consumeClick=false; }, 0);
  }, true);
  document.addEventListener('click', event => {
    if (consumeClick) { event.preventDefault(); event.stopPropagation(); consumeClick=false; }
  }, true);
  window.addEventListener('resize', hideSuggestions);
  window.addEventListener('scroll', hideSuggestions, true);
  for (const input of inputs) {
    const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = input.name; hidden.value = input.value;
    input.after(hidden); input.removeAttribute('name'); input.readOnly = true;
    input.setAttribute('autocomplete', 'off'); input.setAttribute('spellcheck', 'false');
    input.setAttribute('aria-description', 'Seleccioná para ver la fórmula en la barra. Escribí o pegá una fórmula, o usá F2 para editarla.');
    const td = input.closest('td'); td.querySelector('.sheet-result')?.remove();
    const liveError = document.createElement('small'); liveError.className = 'sheet-live-error';
    liveError.id = 'sheet-live-' + input.dataset.cell; liveError.hidden = true;
    liveError.setAttribute('aria-live', 'polite'); input.setAttribute('aria-describedby', liveError.id); td.append(liveError);
    const written = document.createElement('small'); written.className = 'sheet-formula'; written.hidden = true; input.after(written);
    cells.set(input, { hidden, td, liveError, written, editing: false, original: '' });
  }
  function recalculate() {
    const formulas = Object.fromEntries(inputs.map(input => [input.dataset.cell, cells.get(input).hidden.value]));
    const values = assessWorksheet(given, formulas, inputs[0]?.closest('form')?.dataset.sheetLayout);
    for (const input of inputs) {
      const cell = cells.get(input), result = values[input.dataset.cell], serverError = cell.td.querySelector('.sheet-error');
      const editing = cell.editing || (input === selected && barEditing);
      if (!cell.editing) input.value = result?.error ? '#ERROR' : result ? formatSheetMoney(result.value) : '';
      // La fórmula del alumno queda a la vista debajo del resultado.
      cell.written.hidden = editing || !cell.hidden.value.trim();
      cell.written.textContent = 'Tu fórmula: ' + cell.hidden.value.trim();
      const error = !editing && (result?.error || result?.validationError || serverError?.textContent.trim());
      cell.td.classList.toggle('has-error', !!error);
      input.setAttribute('aria-invalid', error ? 'true' : 'false');
      cell.liveError.hidden = !(result?.error || result?.validationError) || editing || !!serverError;
      cell.liveError.textContent = result?.error || result?.validationError || '';
    }
    showProgress();
  }
  const progress = section?.querySelector('#sheet-progress');
  function showProgress() {
    if (!progress) return;
    const done = inputs.filter(input => { const cell = cells.get(input); return cell.hidden.value.trim() && !cell.td.classList.contains('has-error') && !(cell.editing || (input === selected && barEditing)); }).length;
    progress.hidden = false;
    progress.textContent = '⭐'.repeat(done) + '☆'.repeat(inputs.length - done) + (done === inputs.length ? ' ¡Todas! Ahora revisalas.' : ` ${done} de ${inputs.length}`);
  }
  function select(input) {
    if (selected && selected !== input) cells.get(selected).td.classList.remove('selected');
    selected = input; cells.get(input).td.classList.add('selected');
    label.textContent = input.dataset.cell; bar.disabled = false; bar.placeholder = '= Escribí tu fórmula'; bar.value = cells.get(input).hidden.value;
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
    cell.editing = false; input.readOnly = true; hideSuggestions(); clearReferences();
    if (formula !== cell.hidden.value) edited(input, formula);
    else { if (selected === input) bar.value = formula; recalculate(); }
  }
  function moveCell(direction, pendingFirst = false) {
    if (!selected) return;
    const current = selected; finishEdit(current); hideSuggestions(); clearReferences();
    const formulas = inputs.map(input => cells.get(input).hidden.value);
    const target = nextFormulaIndex(formulas, inputs.indexOf(current), direction, pendingFirst);
    inputs[target]?.focus();
  }
  inputs.forEach(input => {
    input.addEventListener('focus', () => select(input));
    input.addEventListener('pointerup', event => { if (event.pointerType === 'touch' && !cells.get(input).editing) { select(input); bar.focus(); } });
    input.addEventListener('dblclick', () => beginEdit(input, cells.get(input).hidden.value));
    input.addEventListener('blur', () => finishEdit(input));
    input.addEventListener('input', () => { if (cells.get(input).editing) { edited(input, input.value); updateSuggestions(input); } });
    input.addEventListener('click', () => { if (cells.get(input).editing) updateSuggestions(input); });
    input.addEventListener('paste', event => {
      if (cells.get(input).editing) return;
      event.preventDefault(); beginEdit(input, event.clipboardData.getData('text').slice(0, input.maxLength));
    });
    input.addEventListener('keydown', event => {
      const cell = cells.get(input);
      if (suggestionKey(event, input)) return;
      if (event.key === 'Enter') { event.preventDefault(); moveCell(event.shiftKey ? -1 : 1, !event.shiftKey); return; }
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); moveCell(event.key === 'ArrowDown' ? 1 : -1); return; }
      if (event.key === 'Escape' && cell.editing) { event.preventDefault(); finishEdit(input, true); return; }
      if (cell.editing) return;
      if (event.key === 'F2') { event.preventDefault(); beginEdit(input, cell.hidden.value); return; }
      if (event.key === 'Backspace' || event.key === 'Delete') { event.preventDefault(); beginEdit(input, ''); return; }
      if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
        event.preventDefault(); beginEdit(input, event.key);
      }
    });
  });
  bar.addEventListener('focus', () => { barEditing = true; recalculate(); updateSuggestions(bar); });
  bar.addEventListener('blur', () => { barEditing = false; hideSuggestions(); clearReferences(); recalculate(); });
  bar.addEventListener('input', () => { if (selected) { edited(selected, bar.value); updateSuggestions(bar); } });
  bar.addEventListener('click', () => updateSuggestions(bar));
  bar.addEventListener('keydown', event => {
    if (suggestionKey(event, bar)) return;
    if (event.key === 'Enter' && selected) { event.preventDefault(); moveCell(event.shiftKey ? -1 : 1, !event.shiftKey); }
    else if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && selected) { event.preventDefault(); moveCell(event.key === 'ArrowDown' ? 1 : -1); }
  });
  window.addEventListener('pageshow', recalculate);
  recalculate();
}
