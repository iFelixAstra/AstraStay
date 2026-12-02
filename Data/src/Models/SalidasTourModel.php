<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalidasTourModel extends Model
{
    protected $table = 'salidas_tour';

    protected $primaryKey = 'id_salida';

    public $timestamps = false;

    protected $fillable = [
        'id_tour',
        'fecha_hora_inicio',
        'fecha_hora_fin',
        'cupo_total',
        'estado',
    ];

    protected $casts = [
        'id_salida' => 'integer',
        'id_tour' => 'integer',
        'fecha_hora_inicio' => 'datetime',
        'fecha_hora_fin' => 'datetime',
        'cupo_total' => 'integer',
    ];
}