<?php

namespace App\Http\Controllers;

use App\Models\Comedor;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    protected function comedores(Request $r): Collection
    {
        return Comedor::visiblesPara($r->user())->where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'distrito', 'capacidad']);
    }

    protected function autorizarComedor(int|string|null $comedorId): void
    {
        Gate::authorize('gestionar-comedor', $comedorId === null ? null : (int) $comedorId);
    }

    protected function como(string $texto): string
    {
        return '%'.addcslashes($texto, '%_\\').'%';
    }
}
