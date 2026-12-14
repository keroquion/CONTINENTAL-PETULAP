<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comedores', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 120)->unique();
            $t->string('distrito', 60)->index();
            $t->string('direccion', 160);
            $t->string('telefono', 15)->nullable();
            $t->unsignedSmallInteger('capacidad')->comment('Raciones que puede servir por día');
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comedor_id')->nullable()->constrained('comedores')->restrictOnDelete();
            $t->string('name', 120);
            $t->string('email', 120)->unique();
            $t->string('password');
            $t->enum('rol', ['admin', 'encargada'])->default('encargada');
            $t->boolean('activo')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('beneficiarios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comedor_id')->constrained('comedores')->restrictOnDelete();
            $t->char('dni', 8)->unique();
            $t->string('nombres', 80);
            $t->string('apellidos', 80);
            $t->date('fecha_nacimiento');
            $t->enum('condicion', ['general', 'nino', 'gestante', 'adulto_mayor', 'discapacidad'])->default('general');
            $t->dateTime('consentimiento_en')->comment('Cuándo aceptó el uso de sus datos (Ley 29733)');
            $t->boolean('activo')->default(true);
            $t->timestamps();
            $t->index(['comedor_id', 'apellidos']);
        });

        Schema::create('insumos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comedor_id')->constrained('comedores')->restrictOnDelete();
            $t->string('nombre', 80);
            $t->enum('unidad', ['kg', 'L', 'unidad']);
            $t->decimal('stock', 10, 2)->default(0);
            $t->decimal('stock_minimo', 10, 2)->default(0);
            $t->timestamps();
            $t->unique(['comedor_id', 'nombre']);
        });

        Schema::create('movimientos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('insumo_id')->constrained('insumos')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->enum('tipo', ['entrada', 'salida']);
            $t->enum('motivo', ['programa', 'donacion', 'compra', 'consumo', 'merma']);
            $t->decimal('cantidad', 10, 2);
            $t->string('detalle', 160)->nullable()->comment('Quién donó, número de guía, etc.');
            $t->date('fecha')->index();
            $t->timestamps();
        });

        Schema::create('atenciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comedor_id')->constrained('comedores')->restrictOnDelete();
            $t->foreignId('beneficiario_id')->constrained('beneficiarios')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->date('fecha');
            $t->timestamps();
            // La base de datos impide dos raciones para la misma persona el mismo día
            $t->unique(['beneficiario_id', 'fecha']);
            $t->index(['comedor_id', 'fecha']);
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        foreach (['sessions', 'atenciones', 'movimientos', 'insumos', 'beneficiarios', 'users', 'comedores'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
