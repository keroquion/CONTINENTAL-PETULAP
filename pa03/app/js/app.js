// Lógica de la página de equipos: llama a api.php con fetch y pinta la tabla.

const ESTADOS = {
    recibido: 'Recibido',
    diagnostico: 'En diagnóstico',
    reparacion: 'En reparación',
    listo: 'Listo para entregar',
    entregado: 'Entregado'
};

const $ = (id) => document.getElementById(id);
const modal = new bootstrap.Modal($('modalEquipo'));
const modalEliminar = new bootstrap.Modal($('modalEliminar'));
let paginaActual = 1;
let totalPaginas = 1;

async function api(accion, parametros = {}, cuerpo = null) {
    const url = 'api.php?' + new URLSearchParams({ accion, ...parametros });
    const opciones = cuerpo
        ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(cuerpo) }
        : {};
    const respuesta = await fetch(url, opciones);
    const datos = await respuesta.json();
    if (!respuesta.ok) throw new Error(datos.error || 'Algo salió mal.');
    return datos;
}

function escapar(texto) {
    const div = document.createElement('div');
    div.textContent = texto;
    return div.innerHTML;
}

function avisar(texto, tipo = 'success') {
    const aviso = $('aviso');
    aviso.className = `alert alert-${tipo}`;
    aviso.textContent = texto;
    clearTimeout(avisar.timer);
    avisar.timer = setTimeout(() => aviso.classList.add('d-none'), 4000);
}

// números de las tarjetas de arriba
async function cargarResumen() {
    try {
        const totales = await api('resumen');
        document.querySelectorAll('.tarjeta').forEach((t) => {
            const estado = t.dataset.estado;
            $('n-' + estado).textContent = Number(totales[estado] || 0).toLocaleString('es-PE');
            t.classList.toggle('activa', $('filtroEstado').value === estado);
        });
    } catch (error) {
        // si falla el resumen, la tabla sigue funcionando
    }
}

async function cargarTabla() {
    cargarResumen();
    const tabla = $('tabla');
    try {
        const datos = await api('listar', {
            pagina: paginaActual,
            estado: $('filtroEstado').value,
            buscar: $('buscar').value.trim()
        });
        totalPaginas = datos.paginas;

        if (datos.filas.length === 0) {
            tabla.innerHTML = '<tr><td colspan="8" class="text-center text-secondary py-4">No se encontraron equipos.</td></tr>';
        } else {
            tabla.innerHTML = datos.filas.map((f) => `
                <tr>
                    <td class="text-nowrap">${f.fecha}</td>
                    <td class="serie">${escapar(f.serie)}</td>
                    <td>${escapar(f.modelo)}</td>
                    <td>${escapar(f.cliente)}<br><span class="text-secondary small">DNI ${f.dni}</span></td>
                    <td>${escapar(f.falla)}</td>
                    <td><span class="estado estado-${f.estado}">${ESTADOS[f.estado]}</span></td>
                    <td class="text-end text-nowrap">S/ ${Number(f.costo).toFixed(2)}</td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-primary" data-editar="${f.id}">Editar</button>
                        <button class="btn btn-sm btn-outline-danger" data-eliminar="${f.id}" data-serie="${escapar(f.serie)}">Eliminar</button>
                    </td>
                </tr>`).join('');
        }
        $('resumen').textContent = `${datos.total.toLocaleString('es-PE')} equipos · página ${datos.pagina} de ${datos.paginas}`;
        $('anterior').disabled = paginaActual <= 1;
        $('siguiente').disabled = paginaActual >= totalPaginas;
    } catch (error) {
        tabla.innerHTML = `<tr><td colspan="8" class="text-danger py-4">${escapar(error.message)}</td></tr>`;
    }
}

async function cargarMarcas() {
    const marcas = await api('marcas');
    $('marca').innerHTML = '<option value="">Elige...</option>' +
        marcas.map((m) => `<option value="${m.id}">${escapar(m.nombre)}</option>`).join('');
}

async function verificarCliente() {
    const dni = $('dni').value.trim();
    const texto = $('nombreCliente');
    texto.className = 'form-text';
    try {
        const cliente = await api('cliente', { dni });
        texto.textContent = `Cliente: ${cliente.nombres} · ${cliente.telefono}`;
        texto.classList.add('text-success');
    } catch (error) {
        texto.textContent = error.message;
        texto.classList.add('text-danger');
    }
}

