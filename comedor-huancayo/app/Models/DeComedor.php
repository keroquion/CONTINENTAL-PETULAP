<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
