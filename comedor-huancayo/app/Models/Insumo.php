<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Insumo extends Model
{
    use DeComedor;

    const UNIDADES = ['kg' => 'Kilogramos (kg)', 'L' => 'Litros (L)', 'unidad' => 'Unidades'];

    // «stock» no se puede escribir desde un formulario: solo cambia con un movimiento
    protected $fillable = ['comedor_id', 'nombre', 'unidad', 'stock_minimo'];

    protected $casts = ['stock' => 'decimal:2', 'stock_minimo' => 'decimal:2'];

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }

    public function getBajoAttribute(): bool
    {
        return (float) $this->stock < (float) $this->stock_minimo;
    }
}
