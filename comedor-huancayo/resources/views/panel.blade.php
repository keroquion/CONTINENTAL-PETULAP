@extends('layouts.app')
@section('titulo', 'Inicio')
@section('contenido')
<h1>{{ auth()->user()->comedor?->nombre ?? 'Todos los comedores' }}</h1>
<p class="bajada">{{ ucfirst(today()->translatedFormat('l j \d\e F \d\e Y')) }}</p>

<div class="cifras">
    <div class="cifra"><span>Raciones de hoy</span><strong>{{ $hoy }}</strong><small>de {{ $capacidad }} posibles</small></div>
    <div class="cifra"><span>Beneficiarios activos</span><strong>{{ $activos }}</strong><small><a href="{{ route('beneficiarios.index') }}">Ver lista</a></small></div>
    <div class="cifra @if ($bajos->isNotEmpty()) cifra-alerta @endif"><span>Insumos por agotarse</span><strong>{{ $bajos->count() }}</strong><small>debajo de su mínimo</small></div>
</div>

<div class="dos">
    <section>
        <h2>Raciones de los últimos 14 días</h2>
        @php $max = max(1, $dias->max('n')); @endphp
        <svg class="grafico" viewBox="0 0 560 210" role="img" aria-label="Raciones por día: {{ $dias->map(fn ($d) => $d['fecha']->format('d/m').' '.$d['n'])->implode(', ') }}">
            <line x1="0" y1="180" x2="560" y2="180" class="eje"/>
            @foreach ($dias as $i => $d)
                @php $alto = round($d['n'] / $max * 145); $x = $i * 40; @endphp
                <rect x="{{ $x + 6 }}" y="{{ 180 - $alto }}" width="28" height="{{ $alto }}" rx="2" class="{{ $loop->last ? 'barra barra-hoy' : 'barra' }}"/>
                <text x="{{ $x + 20 }}" y="{{ 172 - $alto }}" class="valor">{{ $d['n'] ?: '' }}</text>
                <text x="{{ $x + 20 }}" y="199" class="dia">{{ $d['fecha']->format('d/m') }}</text>
            @endforeach
        </svg>
    </section>
    <section>
        <h2>Por agotarse</h2>
        @forelse ($bajos as $i)
            <a class="pendiente" href="{{ route('insumos.show', $i) }}">
                <span><strong>{{ $i->nombre }}</strong>@can('administrar')<small>{{ $i->comedor->nombre }}</small>@endcan</span>
                <span>{{ $i->stock }} de {{ $i->stock_minimo }} {{ $i->unidad }}</span>
            </a>
        @empty
            <p>Todos los insumos están por encima de su mínimo.</p>
        @endforelse
    </section>
</div>
<p><a class="boton" href="{{ route('atenciones.index') }}">Registrar raciones</a></p>
@endsection
