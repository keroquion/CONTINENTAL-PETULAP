@extends('layouts.app')
@section('titulo', 'Beneficiarios')
@section('contenido')
<div class="titulo"><h1>Beneficiarios</h1><a class="boton" href="{{ route('beneficiarios.create') }}">Registrar persona</a></div>
<form method="get" class="filtro">
    <label for="buscar">Nombre o DNI completo</label>
    <input type="search" id="buscar" name="buscar" value="{{ $buscar }}">
    <label for="condicion">Condición</label>
    <select id="condicion" name="condicion">
        <option value="">Todas</option>
        @foreach (\App\Models\Beneficiario::CONDICIONES as $k => $t)<option value="{{ $k }}" @selected($condicion === $k)>{{ $t }}</option>@endforeach
    </select>
    <button class="boton boton-claro">Buscar</button>
</form>
<div class="tabla" tabindex="0" role="region" aria-label="Lista de beneficiarios">
    <table>
        <thead><tr><th>Persona</th><th>DNI</th><th>Edad</th><th>Condición</th><th>Comedor</th><th>Estado</th><th><span class="oculto">Acciones</span></th></tr></thead>
        <tbody>
        @forelse ($beneficiarios as $b)
            <tr>
                <th scope="row">{{ $b->nombre_completo }}</th>
                <td data-l="DNI">{{ $b->dni_oculto }}</td>
                <td data-l="Edad">{{ $b->fecha_nacimiento->age }} años</td>
                <td data-l="Condición">{{ \App\Models\Beneficiario::CONDICIONES[$b->condicion] }}</td>
                <td data-l="Comedor">{{ $b->comedor->nombre }}</td>
                <td data-l="Estado">{{ $b->activo ? 'Activo' : 'Inactivo' }}</td>
                <td class="celda-accion">
                    <a href="{{ route('beneficiarios.edit', $b) }}">Editar</a>
                    @if ($b->activo)
                    <form method="post" action="{{ route('beneficiarios.destroy', $b) }}" data-confirmar="¿Dar de baja a esta persona?" data-texto="Si {{ $b->nombre_completo }} ya recibió raciones, se desactiva y se conserva su historial." data-si="Dar de baja">@csrf @method('delete')<button class="enlace enlace-peligro">Dar de baja</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="vacio">No se encontró a nadie con esa búsqueda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $beneficiarios->links() }}
@endsection
