<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('icono.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<a class="saltar" href="#contenido">Ir al contenido</a>
@auth
<header class="cabecera">
    <div class="cabecera-fila">
        <a class="marca" href="{{ route('panel') }}"><img src="{{ asset('icono.svg') }}" alt="" width="28" height="28">Comedor Huancayo</a>
        <nav class="menu" aria-label="Principal">
            <button class="menu-boton" type="button" popovertarget="menu-lista" aria-controls="menu-lista">Menú</button>
            <ul id="menu-lista" class="menu-lista" popover="auto">
                @foreach ([['panel', 'Inicio', 'panel'], ['atenciones.index', 'Raciones', 'atenciones.*'], ['beneficiarios.index', 'Beneficiarios', 'beneficiarios.*'], ['insumos.index', 'Insumos', 'insumos.*'], ['reportes.index', 'Reportes', 'reportes.*'], ['comedores.index', 'Comedores', 'comedores.*']] as [$ruta, $texto, $patron])
                    <li><a href="{{ route($ruta) }}" @if (request()->routeIs($patron)) aria-current="page" @endif>{{ $texto }}</a></li>
                @endforeach
                @can('administrar')
                    <li><a href="{{ route('usuarios.index') }}" @if (request()->routeIs('usuarios.*')) aria-current="page" @endif>Usuarios</a></li>
                @endcan
                <li class="menu-cuenta"><a href="{{ route('cuenta.edit') }}" @if (request()->routeIs('cuenta.*')) aria-current="page" @endif>Mi cuenta</a></li>
                <li>
                    <form method="post" action="{{ route('salir') }}">@csrf<button type="submit" class="enlace">Salir</button></form>
                </li>
            </ul>
        </nav>
    </div>
</header>
@endauth
<main id="contenido" class="contenido @guest contenido-ingreso @endguest">
    @if (session('ok'))
        <p class="aviso aviso-ok" role="status">{{ session('ok') }}</p>
    @endif
    @error('insumo') <p class="aviso aviso-error" role="alert">{{ $message }}</p> @enderror
    @yield('contenido')
</main>
@auth
<dialog id="confirmar" class="dialogo" aria-labelledby="confirmar-titulo">
    <h2 id="confirmar-titulo"></h2>
    <p id="confirmar-texto"></p>
    <form method="dialog" class="acciones">
        <button value="" class="boton boton-claro" autofocus>Cancelar</button>
        <button value="si" class="boton boton-peligro" id="confirmar-si"></button>
    </form>
</dialog>
@endauth
</body>
</html>
