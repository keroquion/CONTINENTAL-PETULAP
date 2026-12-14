@extends('layouts.app')
@section('titulo', 'No tienes permiso')
@section('contenido')
<h1>No tienes permiso</h1>
<p>Esta página o este registro no corresponde a tu cuenta.</p>
<p><a class="boton" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection
