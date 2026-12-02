<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservasHospedajeModel extends Model
{
    protected $table = 'reservas_hospedaje';

    protected $primaryKey = 'id_reserva_hospedaje';

    public $timestamps = true;

    protected $fillable = [
        'id_usuario',
        'id_habitacion',
        'fecha_entrada',
        'fecha_salida',
        'cantidad_personas',
        'precio_total',
        'observaciones',
    ];

    protected $casts = [
        'id_reserva_hospedaje' => 'integer',
        'id_usuario' => 'integer',
        'id_habitacion' => 'integer',
        'fecha_entrada' => 'date',
        'fecha_salida' => 'date',
        'cantidad_personas' => 'integer',
        'precio_total' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
