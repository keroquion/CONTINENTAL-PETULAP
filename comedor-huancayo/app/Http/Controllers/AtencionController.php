<?php

namespace App\Http\Controllers;

use App\Models\Atencion;
use App\Models\Beneficiario;
use App\Models\Comedor;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AtencionController extends Controller
{
    public function index(Request $r): View
    {
        $r->validate(['fecha' => 'nullable|date_format:Y-m-d|before_or_equal:today']);
        $fecha = Carbon::parse($r->query('fecha') ?: today());
        $consulta = Atencion::visiblesPara($r->user())->whereDate('fecha', $fecha);

        return view('atenciones.index', [
            'fecha' => $fecha,
            'total' => (clone $consulta)->count(),
            'capacidad' => (int) $this->comedores($r)->sum('capacidad'),
            'atenciones' => $consulta->with(['beneficiario', 'comedor:id,nombre', 'usuario:id,name'])->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    }

    /** Registra la ración de hoy con el DNI de la persona. */
    public function store(Request $r): RedirectResponse
    {
        $dni = $r->validate(['dni' => 'required|digits:8'])['dni'];
        $persona = Beneficiario::visiblesPara($r->user())->where('dni', $dni)->first();

        if (! $persona) {
            throw ValidationException::withMessages(['dni' => 'Ese DNI no está registrado en tu comedor.']);
        }
        if (! $persona->activo) {
            throw ValidationException::withMessages(['dni' => "{$persona->nombre_completo} está con registro inactivo."]);
        }
        $servidas = Atencion::where('comedor_id', $persona->comedor_id)->whereDate('fecha', today())->count();
        if ($servidas >= Comedor::whereKey($persona->comedor_id)->value('capacidad')) {
            throw ValidationException::withMessages(['dni' => 'Ya se sirvieron todas las raciones de hoy en ese comedor.']);
        }

        try {
            Atencion::create([
                'comedor_id' => $persona->comedor_id,
                'beneficiario_id' => $persona->id,
                'user_id' => $r->user()->id,
                'fecha' => today()->toDateString(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['dni' => "{$persona->nombre_completo} ya recibió su ración hoy."]);
        }

        return redirect()->route('atenciones.index')->with('ok', "Ración registrada: {$persona->nombre_completo}.");
    }

    /** Solo se corrige lo de hoy; los días pasados quedan cerrados, salvo para administración. */
    public function destroy(Request $r, Atencion $atencion): RedirectResponse
    {
        $this->autorizarComedor($atencion->comedor_id);
        abort_unless($atencion->fecha->isToday() || $r->user()->esAdmin(), 403, 'Los días anteriores ya están cerrados.');
        $atencion->delete();

        return back()->with('ok', 'Ración anulada.');
    }
}
