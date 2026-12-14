<?php

namespace Tests\Feature;

use App\Models\Atencion;
use App\Models\Beneficiario;
use App\Models\Comedor;
use App\Models\Insumo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComedorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $enc;

    private Comedor $a;

    private Comedor $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Comedor::create(['nombre' => 'A', 'distrito' => 'El Tambo', 'direccion' => 'x', 'capacidad' => 2, 'activo' => true]);
        $this->b = Comedor::create(['nombre' => 'B', 'distrito' => 'Chilca', 'direccion' => 'y', 'capacidad' => 9, 'activo' => true]);
        $this->admin = User::create(['name' => 'Adm', 'email' => 'adm@x.test', 'password' => 'Clave12345', 'rol' => 'admin', 'activo' => true]);
        $this->enc = User::create(['name' => 'Enc', 'email' => 'enc@x.test', 'password' => 'Clave12345', 'rol' => 'encargada', 'comedor_id' => $this->a->id, 'activo' => true]);
    }

    private function persona(string $dni, ?Comedor $c = null, bool $activo = true): Beneficiario
    {
        return Beneficiario::create(['comedor_id' => ($c ?? $this->a)->id, 'dni' => $dni, 'nombres' => 'N', 'apellidos' => 'P'.$dni, 'fecha_nacimiento' => '1990-01-01', 'condicion' => 'general', 'consentimiento_en' => now(), 'activo' => $activo]);
    }

    private function insumo(?Comedor $c = null): Insumo
    {
        return Insumo::create(['comedor_id' => ($c ?? $this->a)->id, 'nombre' => 'Arroz', 'unidad' => 'kg', 'stock_minimo' => 5]);
    }

    private function datos(array $x = []): array
    {
        return $x + ['comedor_id' => $this->a->id, 'dni' => '12345678', 'nombres' => 'Ana', 'apellidos' => 'Quispe', 'fecha_nacimiento' => '1980-05-02', 'condicion' => 'general', 'consentimiento' => '1', 'activo' => '1'];
    }

    // ---------- Ingreso ----------
    public function test_sin_ingresar_no_se_ve_nada(): void
    {
        foreach (['/', '/beneficiarios', '/insumos', '/atenciones', '/reportes', '/usuarios', '/comedores'] as $u) {
            $this->get($u)->assertRedirect('/ingresar');
        }
    }

    public function test_ingreso_correcto_e_incorrecto(): void
    {
        $this->post('/ingresar', ['email' => 'enc@x.test', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/ingresar', ['email' => 'enc@x.test', 'password' => 'Clave12345'])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->enc);
    }

    public function test_bloquea_despues_de_cinco_intentos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/ingresar', ['email' => 'enc@x.test', 'password' => 'mala']);
        }
        $this->post('/ingresar', ['email' => 'enc@x.test', 'password' => 'Clave12345'])->assertStatus(429);
    }

    public function test_cuenta_desactivada_pierde_la_sesion(): void
    {
        $this->actingAs($this->enc)->get('/')->assertOk();
        $this->enc->update(['activo' => false]);
        $this->get('/')->assertRedirect('/ingresar');
    }

    public function test_la_clave_se_guarda_cifrada(): void
    {
        $this->assertStringStartsWith('$2y$', $this->enc->fresh()->password);
    }

    // ---------- Permisos ----------
    public function test_encargada_no_administra(): void
    {
        $this->actingAs($this->enc);
        $this->get('/usuarios')->assertForbidden();
        $this->get('/comedores/create')->assertForbidden();
        $this->delete('/comedores/'.$this->b->id)->assertForbidden();
    }

    public function test_encargada_no_toca_otro_comedor(): void
    {
        $p = $this->persona('11111111', $this->b);
        $i = $this->insumo($this->b);
        $this->actingAs($this->enc);
        $this->get('/beneficiarios')->assertDontSee('P11111111');
        $this->get("/beneficiarios/{$p->id}/edit")->assertForbidden();
        $this->put("/beneficiarios/{$p->id}", $this->datos(['comedor_id' => $this->b->id]))->assertForbidden();
        $this->delete("/beneficiarios/{$p->id}")->assertForbidden();
        $this->get("/insumos/{$i->id}")->assertForbidden();
        $this->post("/insumos/{$i->id}/movimientos", ['motivo' => 'compra', 'cantidad' => 1, 'fecha' => today()->toDateString()])->assertForbidden();
        $this->post('/beneficiarios', $this->datos(['comedor_id' => $this->b->id]))->assertForbidden();
        $this->post('/insumos', ['comedor_id' => $this->b->id, 'nombre' => 'X', 'unidad' => 'kg', 'stock_minimo' => 1])->assertForbidden();
        $this->post('/atenciones', ['dni' => '11111111'])->assertSessionHasErrors('dni');
        $this->assertDatabaseCount('atenciones', 0);
    }

    // ---------- CRUD ----------
    public function test_crud_de_beneficiarios(): void
    {
        $this->actingAs($this->enc);
        $this->post('/beneficiarios', $this->datos(['consentimiento' => null]))->assertSessionHasErrors('consentimiento');
        $this->post('/beneficiarios', $this->datos(['dni' => '123']))->assertSessionHasErrors('dni');
        $this->post('/beneficiarios', $this->datos())->assertRedirect('/beneficiarios');
        $this->post('/beneficiarios', $this->datos())->assertSessionHasErrors('dni');
        $b = Beneficiario::firstOrFail();
        $this->get('/beneficiarios')->assertSee('Quispe, Ana')->assertDontSee('12345678');
        $this->put("/beneficiarios/{$b->id}", $this->datos(['nombres' => 'Anita']))->assertRedirect('/beneficiarios');
        $this->assertSame('Anita', $b->fresh()->nombres);
        $this->delete("/beneficiarios/{$b->id}");
        $this->assertModelMissing($b);
    }

    public function test_baja_conserva_el_historial(): void
    {
        $b = $this->persona('22222222');
        $this->actingAs($this->enc)->post('/atenciones', ['dni' => '22222222']);
        $this->delete("/beneficiarios/{$b->id}");
        $this->assertFalse($b->fresh()->activo);
        $this->assertDatabaseCount('atenciones', 1);
    }

    public function test_crud_de_comedores_y_usuarios(): void
    {
        $this->actingAs($this->admin);
        $this->post('/comedores', ['nombre' => 'C', 'distrito' => 'Pilcomayo', 'direccion' => 'z', 'capacidad' => 30, 'activo' => '1'])->assertRedirect('/comedores');
        $c = Comedor::where('nombre', 'C')->firstOrFail();
        $this->put("/comedores/{$c->id}", ['nombre' => 'C2', 'distrito' => 'Pilcomayo', 'direccion' => 'z', 'capacidad' => 31, 'activo' => '1']);
        $this->assertSame('C2', $c->fresh()->nombre);
        $this->delete("/comedores/{$c->id}");
        $this->assertModelMissing($c);
        $this->delete("/comedores/{$this->a->id}");
        $this->assertFalse($this->a->fresh()->activo);

        $this->post('/usuarios', ['name' => 'U', 'email' => 'u@x.test', 'rol' => 'encargada', 'password' => 'Clave12345', 'activo' => '1'])->assertSessionHasErrors('comedor_id');
        $this->post('/usuarios', ['name' => 'U', 'email' => 'u@x.test', 'rol' => 'encargada', 'comedor_id' => $this->b->id, 'password' => 'Clave12345', 'activo' => '1'])->assertRedirect('/usuarios');
        $this->put("/usuarios/{$this->admin->id}", ['name' => 'Adm', 'email' => 'adm@x.test', 'rol' => 'encargada', 'comedor_id' => $this->b->id, 'activo' => '1'])->assertSessionHasErrors('rol');
    }

    // ---------- Reglas del negocio ----------
    public function test_una_racion_por_persona_y_dia(): void
    {
        $this->persona('33333333');
        $this->actingAs($this->enc);
        $this->post('/atenciones', ['dni' => '33333333'])->assertSessionHasNoErrors();
        $this->post('/atenciones', ['dni' => '33333333'])->assertSessionHasErrors('dni');
        $this->assertDatabaseCount('atenciones', 1);
        $this->travel(1)->days();
        $this->post('/atenciones', ['dni' => '33333333'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('atenciones', 2);
    }

    public function test_respeta_la_capacidad_y_el_registro_inactivo(): void
    {
        foreach (['40000001', '40000002', '40000003'] as $d) {
            $this->persona($d);
        }
        $this->persona('40000004', null, false);
        $this->actingAs($this->enc);
        $this->post('/atenciones', ['dni' => '40000004'])->assertSessionHasErrors('dni');
        $this->post('/atenciones', ['dni' => '40000001']);
        $this->post('/atenciones', ['dni' => '40000002']);
        $this->post('/atenciones', ['dni' => '40000003'])->assertSessionHasErrors('dni');
        $this->assertDatabaseCount('atenciones', 2);
    }

    public function test_el_stock_cambia_con_movimientos_y_no_baja_de_cero(): void
    {
        $i = $this->insumo();
        $this->actingAs($this->enc);
        $m = fn ($motivo, $c) => $this->post("/insumos/{$i->id}/movimientos", ['motivo' => $motivo, 'cantidad' => $c, 'fecha' => today()->toDateString()]);
        $m('donacion', 10.5)->assertSessionHasNoErrors();
        $m('consumo', 4.25)->assertSessionHasNoErrors();
        $this->assertSame('6.25', $i->fresh()->stock);
        $m('consumo', 7)->assertSessionHasErrors('cantidad');
        $this->assertSame('6.25', $i->fresh()->stock);
        $this->assertDatabaseCount('movimientos', 2);
        $this->put("/insumos/{$i->id}", ['nombre' => 'Arroz', 'stock_minimo' => 1, 'stock' => 999]);
        $this->assertSame('6.25', $i->fresh()->stock);
        $this->delete("/insumos/{$i->id}")->assertSessionHasErrors('insumo');
    }

    public function test_la_encargada_no_anula_dias_cerrados(): void
    {
        $p = $this->persona('55555555');
        $at = Atencion::create(['comedor_id' => $this->a->id, 'beneficiario_id' => $p->id, 'user_id' => $this->enc->id, 'fecha' => today()->subDay()->toDateString()]);
        $this->actingAs($this->enc)->delete("/atenciones/{$at->id}")->assertForbidden();
        $this->actingAs($this->admin)->delete("/atenciones/{$at->id}")->assertRedirect();
        $this->assertModelMissing($at);
    }

    public function test_reporte_y_csv_sin_datos_personales(): void
    {
        $this->persona('66666666');
        $this->actingAs($this->enc)->post('/atenciones', ['dni' => '66666666']);
        $this->get('/reportes')->assertOk()->assertSee('Raciones por comedor');
        $csv = $this->get('/reportes/descargar')->assertOk()->streamedContent();
        $this->assertStringContainsString('A;"El Tambo";1;1;1;1.0', $csv);
        $this->assertStringNotContainsString('66666666', $csv);
        $this->assertStringNotContainsString('P66666666', $csv);
    }

    // ---------- Seguridad ----------
    public function test_el_texto_con_codigo_se_muestra_como_texto(): void
    {
        $this->actingAs($this->enc)->post('/beneficiarios', $this->datos(['nombres' => '<script>alert(1)</script>']));
        $this->get('/beneficiarios')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_la_busqueda_no_permite_inyeccion_sql(): void
    {
        $this->persona('77777777');
        $this->actingAs($this->enc)->get('/beneficiarios?buscar='.urlencode("' OR 1=1 --"))->assertOk()->assertDontSee('P77777777');
        $this->get('/beneficiarios?buscar=%25')->assertOk()->assertDontSee('P77777777');
    }

    public function test_cabeceras_de_seguridad(): void
    {
        $this->get('/ingresar')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Security-Policy');
    }
}
