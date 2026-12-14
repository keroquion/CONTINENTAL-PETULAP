<?php

namespace App\Http\Controllers;

use App\Models\Comedor;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    /** Comedores que la persona puede elegir en los formularios. */
    protected function comedores(Request $r): Collection
    {
        return Comedor::visiblesPara($r->user())->where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'distrito', 'capacidad']);
    }

    /** Corta con 403 si el comedor no es el de la persona. */
    protected function autorizarComedor(int|string|null $comedorId): void
    {
        Gate::authorize('gestionar-comedor', $comedorId === null ? null : (int) $comedorId);
    }

    /** Escapa % y _ para que la búsqueda sea literal. */
    protected function como(string $texto): string
    {
        return '%'.addcslashes($texto, '%_\\').'%';
    }
}
