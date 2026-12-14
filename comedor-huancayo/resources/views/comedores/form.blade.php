@extends('layouts.app')
@php $nuevo = ! $comedor->exists; @endphp
@section('titulo', $nuevo ? 'Registrar comedor' : 'Editar comedor')
@section('contenido')
<h1>{{ $nuevo ? 'Registrar comedor' : 'Editar comedor' }}</h1>
<form method="post" action="{{ $nuevo ? route('comedores.store') : route('comedores.update', $comedor) }}" class="formulario">
    @csrf @unless ($nuevo) @method('put') @endunless
    <x-campo nombre="nombre" etiqueta="Nombre" :valor="$comedor->nombre" maxlength="120" required />
    <x-campo nombre="distrito" etiqueta="Distrito" :valor="$comedor->distrito" maxlength="60" required />
    <x-campo nombre="direccion" etiqueta="Dirección" :valor="$comedor->direccion" maxlength="160" required />
    <x-campo nombre="telefono" etiqueta="Teléfono (opcional)" tipo="tel" :valor="$comedor->telefono" pattern="[0-9 ]{6,15}" error="Usa solo números, entre 6 y 15." />
    <x-campo nombre="capacidad" etiqueta="Raciones que puede servir por día" tipo="number" :valor="$comedor->capacidad" min="1" max="5000" required error="Escribe un número entre 1 y 5000." />
    <div class="campo campo-marca"><input type="checkbox" id="activo" name="activo" value="1" @checked(old('activo', $comedor->activo))><label for="activo">Comedor activo</label></div>
    <div class="acciones"><button class="boton">Guardar</button><a class="boton boton-claro" href="{{ route('comedores.index') }}">Cancelar</a></div>
</form>
@endsection
