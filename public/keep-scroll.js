// Al agregar o quitar un producto la página se recarga: volvemos al mismo lugar de la tienda.
(() => {
  const key = 'empresario-scroll:' + new URL(location.href).searchParams.get('place');
  try {
    const saved = sessionStorage.getItem(key);
    sessionStorage.removeItem(key);
    if (saved !== null) scrollTo(0, Number(saved));
    document.addEventListener('submit', event => {
      if (event.target.closest('.choice-grid')) sessionStorage.setItem(key, String(scrollY));
    });
  } catch { /* Sin almacenamiento, la tienda se abre desde arriba. */ }
})();
