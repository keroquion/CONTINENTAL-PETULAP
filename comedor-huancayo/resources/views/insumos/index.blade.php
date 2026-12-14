@extends('layouts.app')
@section('titulo', 'Insumos')
@section('contenido')
<div class="titulo"><h1>Insumos</h1><a class="boton" href="{{ route('insumos.create') }}">Agregar insumo</a></div>
<form method="get" class="filtro">
    <label for="buscar">Nombre del insumo</label>
    <input type="search" id="buscar" name="buscar" value="{{ $buscar }}">
    <button class="boton boton-claro">Buscar</button>
</form>
<div class="tabla" tabindex="0" role="region" aria-label="Lista de insumos">
    <table>
        <thead><tr><th>Insumo</th><th>Comedor</th><th class="num">Stock</th><th class="num">Mínimo</th><th>Estado</th></tr></thead>
        <tbody>
        @forelse ($insumos as $i)
            <tr>
                <th scope="row"><a href="{{ route('insumos.show', $i) }}">{{ $i->nombre }}</a></th>
                <td data-l="Comedor">{{ $i->comedor->nombre }}</td>
                <td data-l="Stock" class="num">{{ $i->stock }} {{ $i->unidad }}</td>
                <td data-l="Mínimo" class="num">{{ $i->stock_minimo }} {{ $i->unidad }}</td>
                <td data-l="Estado">@if ($i->bajo)<span class="marca-alerta">Por agotarse</span>@else Suficiente @endif</td>
            </tr>
        @empty
            <tr><td colspan="5" class="vacio">No hay insumos con ese nombre.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $insumos->links() }}
@endsection
