@extends('layouts.app')
@section('titulo', 'No encontramos esa página')
@section('contenido')
<h1>No encontramos esa página</h1>
<p>Puede que el registro se haya eliminado o que la dirección esté mal escrita.</p>
<p><a class="boton" href="{{ url('/') }}">Ir al inicio</a></p>
@endsection
