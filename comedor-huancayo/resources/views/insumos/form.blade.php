@extends('layouts.app')
@php $nuevo = ! $insumo->exists; @endphp
@section('titulo', $nuevo ? 'Agregar insumo' : 'Editar insumo')
@section('contenido')
<h1>{{ $nuevo ? 'Agregar insumo' : 'Editar '.$insumo->nombre }}</h1>
<form method="post" action="{{ $nuevo ? route('insumos.store') : route('insumos.update', $insumo) }}" class="formulario">
    @csrf @unless ($nuevo) @method('put') @endunless
    @if ($nuevo)
        <x-campo nombre="comedor_id" etiqueta="Comedor" :opciones="$comedores->pluck('nombre', 'id')" required />
    @endif
    <x-campo nombre="nombre" etiqueta="Nombre" :valor="$insumo->nombre" maxlength="80" required />
    @if ($nuevo || ! $insumo->movimientos()->exists())
        <x-campo nombre="unidad" etiqueta="Unidad" :opciones="\App\Models\Insumo::UNIDADES" :valor="$insumo->unidad" required />
    @endif
    <x-campo nombre="stock_minimo" etiqueta="Stock mínimo" tipo="number" :valor="$insumo->stock_minimo" min="0" max="99999" step="0.01" required ayuda="Cuando quede menos que esto, aparecerá como «Por agotarse»." error="Escribe un número desde 0." />
    <div class="acciones"><button class="boton">Guardar</button><a class="boton boton-claro" href="{{ $nuevo ? route('insumos.index') : route('insumos.show', $insumo) }}">Cancelar</a></div>
</form>
@endsection
