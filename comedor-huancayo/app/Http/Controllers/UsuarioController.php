<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', ['usuarios' => User::with('comedor:id,nombre')->orderBy('name')->paginate(15)]);
    }

    public function create(Request $r): View
    {
        return view('usuarios.form', ['usuario' => new User(['activo' => true, 'rol' => 'encargada']), 'comedores' => $this->comedores($r)]);
    }

    public function store(Request $r): RedirectResponse
    {
        User::create($this->validar($r));

        return redirect()->route('usuarios.index')->with('ok', 'Cuenta creada.');
    }

    public function edit(Request $r, User $usuario): View
    {
        return view('usuarios.form', ['usuario' => $usuario, 'comedores' => $this->comedores($r)]);
    }

    public function update(Request $r, User $usuario): RedirectResponse
    {
        $datos = $this->validar($r, $usuario);
        if ($usuario->is($r->user()) && ($datos['rol'] !== 'admin' || ! $datos['activo'])) {
            return back()->withInput()->withErrors(['rol' => 'No puedes quitarte tu propio acceso de administración.']);
        }
        $usuario->update($datos);

        return redirect()->route('usuarios.index')->with('ok', 'Cambios guardados.');
    }

    /** Las cuentas se desactivan: sus registros deben seguir mostrando quién los hizo. */
    public function destroy(Request $r, User $usuario): RedirectResponse
    {
        abort_if($usuario->is($r->user()), 422, 'No puedes desactivar tu propia cuenta.');
        $usuario->update(['activo' => false]);

        return back()->with('ok', 'Cuenta desactivada.');
    }

    private function validar(Request $r, ?User $usuario = null): array
    {
        $datos = $r->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:120', Rule::unique('users')->ignore($usuario)],
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'comedor_id' => ['nullable', 'required_if:rol,encargada', Rule::exists('comedores', 'id')],
            'password' => [$usuario ? 'nullable' : 'required', Password::min(8)->letters()->numbers()],
        ]);
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        if ($datos['rol'] === 'admin') {
            $datos['comedor_id'] = null;
        }

        return $datos + ['activo' => $r->boolean('activo')];
    }
}
