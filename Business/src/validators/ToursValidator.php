<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\Validator as v;

final class ToursValidator
{
    private function reglas(): array
    {
        return [
            'id_hospedaje' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'El identificador del hospedaje debe ser un entero positivo.',
                'obligatorio' => true
            ],

            'nombre' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(null, 120),
                'mensaje' => 'El nombre del tour es obligatorio y debe tener máximo 120 caracteres.',
                'obligatorio' => true
            ],

            'descripcion' => [
                'regla' => v::stringType()
                    ->length(null, 1000),
                'mensaje' => 'La descripción debe tener máximo 1000 caracteres.',
                'obligatorio' => false
            ],

            'ubicacion' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(null, 150),
                'mensaje' => 'La ubicación es obligatoria y debe tener máximo 150 caracteres.',
                'obligatorio' => true
            ],

            'duracion_minutos' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'La duración debe ser un entero mayor que cero.',
                'obligatorio' => true
            ],

            'precio_persona' => [
                'regla' => v::numericVal()->min(0),
                'mensaje' => 'El precio por persona debe ser un número igual o mayor que cero.',
                'obligatorio' => true
            ],

            'edad_minima' => [
                'regla' => v::intType()->min(0),
                'mensaje' => 'La edad mínima debe ser un entero igual o mayor que cero.',
                'obligatorio' => false
            ],

            'estado' => [
                'regla' => v::stringType()
                    ->in(['activo', 'inactivo']),
                'mensaje' => 'El estado debe ser activo o inactivo.',
                'obligatorio' => false
            ]
        ];
    }

    public function validate(array $data, bool $partial = false): array
    {
        $errores = [];

        foreach ($this->reglas() as $campo => $config) {

            if ($partial && !array_key_exists($campo, $data)) {
                continue;
            }

            if (
                !$config['obligatorio']
                && !array_key_exists($campo, $data)
            ) {
                continue;
            }

            $valor = $data[$campo] ?? null;

            if ($campo === 'descripcion' && $valor === null) {
                continue;
            }

            if (!$config['regla']->validate($valor)) {
                $errores[$campo] = $config['mensaje'];
            }
        }

        return $errores;
    }
}
