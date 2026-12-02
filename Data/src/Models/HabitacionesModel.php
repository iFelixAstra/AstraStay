<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HabitacionesModel extends Model
{
    protected $table = 'habitaciones';

    protected $primaryKey = 'id_habitacion';

    public $timestamps = false;

    protected $fillable = [
        'id_hospedaje',
        'numero',
        'tipo',
        'descripcion',
        'capacidad',
        'precio_noche',
        'estado',
    ];

    protected $casts = [
        'id_habitacion' => 'integer',
        'id_hospedaje' => 'integer',
        'capacidad' => 'integer',
        'precio_noche' => 'decimal:2',
    ];
}