<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Beneficiario extends Model
{
    use DeComedor;

    const CONDICIONES = [
        'general' => 'General',
        'nino' => 'Niña o niño',
        'gestante' => 'Gestante',
        'adulto_mayor' => 'Adulto mayor',
        'discapacidad' => 'Persona con discapacidad',
    ];

    protected $fillable = ['comedor_id', 'dni', 'nombres', 'apellidos', 'fecha_nacimiento', 'condicion', 'consentimiento_en', 'activo'];

    protected $casts = ['fecha_nacimiento' => 'date', 'consentimiento_en' => 'datetime', 'activo' => 'boolean'];

    public function atenciones(): HasMany
    {
        return $this->hasMany(Atencion::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        return "{$this->apellidos}, {$this->nombres}";
    }

    /** En las listas solo se muestran los 3 últimos números del DNI. */
    public function getDniOcultoAttribute(): string
    {
        return '•••••'.substr($this->dni, -3);
    }
}
