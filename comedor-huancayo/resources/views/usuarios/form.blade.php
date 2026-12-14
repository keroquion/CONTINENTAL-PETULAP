@extends('layouts.app')
@php $nuevo = ! $usuario->exists; @endphp
@section('titulo', $nuevo ? 'Crear cuenta' : 'Editar cuenta')
@section('contenido')
<h1>{{ $nuevo ? 'Crear cuenta' : 'Editar cuenta' }}</h1>
<form method="post" action="{{ $nuevo ? route('usuarios.store') : route('usuarios.update', $usuario) }}" class="formulario">
    @csrf @unless ($nuevo) @method('put') @endunless
    <x-campo nombre="name" etiqueta="Nombre" :valor="$usuario->name" maxlength="120" required autocomplete="off" />
    <x-campo nombre="email" etiqueta="Correo" tipo="email" :valor="$usuario->email" maxlength="120" required autocomplete="off" error="Escribe un correo como nombre@correo.com." />
    <x-campo nombre="rol" etiqueta="Rol" :opciones="\App\Models\User::ROLES" :valor="$usuario->rol" required />
    <x-campo nombre="comedor_id" etiqueta="Comedor" :opciones="$comedores->pluck('nombre', 'id')" :valor="$usuario->comedor_id" ayuda="Obligatorio para una encargada. Administración ve todos."><option value="">Sin comedor</option></x-campo>
    <x-campo nombre="password" etiqueta="{{ $nuevo ? 'Contraseña inicial' : 'Contraseña nueva (opcional)' }}" tipo="password" autocomplete="new-password" minlength="8" :required="$nuevo" ayuda="Mínimo 8 caracteres, con letras y números." error="Usa al menos 8 caracteres." />
    <div class="campo campo-marca"><input type="checkbox" id="activo" name="activo" value="1" @checked(old('activo', $usuario->activo))><label for="activo">Cuenta activa</label></div>
    <div class="acciones"><button class="boton">Guardar</button><a class="boton boton-claro" href="{{ route('usuarios.index') }}">Cancelar</a></div>
</form>
@endsection
