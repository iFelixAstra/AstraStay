<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsuariosModel extends Model
{
    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'apellidos',
        'correo',
        'telefono',
        'password_hash',
        'rol',
        'estado',
    ];

    protected $casts = [
        'id_usuario' => 'integer',
    ];
}