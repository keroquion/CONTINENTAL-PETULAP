<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CabecerasSeguras
{
    public function handle(Request $request, Closure $next): Response
    {
        $r = $next($request);
        // Solo se ejecuta código propio: si alguien lograra inyectar un <script>, el navegador no lo corre (XSS)
        $r->headers->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
        $r->headers->set('X-Frame-Options', 'DENY');
        $r->headers->set('X-Content-Type-Options', 'nosniff');
        $r->headers->set('Referrer-Policy', 'same-origin');
        if ($request->user()) {
            $r->headers->set('Cache-Control', 'no-store, private');  // datos personales: no quedan guardados en una PC compartida
        }

        return $r;
    }
}
