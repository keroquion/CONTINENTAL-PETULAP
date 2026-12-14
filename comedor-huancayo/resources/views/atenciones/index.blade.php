@extends('layouts.app')
@section('titulo', 'Raciones')
@section('contenido')
<h1>Raciones</h1>
@if ($fecha->isToday())
<form method="post" action="{{ route('atenciones.store') }}" class="escanear">
    @csrf
    <x-campo nombre="dni" etiqueta="DNI de la persona" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" required autofocus autocomplete="off" error="El DNI tiene 8 números." />
    <button class="boton">Registrar ración</button>
</form>
@endif
<div class="barra-lista">
    <p><strong>{{ $total }}</strong> {{ $total === 1 ? 'ración' : 'raciones' }} el {{ $fecha->format('d/m/Y') }}@if ($fecha->isToday()), de {{ $capacidad }} posibles @endif</p>
    <form method="get" class="filtro">
        <label for="fecha">Ver otro día</label>
        <input type="date" id="fecha" name="fecha" value="{{ $fecha->toDateString() }}" max="{{ today()->toDateString() }}">
        <button class="boton boton-claro">Ver</button>
    </form>
</div>
<div class="tabla" tabindex="0" role="region" aria-label="Raciones del día">
    <table>
        <thead><tr><th>Persona</th><th>DNI</th><th>Condición</th><th>Comedor</th><th>Registró</th><th><span class="oculto">Acciones</span></th></tr></thead>
        <tbody>
        @forelse ($atenciones as $a)
            <tr>
                <th scope="row">{{ $a->beneficiario->nombre_completo }}</th>
                <td data-l="DNI">{{ $a->beneficiario->dni_oculto }}</td>
                <td data-l="Condición">{{ \App\Models\Beneficiario::CONDICIONES[$a->beneficiario->condicion] }}</td>
                <td data-l="Comedor">{{ $a->comedor->nombre }}</td>
                <td data-l="Registró">{{ $a->usuario->name }}, {{ $a->created_at->format('H:i') }}</td>
                <td class="celda-accion">
                    @if ($fecha->isToday() || auth()->user()->esAdmin())
                    <form method="post" action="{{ route('atenciones.destroy', $a) }}" data-confirmar="¿Anular esta ración?" data-texto="{{ $a->beneficiario->nombre_completo }} podrá recibirla otra vez ese día." data-si="Anular">@csrf @method('delete')<button class="enlace enlace-peligro">Anular</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="vacio">No hay raciones registradas ese día.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $atenciones->links() }}
@endsection
