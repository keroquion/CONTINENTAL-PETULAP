<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una ración entregada a una persona en un día. */
class Atencion extends Model
{
    use DeComedor;

    protected $table = 'atenciones';

    protected $fillable = ['comedor_id', 'beneficiario_id', 'user_id', 'fecha'];

    protected $casts = ['fecha' => 'date:Y-m-d'];

    public function beneficiario(): BelongsTo
    {
        return $this->belongsTo(Beneficiario::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
