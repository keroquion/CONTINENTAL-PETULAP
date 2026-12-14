@extends('layouts.app')
@section('titulo', 'La página venció')
@section('contenido')
<h1>La página venció</h1>
<p>Vuelve atrás, actualiza la página e inténtalo otra vez.</p>
<p><a class="boton" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection
