<?php

namespace Database\Seeders;

use App\Models\Atencion;
use App\Models\Beneficiario;
use App\Models\Comedor;
use App\Models\Insumo;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DATOS DE DEMOSTRACIÓN. Personas, DNI, comedores y cantidades son inventados:
 * no corresponden a nadie ni son una estadística de Huancayo.
 * Cuentas de prueba (cambiar las claves antes de usar el sistema de verdad):
 *   admin@comedor.test       Demo2026admin
 *   encargada@comedor.test   Demo2026cocina
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);  // siempre genera los mismos datos
        $comedores = collect([
            ['Comedor Demo El Tambo', 'El Tambo', 'Jr. Demostración 101', 60],
            ['Comedor Demo Chilca', 'Chilca', 'Av. Demostración 202', 50],
            ['Comedor Demo Huancayo', 'Huancayo', 'Calle Demostración 303', 45],
        ])->map(fn ($c) => Comedor::create(['nombre' => $c[0], 'distrito' => $c[1], 'direccion' => $c[2], 'capacidad' => $c[3], 'activo' => true]));

        $admin = User::create(['name' => 'Administración Demo', 'email' => 'admin@comedor.test', 'password' => 'Demo2026admin', 'rol' => 'admin', 'activo' => true]);
        $enc = User::create(['name' => 'Encargada Demo', 'email' => 'encargada@comedor.test', 'password' => 'Demo2026cocina', 'rol' => 'encargada', 'comedor_id' => $comedores[0]->id, 'activo' => true]);

        $nombres = ['Ana', 'Luis', 'Rosa', 'Juan', 'Elena', 'Pedro', 'Julia', 'Marcos', 'Nelly', 'Óscar', 'Sonia', 'Raúl', 'Irma', 'Félix', 'Delia', 'Hugo'];
        $apellidos = ['Quispe', 'Rojas', 'Huamán', 'Poma', 'Ramos', 'Ñaupari', 'Vílchez', 'Orellana', 'Cárdenas', 'Lazo', 'Meza', 'Inga'];
        $edades = ['general' => [25, 55], 'nino' => [3, 11], 'gestante' => [20, 35], 'adulto_mayor' => [62, 85], 'discapacidad' => [18, 60]];
        $condiciones = ['general', 'general', 'general', 'nino', 'nino', 'adulto_mayor', 'adulto_mayor', 'gestante', 'discapacidad'];

        $n = 0;
        foreach ($comedores as $c) {
            for ($i = 0; $i < intdiv($c->capacidad * 7, 10); $i++) {
                $cond = $condiciones[mt_rand(0, 8)];
                Beneficiario::create([
                    'comedor_id' => $c->id, 'dni' => sprintf('0000%04d', ++$n),
                    'nombres' => $nombres[mt_rand(0, 15)], 'apellidos' => $apellidos[mt_rand(0, 11)].' '.$apellidos[mt_rand(0, 11)],
                    'fecha_nacimiento' => today()->subYears(mt_rand(...$edades[$cond]))->subDays(mt_rand(0, 364)),
                    'condicion' => $cond, 'consentimiento_en' => now()->subDays(40), 'activo' => true,
                ]);
            }
        }

        foreach (Beneficiario::all() as $b) {
            $filas = [];
            for ($d = 34; $d >= 0; $d--) {
                $dia = today()->subDays($d);
                if (($d === 0 || ! $dia->isSunday()) && mt_rand(1, 100) <= ($d === 0 ? 45 : 78)) {
                    $filas[] = ['comedor_id' => $b->comedor_id, 'beneficiario_id' => $b->id, 'user_id' => $enc->id, 'fecha' => $dia->toDateString(), 'created_at' => now(), 'updated_at' => now()];
                }
            }
            Atencion::insert($filas);
        }

        // nombre, unidad, mínimo, entra, sale
        $insumos = [['Arroz', 'kg', 40, 150, 92], ['Lenteja', 'kg', 15, 40, 31], ['Aceite vegetal', 'L', 10, 30, 14.5], ['Papa', 'kg', 60, 220, 135], ['Conserva de pescado', 'unidad', 30, 96, 58], ['Avena', 'kg', 8, 25, 20.5]];
        foreach ($comedores as $k => $c) {
            foreach ($insumos as $j => [$nom, $uni, $min, $entra, $sale]) {
                $ins = Insumo::create(['comedor_id' => $c->id, 'nombre' => $nom, 'unidad' => $uni, 'stock_minimo' => $min]);
                $sale = round($sale * (1 - $k * 0.08), 2);
                $m = fn ($tipo, $motivo, $cant, $det, $dias) => $ins->movimientos()->create(['user_id' => $admin->id, 'tipo' => $tipo, 'motivo' => $motivo, 'cantidad' => $cant, 'detalle' => $det, 'fecha' => today()->subDays($dias)]);
                $m('entrada', ['programa', 'donacion', 'compra'][($j + $k) % 3], $entra, 'Dato de demostración', 12);
                $m('salida', 'consumo', round($sale * 0.6, 2), 'Cocina', 6);
                $m('salida', 'consumo', round($sale - round($sale * 0.6, 2), 2), 'Cocina', 1);
                DB::table('insumos')->where('id', $ins->id)->update(['stock' => $entra - $sale]);
            }
        }
    }
}
