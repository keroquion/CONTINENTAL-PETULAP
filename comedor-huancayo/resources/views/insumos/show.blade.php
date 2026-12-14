@extends('layouts.app')
@section('titulo', $insumo->nombre)
@section('contenido')
<div class="titulo">
    <div><h1>{{ $insumo->nombre }}</h1><p class="bajada">{{ $insumo->comedor->nombre }}</p></div>
    <div class="acciones">
        <a class="boton boton-claro" href="{{ route('insumos.edit', $insumo) }}">Editar</a>
        @if ($movimientos->total() === 0)
        <form method="post" action="{{ route('insumos.destroy', $insumo) }}" data-confirmar="¿Eliminar este insumo?" data-texto="{{ $insumo->nombre }} no tiene movimientos y se borrará de la lista." data-si="Eliminar">@csrf @method('delete')<button class="boton boton-claro">Eliminar</button></form>
        @endif
    </div>
</div>
<div class="cifras">
    <div class="cifra @if ($insumo->bajo) cifra-alerta @endif"><span>Stock actual</span><strong>{{ $insumo->stock }}</strong><small>{{ $insumo->unidad }}</small></div>
    <div class="cifra"><span>Stock mínimo</span><strong>{{ $insumo->stock_minimo }}</strong><small>{{ $insumo->unidad }}</small></div>
</div>
<h2>Registrar movimiento</h2>
<form method="post" action="{{ route('insumos.mover', $insumo) }}" class="formulario formulario-fila">
    @csrf
    <div class="campo">
        <label for="motivo">Motivo</label>
        <select id="motivo" name="motivo" required>
            <optgroup label="Entrada">@foreach (\App\Models\Movimiento::ENTRADAS as $k => $t)<option value="{{ $k }}" @selected(old('motivo') === $k)>{{ $t }}</option>@endforeach</optgroup>
            <optgroup label="Salida">@foreach (\App\Models\Movimiento::SALIDAS as $k => $t)<option value="{{ $k }}" @selected(old('motivo') === $k)>{{ $t }}</option>@endforeach</optgroup>
        </select>
    </div>
    <x-campo nombre="cantidad" etiqueta="Cantidad ({{ $insumo->unidad }})" tipo="number" min="0.01" max="99999" step="0.01" required error="Escribe una cantidad mayor que 0." />
    <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="today()->toDateString()" max="{{ today()->toDateString() }}" required error="Elige una fecha que no sea futura." />
    <x-campo nombre="detalle" etiqueta="Detalle (opcional)" maxlength="160" />
    <button class="boton">Registrar</button>
</form>
<h2>Historial</h2>
<div class="tabla" tabindex="0" role="region" aria-label="Historial de movimientos">
    <table>
        <thead><tr><th>Fecha</th><th>Motivo</th><th class="num">Cantidad</th><th>Detalle</th><th>Registró</th></tr></thead>
        <tbody>
        @forelse ($movimientos as $m)
            <tr>
                <th scope="row">{{ $m->fecha->format('d/m/Y') }}</th>
                <td data-l="Motivo">{{ $m->motivo_texto }}</td>
                <td data-l="Cantidad" class="num">{{ $m->tipo === 'entrada' ? '+' : '−' }}{{ $m->cantidad }} {{ $insumo->unidad }}</td>
                <td data-l="Detalle">{{ $m->detalle ?: 'Sin detalle' }}</td>
                <td data-l="Registró">{{ $m->usuario->name }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="vacio">Todavía no hay movimientos.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $movimientos->links() }}
@endsection
