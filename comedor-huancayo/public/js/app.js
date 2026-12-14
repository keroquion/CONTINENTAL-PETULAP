// Menú: se muestra en línea solo si todos los enlaces entran en la fila
const cabecera = document.querySelector('.cabecera');
if (cabecera) {
    const fila = cabecera.querySelector('.cabecera-fila');
    const lista = document.getElementById('menu-lista');
    let anchoAnterior = 0;
    const medir = () => {
        const ancho = cabecera.clientWidth;
        const enLinea = cabecera.classList.contains('en-linea');
        if (!enLinea && ancho <= anchoAnterior) return;
        anchoAnterior = ancho;
        const abierto = lista.hasAttribute('popover') && lista.matches(':popover-open');
        lista.removeAttribute('popover');
        cabecera.classList.add('en-linea');
        if (fila.scrollWidth > fila.clientWidth) {
            cabecera.classList.remove('en-linea');
            lista.setAttribute('popover', 'auto');
            if (abierto) lista.showPopover();
        }
    };
    const ojo = new ResizeObserver(medir);
    ojo.observe(cabecera);
    ojo.observe(lista);
    medir();
}

// Confirmación antes de anular, dar de baja o eliminar (sin JavaScript el formulario se envía igual)
const dialogo = document.getElementById('confirmar');
let pendiente = null;
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (!dialogo || !f.dataset.confirmar) return;
    e.preventDefault();
    pendiente = f;
    document.getElementById('confirmar-titulo').textContent = f.dataset.confirmar;
    document.getElementById('confirmar-texto').textContent = f.dataset.texto;
    document.getElementById('confirmar-si').textContent = f.dataset.si;
    dialogo.showModal();
});
dialogo?.addEventListener('close', () => {
    const si = dialogo.returnValue === 'si';
    dialogo.returnValue = '';
    if (si) pendiente?.submit();
    pendiente = null;
});

// El lector de pantalla recibe el error al mismo tiempo que se ve (:user-invalid)
const sincronizar = (c) => {
    const id = c.dataset.error;
    if (!id) return;
    const malo = c.matches(':user-invalid') || document.getElementById(id)?.classList.contains('error-visible');
    const ids = new Set((c.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
    if (malo) { ids.add(id); c.setAttribute('aria-invalid', 'true'); } else { ids.delete(id); c.removeAttribute('aria-invalid'); }
    if (ids.size) c.setAttribute('aria-describedby', [...ids].join(' ')); else c.removeAttribute('aria-describedby');
};
// El error que mandó el servidor se quita al escribir, no al salir del campo: si la página
// se moviera justo al hacer clic en otro botón, ese clic se perdería.
document.addEventListener('input', (e) => document.getElementById(e.target.dataset?.error)?.classList.remove('error-visible'));
for (const tipo of ['change', 'focusout']) document.addEventListener(tipo, (e) => e.target.dataset?.error && e.target.value && sincronizar(e.target));
document.addEventListener('invalid', (e) => requestAnimationFrame(() => sincronizar(e.target)), true);
