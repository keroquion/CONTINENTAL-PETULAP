@extends('layouts.app')
@section('titulo', 'Ingresar')
@section('contenido')
<div class="ingreso">
    <img src="{{ asset('icono.svg') }}" alt="" width="48" height="48">
    <h1>Comedor Huancayo</h1>
    <p>Registro de raciones, beneficiarios y alimentos de los comedores populares.</p>
    <form method="post" action="{{ route('login') }}">
        @csrf
        <x-campo nombre="email" etiqueta="Correo" tipo="email" autocomplete="username" required error="Escribe un correo como nombre@correo.com." />
        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="current-password" required error="Escribe tu contraseña." />
        <button class="boton boton-ancho">Ingresar</button>
    </form>
</div>
@endsection
