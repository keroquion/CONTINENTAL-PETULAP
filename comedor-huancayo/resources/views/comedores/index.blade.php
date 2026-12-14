@extends('layouts.app')
@section('titulo', 'Comedores')
@section('contenido')
<div class="titulo"><h1>Comedores</h1>@can('administrar')<a class="boton" href="{{ route('comedores.create') }}">Registrar comedor</a>@endcan</div>
@can('administrar')
<form method="get" class="filtro">
    <label for="buscar">Nombre o distrito</label>
    <input type="search" id="buscar" name="buscar" value="{{ $buscar }}">
    <button class="boton boton-claro">Buscar</button>
</form>
@endcan
<div class="tabla" tabindex="0" role="region" aria-label="Lista de comedores">
    <table>
        <thead><tr><th>Comedor</th><th>Distrito</th><th>Dirección</th><th class="num">Capacidad</th><th class="num">Beneficiarios</th><th>Estado</th>@can('administrar')<th><span class="oculto">Acciones</span></th>@endcan</tr></thead>
        <tbody>
        @forelse ($comedores as $c)
            <tr>
                <th scope="row">{{ $c->nombre }}</th>
                <td data-l="Distrito">{{ $c->distrito }}</td>
                <td data-l="Dirección">{{ $c->direccion }}</td>
                <td data-l="Capacidad" class="num">{{ $c->capacidad }} por día</td>
                <td data-l="Beneficiarios" class="num">{{ $c->beneficiarios_count }}</td>
                <td data-l="Estado">{{ $c->activo ? 'Activo' : 'Inactivo' }}</td>
                @can('administrar')
                <td class="celda-accion">
                    <a href="{{ route('comedores.edit', $c) }}">Editar</a>
                    @if ($c->activo)
                    <form method="post" action="{{ route('comedores.destroy', $c) }}" data-confirmar="¿Dar de baja este comedor?" data-texto="Si {{ $c->nombre }} tiene registros, se desactiva y se conserva su historial." data-si="Dar de baja">@csrf @method('delete')<button class="enlace enlace-peligro">Dar de baja</button></form>
                    @endif
                </td>
                @endcan
            </tr>
        @empty
            <tr><td colspan="7" class="vacio">No se encontraron comedores.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $comedores->links() }}
@endsection
