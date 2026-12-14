<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lo que pertenece a un comedor: la encargada solo ve lo del suyo. */
trait DeComedor
{
    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function scopeVisiblesPara(Builder $q, User $u): void
    {
        if (! $u->esAdmin()) {
            $q->where($this->getTable().'.comedor_id', $u->comedor_id);
        }
    }
}
