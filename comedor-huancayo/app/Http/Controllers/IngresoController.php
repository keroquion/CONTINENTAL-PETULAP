<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class IngresoController extends Controller
{
    public function create(): View
    {
        return view('auth.ingresar');
    }

    public function store(Request $r): RedirectResponse
    {
        $datos = $r->validate(['email' => 'required|email', 'password' => 'required|string']);

        // El mismo mensaje para correo, clave o cuenta desactivada: no da pistas a un atacante
        if (! Auth::attempt($datos + ['activo' => true])) {
            return back()->withErrors(['email' => 'El correo o la contraseña no son correctos.'])->onlyInput('email');
        }
        $r->session()->regenerate();  // evita la fijación de sesión

        return redirect()->intended(route('panel'));
    }

    public function destroy(Request $r): RedirectResponse
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
