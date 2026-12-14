<?php

namespace App\Http\Controllers;

use App\Models\Atencion;
use App\Models\Beneficiario;
use App\Models\Insumo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __invoke(Request $r): View
    {
        $u = $r->user();
        $desde = today()->subDays(13);
        $porDia = Atencion::visiblesPara($u)->whereDate('fecha', '>=', $desde)
            ->toBase()->selectRaw('fecha, count(*) as n')->groupBy('fecha')->pluck('n', 'fecha')
            ->mapWithKeys(fn ($n, $f) => [substr($f, 0, 10) => (int) $n]);
        $dias = collect(range(0, 13))->map(fn ($i) => $desde->copy()->addDays($i))
            ->map(fn ($d) => ['fecha' => $d, 'n' => $porDia[$d->toDateString()] ?? 0]);

        return view('panel', [
            'dias' => $dias,
            'hoy' => $dias->last()['n'],
            'capacidad' => (int) $this->comedores($r)->sum('capacidad'),
            'activos' => Beneficiario::visiblesPara($u)->where('activo', true)->count(),
            'bajos' => Insumo::visiblesPara($u)->with('comedor:id,nombre')->whereColumn('stock', '<', 'stock_minimo')->orderBy('nombre')->get(),
        ]);
    }
}
