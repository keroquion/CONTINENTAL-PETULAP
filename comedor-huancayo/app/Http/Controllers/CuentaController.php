<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CuentaController extends Controller
{
    public function edit(): View
    {
        return view('auth.cuenta');
    }

    public function update(Request $r): RedirectResponse
    {
        $r->validate([
            'actual' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $r->user()->update(['password' => $r->input('password')]);
        $r->session()->regenerate();

        return back()->with('ok', 'Tu contraseña se cambió.');
    }
}
