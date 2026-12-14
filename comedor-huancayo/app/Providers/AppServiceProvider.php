<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Permisos por rol (RBAC)
        Gate::define('administrar', fn (User $u) => $u->esAdmin());
        Gate::define('gestionar-comedor', fn (User $u, ?int $comedorId) => $u->esAdmin() || ($comedorId !== null && $u->comedor_id === $comedorId));

        // Máximo 5 intentos de ingreso por minuto para cada correo e IP
        RateLimiter::for('ingreso', fn (Request $r) => Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()));

        Paginator::defaultView('layouts.paginacion');
    }
}
