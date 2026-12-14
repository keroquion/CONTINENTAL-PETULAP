@extends('layouts.app')
@php $nuevo = ! $beneficiario->exists; @endphp
@section('titulo', $nuevo ? 'Registrar persona' : 'Editar persona')
@section('contenido')
<h1>{{ $nuevo ? 'Registrar persona' : 'Editar persona' }}</h1>
<form method="post" action="{{ $nuevo ? route('beneficiarios.store') : route('beneficiarios.update', $beneficiario) }}" class="formulario">
    @csrf @unless ($nuevo) @method('put') @endunless
    <x-campo nombre="comedor_id" etiqueta="Comedor" :opciones="$comedores->pluck('nombre', 'id')" :valor="$beneficiario->comedor_id" required />
    <x-campo nombre="dni" etiqueta="DNI" :valor="$beneficiario->dni" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" required autocomplete="off" error="El DNI tiene 8 números." />
    <x-campo nombre="nombres" etiqueta="Nombres" :valor="$beneficiario->nombres" maxlength="80" required autocomplete="off" />
    <x-campo nombre="apellidos" etiqueta="Apellidos" :valor="$beneficiario->apellidos" maxlength="80" required autocomplete="off" />
    <x-campo nombre="fecha_nacimiento" etiqueta="Fecha de nacimiento" tipo="date" :valor="$beneficiario->fecha_nacimiento?->toDateString()" max="{{ today()->toDateString() }}" required error="Elige una fecha que no sea futura." />
    <x-campo nombre="condicion" etiqueta="Condición" :opciones="\App\Models\Beneficiario::CONDICIONES" :valor="$beneficiario->condicion" required />
    @if ($nuevo)
        <div class="campo campo-marca">
            <input type="checkbox" id="consentimiento" name="consentimiento" value="1" required @checked(old('consentimiento'))>
            <label for="consentimiento">La persona (o su apoderado, si es menor de edad) acepta que se usen estos datos solo para entregar las raciones.</label>
            @error('consentimiento') <div class="error error-visible"><strong>Error:</strong> {{ $message }}</div> @enderror
        </div>
        <input type="hidden" name="activo" value="1">
    @else
        <p class="ayuda">Aceptó el uso de sus datos el {{ $beneficiario->consentimiento_en->format('d/m/Y') }}.</p>
        <div class="campo campo-marca"><input type="checkbox" id="activo" name="activo" value="1" @checked(old('activo', $beneficiario->activo))><label for="activo">Registro activo</label></div>
    @endif
    <div class="acciones"><button class="boton">Guardar</button><a class="boton boton-claro" href="{{ route('beneficiarios.index') }}">Cancelar</a></div>
</form>
@endsection
