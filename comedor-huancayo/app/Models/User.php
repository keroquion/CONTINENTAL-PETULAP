<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use DeComedor;

    const ROLES = ['admin' => 'Administración', 'encargada' => 'Encargada de comedor'];

    protected $fillable = ['name', 'email', 'password', 'rol', 'comedor_id', 'activo'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'activo' => 'boolean'];

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }
}
