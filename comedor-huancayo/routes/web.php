<?php

use App\Http\Controllers\AtencionController;
use App\Http\Controllers\BeneficiarioController;
use App\Http\Controllers\ComedorController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\IngresoController;
use App\Http\Controllers\InsumoController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('ingresar', [IngresoController::class, 'create'])->name('login');
    Route::post('ingresar', [IngresoController::class, 'store'])->middleware('throttle:ingreso');
});

Route::middleware(['auth', 'activa'])->group(function () {
    Route::post('salir', [IngresoController::class, 'destroy'])->name('salir');
    Route::get('/', PanelController::class)->name('panel');

    Route::get('cuenta', [CuentaController::class, 'edit'])->name('cuenta.edit');
    Route::put('cuenta', [CuentaController::class, 'update'])->name('cuenta.update');

    Route::resource('comedores', ComedorController::class)->parameters(['comedores' => 'comedor'])
        ->only('index');
    Route::resource('comedores', ComedorController::class)->parameters(['comedores' => 'comedor'])
        ->except(['index', 'show'])->middleware('can:administrar');
    Route::resource('usuarios', UsuarioController::class)->parameters(['usuarios' => 'usuario'])
        ->except('show')->middleware('can:administrar');

    Route::resource('beneficiarios', BeneficiarioController::class)->parameters(['beneficiarios' => 'beneficiario'])->except('show');
    Route::resource('insumos', InsumoController::class)->parameters(['insumos' => 'insumo']);
    Route::post('insumos/{insumo}/movimientos', [InsumoController::class, 'mover'])->name('insumos.mover');

    Route::get('atenciones', [AtencionController::class, 'index'])->name('atenciones.index');
    Route::post('atenciones', [AtencionController::class, 'store'])->name('atenciones.store');
    Route::delete('atenciones/{atencion}', [AtencionController::class, 'destroy'])->name('atenciones.destroy');

    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::get('reportes/descargar', [ReporteController::class, 'descargar'])->name('reportes.descargar');
});
