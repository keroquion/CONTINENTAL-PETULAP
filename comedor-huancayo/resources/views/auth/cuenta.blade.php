@extends('layouts.app')
@section('titulo', 'Mi cuenta')
@section('contenido')
<h1>Mi cuenta</h1>
<dl class="datos">
    <div><dt>Nombre</dt><dd>{{ auth()->user()->name }}</dd></div>
    <div><dt>Correo</dt><dd>{{ auth()->user()->email }}</dd></div>
    <div><dt>Rol</dt><dd>{{ \App\Models\User::ROLES[auth()->user()->rol] }}</dd></div>
    <div><dt>Comedor</dt><dd>{{ auth()->user()->comedor?->nombre ?? 'Todos' }}</dd></div>
</dl>
<h2>Cambiar contraseña</h2>
<form method="post" action="{{ route('cuenta.update') }}" class="formulario">
    @csrf @method('put')
    <x-campo nombre="actual" etiqueta="Contraseña actual" tipo="password" autocomplete="current-password" required />
    <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" autocomplete="new-password" required minlength="8" ayuda="Mínimo 8 caracteres, con letras y números." error="Usa al menos 8 caracteres." />
    <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña nueva" tipo="password" autocomplete="new-password" required minlength="8" error="Usa al menos 8 caracteres." />
    <button class="boton">Cambiar contraseña</button>
</form>
@endsection
