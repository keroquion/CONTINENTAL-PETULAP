<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Movimiento extends Model
{
    const ENTRADAS = ['programa' => 'Programa de alimentos', 'donacion' => 'Donación', 'compra' => 'Compra'];

    const SALIDAS = ['consumo' => 'Consumo en cocina', 'merma' => 'Merma o vencimiento'];

    protected $fillable = ['insumo_id', 'user_id', 'tipo', 'motivo', 'cantidad', 'detalle', 'fecha'];

    protected $casts = ['fecha' => 'date', 'cantidad' => 'decimal:2'];

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Insumo::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getMotivoTextoAttribute(): string
    {
        return (self::ENTRADAS + self::SALIDAS)[$this->motivo];
    }
}
