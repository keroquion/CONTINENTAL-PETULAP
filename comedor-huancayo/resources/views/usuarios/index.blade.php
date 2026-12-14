@extends('layouts.app')
@section('titulo', 'Usuarios')
@section('contenido')
<div class="titulo"><h1>Usuarios</h1><a class="boton" href="{{ route('usuarios.create') }}">Crear cuenta</a></div>
<div class="tabla" tabindex="0" role="region" aria-label="Lista de usuarios">
    <table>
        <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Comedor</th><th>Estado</th><th><span class="oculto">Acciones</span></th></tr></thead>
        <tbody>
        @foreach ($usuarios as $u)
            <tr>
                <th scope="row">{{ $u->name }}</th>
                <td data-l="Correo">{{ $u->email }}</td>
                <td data-l="Rol">{{ \App\Models\User::ROLES[$u->rol] }}</td>
                <td data-l="Comedor">{{ $u->comedor?->nombre ?? 'Todos' }}</td>
                <td data-l="Estado">{{ $u->activo ? 'Activa' : 'Desactivada' }}</td>
                <td class="celda-accion">
                    <a href="{{ route('usuarios.edit', $u) }}">Editar</a>
                    @if ($u->activo && ! $u->is(auth()->user()))
                    <form method="post" action="{{ route('usuarios.destroy', $u) }}" data-confirmar="¿Desactivar esta cuenta?" data-texto="{{ $u->name }} ya no podrá ingresar. Sus registros se conservan." data-si="Desactivar">@csrf @method('delete')<button class="enlace enlace-peligro">Desactivar</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
{{ $usuarios->links() }}
@endsection
