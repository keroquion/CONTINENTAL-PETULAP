@extends('layouts.app')
@section('titulo', 'Demasiados intentos')
@section('contenido')
<h1>Demasiados intentos</h1>
<p>Espera un minuto antes de volver a probar.</p>
<p><a class="boton" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection
