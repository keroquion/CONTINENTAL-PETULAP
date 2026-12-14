<?php

namespace App\Http\Controllers;

use App\Models\Beneficiario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BeneficiarioController extends Controller
{
    public function index(Request $r): View
    {
        $buscar = trim((string) $r->query('buscar'));
        $condicion = array_key_exists((string) $r->query('condicion'), Beneficiario::CONDICIONES) ? $r->query('condicion') : '';

        return view('beneficiarios.index', [
            'buscar' => $buscar,
            'condicion' => $condicion,
            'beneficiarios' => Beneficiario::visiblesPara($r->user())->with('comedor:id,nombre')
                ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('dni', $buscar)
                    ->orWhere('apellidos', 'like', $this->como($buscar))
                    ->orWhere('nombres', 'like', $this->como($buscar))))
                ->when($condicion !== '', fn ($q) => $q->where('condicion', $condicion))
                ->orderByDesc('activo')->orderBy('apellidos')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $r): View
    {
        return view('beneficiarios.form', ['beneficiario' => new Beneficiario(['activo' => true]), 'comedores' => $this->comedores($r)]);
    }

    public function store(Request $r): RedirectResponse
    {
        Beneficiario::create($this->validar($r) + ['consentimiento_en' => now()]);

        return redirect()->route('beneficiarios.index')->with('ok', 'Persona registrada.');
    }

    public function edit(Request $r, Beneficiario $beneficiario): View
    {
        $this->autorizarComedor($beneficiario->comedor_id);

        return view('beneficiarios.form', ['beneficiario' => $beneficiario, 'comedores' => $this->comedores($r)]);
    }

    public function update(Request $r, Beneficiario $beneficiario): RedirectResponse
    {
        $this->autorizarComedor($beneficiario->comedor_id);
        $beneficiario->update($this->validar($r, $beneficiario));

        return redirect()->route('beneficiarios.index')->with('ok', 'Cambios guardados.');
    }

    /** Con raciones registradas se desactiva; sin ellas se elimina. */
    public function destroy(Beneficiario $beneficiario): RedirectResponse
    {
        $this->autorizarComedor($beneficiario->comedor_id);
        if ($beneficiario->atenciones()->exists()) {
            $beneficiario->update(['activo' => false]);

            return back()->with('ok', 'La persona tiene raciones registradas, así que se desactivó sin borrar su historial.');
        }
        $beneficiario->delete();

        return back()->with('ok', 'Registro eliminado.');
    }

    private function validar(Request $r, ?Beneficiario $b = null): array
    {
        $datos = $r->validate([
            'comedor_id' => ['required', Rule::exists('comedores', 'id')],
            'dni' => ['required', 'digits:8', Rule::unique('beneficiarios')->ignore($b)],
            'nombres' => 'required|string|max:80',
            'apellidos' => 'required|string|max:80',
            'fecha_nacimiento' => 'required|date|before_or_equal:today|after:1900-01-01',
            'condicion' => ['required', Rule::in(array_keys(Beneficiario::CONDICIONES))],
            'consentimiento' => $b ? 'nullable' : 'accepted',
        ], ['dni.unique' => 'Ese DNI ya está registrado en un comedor.']);
        $this->autorizarComedor($datos['comedor_id']);
        unset($datos['consentimiento']);

        return $datos + ['activo' => $r->boolean('activo')];
    }
}
