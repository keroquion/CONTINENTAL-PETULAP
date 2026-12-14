<?php

namespace App\Http\Controllers;

use App\Models\Atencion;
use App\Models\Beneficiario;
use App\Models\Movimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function index(Request $r): View
    {
        [$mes, $ini, $fin] = $this->mes($r);
        $u = $r->user();

        return view('reportes.index', [
            'mes' => $mes,
            'filas' => $this->porComedor($r, $ini, $fin),
            'condiciones' => Atencion::visiblesPara($u)->whereBetween('atenciones.fecha', [$ini, $fin])
                ->join('beneficiarios', 'beneficiarios.id', '=', 'atenciones.beneficiario_id')
                ->toBase()->selectRaw('beneficiarios.condicion, count(*) as raciones, count(distinct beneficiarios.id) as personas')
                ->groupBy('beneficiarios.condicion')->orderByDesc('raciones')->get(),
            'motivos' => Movimiento::whereHas('insumo', fn ($q) => $q->visiblesPara($u))->whereBetween('fecha', [$ini, $fin])
                ->join('insumos', 'insumos.id', '=', 'movimientos.insumo_id')
                ->toBase()->selectRaw('motivo, unidad, sum(cantidad) as total')->groupBy('motivo', 'unidad')->orderBy('motivo')->get(),
            'textos' => Beneficiario::CONDICIONES,
        ]);
    }

    /** Archivo CSV para Excel, solo con totales: no lleva nombres ni DNI. */
    public function descargar(Request $r): StreamedResponse
    {
        [$mes, $ini, $fin] = $this->mes($r);
        $filas = $this->porComedor($r, $ini, $fin);

        return response()->streamDownload(function () use ($filas) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");  // para que Excel lea bien las tildes
            fputcsv($f, ['Comedor', 'Distrito', 'Raciones', 'Personas atendidas', 'Días de atención', 'Promedio por día'], ';', '"', '');
            foreach ($filas as $x) {
                // Un texto que empieza con = + - @ podría ejecutarse como fórmula en Excel
                $txt = fn ($t) => preg_match('/^[=+\-@]/', $t) ? "'".$t : $t;
                fputcsv($f, [$txt($x->nombre), $txt($x->distrito), $x->raciones, $x->personas, $x->dias, number_format($x->raciones / $x->dias, 1)], ';', '"', '');
            }
            fclose($f);
        }, "reporte-{$mes->format('Y-m')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function mes(Request $r): array
    {
        $r->validate(['mes' => 'nullable|date_format:Y-m']);
        $mes = Carbon::parse(($r->query('mes') ?: today()->format('Y-m')).'-01');

        return [$mes, $mes->toDateString(), $mes->copy()->endOfMonth()->toDateString()];
    }

    private function porComedor(Request $r, string $ini, string $fin): Collection
    {
        return Atencion::visiblesPara($r->user())->whereBetween('fecha', [$ini, $fin])
            ->join('comedores', 'comedores.id', '=', 'atenciones.comedor_id')
            ->toBase()->selectRaw('comedores.nombre, comedores.distrito, count(*) as raciones, count(distinct beneficiario_id) as personas, count(distinct fecha) as dias')
            ->groupBy('comedores.id', 'comedores.nombre', 'comedores.distrito')->orderByDesc('raciones')->get();
    }
}
