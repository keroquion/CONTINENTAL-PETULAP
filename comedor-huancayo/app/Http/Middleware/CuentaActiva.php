<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Si desactivan la cuenta, la sesión abierta deja de servir en la siguiente página. */
class CuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->activo) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Tu cuenta está desactivada. Habla con la administración.']);
        }

        return $next($request);
    }
}
