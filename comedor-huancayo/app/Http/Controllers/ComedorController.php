<?php

namespace App\Http\Controllers;

use App\Models\Comedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComedorController extends Controller
{
    public function index(Request $r): View
    {
        $buscar = trim((string) $r->query('buscar'));

        return view('comedores.index', [
            'buscar' => $buscar,
            'comedores' => Comedor::visiblesPara($r->user())
                ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('nombre', 'like', $this->como($buscar))->orWhere('distrito', 'like', $this->como($buscar))))
                ->withCount(['beneficiarios' => fn ($q) => $q->where('activo', true)])
                ->orderBy('distrito')->orderBy('nombre')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('comedores.form', ['comedor' => new Comedor(['activo' => true])]);
    }

    public function store(Request $r): RedirectResponse
    {
        Comedor::create($this->validar($r));

        return redirect()->route('comedores.index')->with('ok', 'Comedor registrado.');
    }

    public function edit(Comedor $comedor): View
    {
        return view('comedores.form', compact('comedor'));
    }

    public function update(Request $r, Comedor $comedor): RedirectResponse
    {
        $comedor->update($this->validar($r, $comedor));

        return redirect()->route('comedores.index')->with('ok', 'Cambios guardados.');
    }

    /** Con historia se desactiva; sin historia se elimina. */
    public function destroy(Comedor $comedor): RedirectResponse
    {
        if ($comedor->beneficiarios()->exists() || $comedor->insumos()->exists() || $comedor->usuarios()->exists()) {
            $comedor->update(['activo' => false]);

            return back()->with('ok', 'El comedor tiene registros, así que se desactivó sin borrar su historial.');
        }
        $comedor->delete();

        return back()->with('ok', 'Comedor eliminado.');
    }

    private function validar(Request $r, ?Comedor $comedor = null): array
    {
        return $r->validate([
            'nombre' => ['required', 'string', 'max:120', Rule::unique('comedores')->ignore($comedor)],
            'distrito' => 'required|string|max:60',
            'direccion' => 'required|string|max:160',
            'telefono' => ['nullable', 'regex:/^[0-9 ]{6,15}$/'],
            'capacidad' => 'required|integer|min:1|max:5000',
        ]) + ['activo' => $r->boolean('activo')];
    }
}
