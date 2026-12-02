<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToursModel extends Model
{
    protected $table = 'tours';

    protected $primaryKey = 'id_tour';

    public $timestamps = true;

    protected $fillable = [
        'id_hospedaje',
        'nombre',
        'descripcion',
        'ubicacion',
        'duracion_minutos',
        'precio_persona',
        'edad_minima',
        'estado',
    ];

    protected $casts = [
        'id_tour' => 'integer',
        'id_hospedaje' => 'integer',
        'duracion_minutos' => 'integer',
        'precio_persona' => 'decimal:2',
        'edad_minima' => 'integer',
    ];

    public function hospedaje(): BelongsTo
    {
        return $this->belongsTo(
            HospedajesModel::class,
            'id_hospedaje',
            'id_hospedaje'
        );
    }
}