function abrirFormulario(equipo = null) {
    $('formEquipo').reset();
    $('errorForm').classList.add('d-none');
    $('nombreCliente').className = 'form-text';
    $('nombreCliente').textContent = 'Ejemplo de DNI registrado: 52306682';
    $('tituloModal').textContent = equipo ? 'Editar equipo' : 'Registrar equipo';
    $('id').value = equipo ? equipo.id : '';
    if (equipo) {
        $('dni').value = equipo.dni;
        $('marca').value = equipo.marca_id;
        $('serie').value = equipo.serie;
        $('modelo').value = equipo.modelo;
        $('falla').value = equipo.falla;
        $('estado').value = equipo.estado;
        $('costo').value = equipo.costo;
        $('nombreCliente').textContent = `Cliente: ${equipo.cliente}`;
    }
    modal.show();
}

async function guardar(evento) {
    evento.preventDefault();
    const id = $('id').value;
    const datos = {
        id,
        dni: $('dni').value.trim(),
        marca_id: $('marca').value,
        serie: $('serie').value.trim(),
        modelo: $('modelo').value.trim(),
        falla: $('falla').value.trim(),
        estado: $('estado').value,
        costo: $('costo').value
    };
    try {
        await api(id ? 'actualizar' : 'crear', {}, datos);
        modal.hide();
        avisar(id ? 'Cambios guardados.' : 'Equipo registrado.');
        if (!id) {
            // muestra el equipo recién creado buscándolo por su serie
            $('buscar').value = datos.serie.toUpperCase();
            $('filtroEstado').value = '';
            paginaActual = 1;
        }
        cargarTabla();
    } catch (error) {
        $('errorForm').textContent = error.message;
        $('errorForm').classList.remove('d-none');
    }
}

// DELETE: primero se pide confirmación en un modal
let porEliminar = null;

function eliminar(id, serie) {
    porEliminar = { id, serie };
    $('textoEliminar').innerHTML =
        `¿Seguro que quieres eliminar el equipo con serie <strong>${escapar(serie)}</strong>? Esta acción no se puede deshacer.`;
    modalEliminar.show();
}

$('btnConfirmarEliminar').addEventListener('click', async () => {
    modalEliminar.hide();
    try {
        await api('eliminar', {}, { id: porEliminar.id });
        avisar(`Equipo ${porEliminar.serie} eliminado.`, 'warning');
        cargarTabla();
    } catch (error) {
        avisar(error.message, 'danger');
    }
});

// Eventos
$('btnNuevo').addEventListener('click', () => abrirFormulario());
$('btnCliente').addEventListener('click', verificarCliente);
$('formEquipo').addEventListener('submit', guardar);
$('filtros').addEventListener('submit', (e) => {
    e.preventDefault();
    paginaActual = 1;
    cargarTabla();
});
$('filtroEstado').addEventListener('change', () => {
    paginaActual = 1;
    cargarTabla();
});
// al tocar una tarjeta se filtra por ese estado (otra vez para quitar el filtro)
$('tarjetas').addEventListener('click', (e) => {
    const tarjeta = e.target.closest('.tarjeta');
    if (!tarjeta) return;
    const estado = tarjeta.dataset.estado;
    $('filtroEstado').value = $('filtroEstado').value === estado ? '' : estado;
    $('buscar').value = '';
    paginaActual = 1;
    cargarTabla();
});
$('anterior').addEventListener('click', () => { paginaActual--; cargarTabla(); });
$('siguiente').addEventListener('click', () => { paginaActual++; cargarTabla(); });

$('tabla').addEventListener('click', async (e) => {
    const editar = e.target.dataset.editar;
    const borrar = e.target.dataset.eliminar;
    if (editar) {
        try {
            abrirFormulario(await api('obtener', { id: editar }));
        } catch (error) {
            avisar(error.message, 'danger');
        }
    }
    if (borrar) eliminar(borrar, e.target.dataset.serie);
});

cargarMarcas();
cargarTabla();
