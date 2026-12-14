@extends('layouts.app')
@section('titulo', 'Algo falló de nuestro lado')
@section('contenido')
<h1>Algo falló de nuestro lado</h1>
<p>Inténtalo en unos minutos. Si sigue igual, avisa a la administración.</p>
<p><a class="boton" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection
