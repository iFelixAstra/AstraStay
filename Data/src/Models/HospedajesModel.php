<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HospedajesModel extends Model
{
    protected $table = 'hospedajes';

    protected $primaryKey = 'id_hospedaje';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
        'tipo',
        'direccion',
        'provincia',
        'canton',
        'capacidad_maxima',
        'telefono',
        'correo',
        'precio_referencia',
        'estado',
    ];

    protected $casts = [
        'id_hospedaje' => 'integer',
        'capacidad_maxima' => 'integer',
        'precio_referencia' => 'decimal:2',
    ];
}