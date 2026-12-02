<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservasTourModel extends Model
{
    protected $table = 'reservas_tour';

    protected $primaryKey = 'id_reserva_tour';

    public $timestamps = false;

    protected $fillable = [
        'id_reserva_hospedaje',
        'id_salida',
        'cantidad_personas',
        'precio_total',
        'estado',
    ];

    protected $casts = [
        'id_reserva_tour' => 'integer',
        'id_reserva_hospedaje' => 'integer',
        'id_salida' => 'integer',
        'cantidad_personas' => 'integer',
        'precio_total' => 'decimal:2',
    ];
}