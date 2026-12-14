<?php

namespace App\Http\Controllers;

use App\Models\Insumo;
use App\Models\Movimiento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InsumoController extends Controller
{
    public function index(Request $r): View
    {
        $buscar = trim((string) $r->query('buscar'));

        return view('insumos.index', [
            'buscar' => $buscar,
            'insumos' => Insumo::visiblesPara($r->user())->with('comedor:id,nombre')
                ->when($buscar !== '', fn ($q) => $q->where('nombre', 'like', $this->como($buscar)))
                ->orderByRaw('stock < stock_minimo desc')->orderBy('nombre')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $r): View
    {
        return view('insumos.form', ['insumo' => new Insumo, 'comedores' => $this->comedores($r)]);
    }

    public function store(Request $r): RedirectResponse
    {
        $insumo = Insumo::create($this->validar($r));

        return redirect()->route('insumos.show', $insumo)->with('ok', 'Insumo creado. Registra su primera entrada.');
    }

    public function show(Insumo $insumo): View
    {
        $this->autorizarComedor($insumo->comedor_id);

        return view('insumos.show', [
            'insumo' => $insumo->load('comedor:id,nombre'),
            'movimientos' => $insumo->movimientos()->with('usuario:id,name')->orderByDesc('fecha')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function edit(Request $r, Insumo $insumo): View
    {
        $this->autorizarComedor($insumo->comedor_id);

        return view('insumos.form', ['insumo' => $insumo, 'comedores' => $this->comedores($r)]);
    }

    public function update(Request $r, Insumo $insumo): RedirectResponse
    {
        $this->autorizarComedor($insumo->comedor_id);
        $insumo->update($this->validar($r, $insumo));

        return redirect()->route('insumos.show', $insumo)->with('ok', 'Cambios guardados.');
    }

    public function destroy(Insumo $insumo): RedirectResponse
    {
        $this->autorizarComedor($insumo->comedor_id);
        if ($insumo->movimientos()->exists()) {
            return back()->withErrors(['insumo' => 'No se puede eliminar: tiene movimientos registrados.']);
        }
        $insumo->delete();

        return redirect()->route('insumos.index')->with('ok', 'Insumo eliminado.');
    }

    /** Registra una entrada o salida y actualiza el stock en la misma transacción. */
    public function mover(Request $r, Insumo $insumo): RedirectResponse
    {
        $this->autorizarComedor($insumo->comedor_id);
        $datos = $r->validate([
            'motivo' => ['required', Rule::in(array_keys(Movimiento::ENTRADAS + Movimiento::SALIDAS))],
            'cantidad' => 'required|decimal:0,2|gt:0|max:99999',
            'detalle' => 'nullable|string|max:160',
            'fecha' => 'required|date|before_or_equal:today',
        ]);
        $tipo = isset(Movimiento::ENTRADAS[$datos['motivo']]) ? 'entrada' : 'salida';

        DB::transaction(function () use ($r, $insumo, $datos, $tipo) {
            // lockForUpdate: dos personas no pueden gastar el mismo stock a la vez
            $fila = Insumo::lockForUpdate()->findOrFail($insumo->id);
            $nuevo = round((float) $fila->stock + ($tipo === 'entrada' ? 1 : -1) * (float) $datos['cantidad'], 2);
            if ($nuevo < 0) {
                throw ValidationException::withMessages(['cantidad' => "Solo quedan {$fila->stock} {$fila->unidad}."]);
            }
            $fila->movimientos()->create($datos + ['tipo' => $tipo, 'user_id' => $r->user()->id]);
            $fila->stock = $nuevo;
            $fila->save();
        });

        return back()->with('ok', $tipo === 'entrada' ? 'Entrada registrada.' : 'Salida registrada.');
    }

    private function validar(Request $r, ?Insumo $insumo = null): array
    {
        $comedor = $insumo?->comedor_id ?? $r->input('comedor_id');
        $datos = $r->validate([
            'comedor_id' => [$insumo ? 'exclude' : 'required', Rule::exists('comedores', 'id')],
            'nombre' => ['required', 'string', 'max:80', Rule::unique('insumos')->where('comedor_id', $comedor)->ignore($insumo)],
            // La unidad no se cambia cuando ya hay movimientos: 10 kg no son 10 L
            'unidad' => [$insumo?->movimientos()->exists() ? 'exclude' : 'required', Rule::in(array_keys(Insumo::UNIDADES))],
            'stock_minimo' => 'required|decimal:0,2|min:0|max:99999',
        ]);
        $this->autorizarComedor($comedor);

        return $datos;
    }
}
