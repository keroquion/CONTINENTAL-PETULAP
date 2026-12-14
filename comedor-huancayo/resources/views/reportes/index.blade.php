@extends('layouts.app')
@section('titulo', 'Reportes')
@section('contenido')
<div class="titulo"><h1>Reporte de {{ $mes->translatedFormat('F \d\e Y') }}</h1><a class="boton boton-claro" href="{{ route('reportes.descargar', ['mes' => $mes->format('Y-m')]) }}">Descargar para Excel</a></div>
<form method="get" class="filtro">
    <label for="mes">Mes</label>
    <input type="month" id="mes" name="mes" value="{{ $mes->format('Y-m') }}" max="{{ today()->format('Y-m') }}">
    <button class="boton boton-claro">Ver</button>
</form>
<h2>Raciones por comedor</h2>
<div class="tabla" tabindex="0" role="region" aria-label="Raciones por comedor">
    <table>
        <thead><tr><th>Comedor</th><th>Distrito</th><th class="num">Raciones</th><th class="num">Personas</th><th class="num">Días</th><th class="num">Promedio por día</th></tr></thead>
        <tbody>
        @forelse ($filas as $f)
            <tr><th scope="row">{{ $f->nombre }}</th><td data-l="Distrito">{{ $f->distrito }}</td><td data-l="Raciones" class="num">{{ $f->raciones }}</td><td data-l="Personas" class="num">{{ $f->personas }}</td><td data-l="Días" class="num">{{ $f->dias }}</td><td data-l="Promedio por día" class="num">{{ number_format($f->raciones / $f->dias, 1) }}</td></tr>
        @empty
            <tr><td colspan="6" class="vacio">No hay raciones registradas en ese mes.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="dos">
    <section>
        <h2>Por condición</h2>
        <div class="tabla tabla-chica" tabindex="0" role="region" aria-label="Raciones por condición"><table>
            <thead><tr><th>Condición</th><th class="num">Personas</th><th class="num">Raciones</th></tr></thead>
            <tbody>@forelse ($condiciones as $c)<tr><th scope="row">{{ $textos[$c->condicion] }}</th><td data-l="Personas" class="num">{{ $c->personas }}</td><td data-l="Raciones" class="num">{{ $c->raciones }}</td></tr>@empty<tr><td colspan="3" class="vacio">Sin datos.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
    <section>
        <h2>Movimiento de insumos</h2>
        <div class="tabla tabla-chica" tabindex="0" role="region" aria-label="Movimiento de insumos"><table>
            <thead><tr><th>Motivo</th><th class="num">Cantidad</th></tr></thead>
            <tbody>@forelse ($motivos as $m)<tr><th scope="row">{{ (\App\Models\Movimiento::ENTRADAS + \App\Models\Movimiento::SALIDAS)[$m->motivo] }}</th><td data-l="Cantidad" class="num">{{ number_format($m->total, 2) }} {{ $m->unidad }}</td></tr>@empty<tr><td colspan="2" class="vacio">Sin datos.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
</div>
@endsection
