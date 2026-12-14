<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comedor extends Model
{
    protected $table = 'comedores';

    protected $fillable = ['nombre', 'distrito', 'direccion', 'telefono', 'capacidad', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function beneficiarios(): HasMany
    {
        return $this->hasMany(Beneficiario::class);
    }

    public function insumos(): HasMany
    {
        return $this->hasMany(Insumo::class);
    }

    public function atenciones(): HasMany
    {
        return $this->hasMany(Atencion::class);
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeVisiblesPara(Builder $q, User $u): void
    {
        if (! $u->esAdmin()) {
            $q->whereKey($u->comedor_id);
        }
    }
}
