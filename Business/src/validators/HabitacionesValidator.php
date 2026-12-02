<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\Validator as v;

final class HabitacionesValidator {

    private function reglas(): array {
        return [
            'id_hospedaje' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'Debe indicar un identificador de hospedaje entero y positivo.',
                'obligatorio' => true
            ],
            'numero' => [
                'regla' => v::stringType()->notBlank()->length(null, 30),
                'mensaje' => 'El número de habitación es obligatorio y debe tener máximo 30 caracteres.',
                'obligatorio' => true
            ],
            'tipo' => [
                'regla' => v::stringType()->notBlank()->length(null, 50),
                'mensaje' => 'El tipo de habitación es obligatorio y debe tener máximo 50 caracteres.',
                'obligatorio' => true
            ],
            'descripcion' => [
                'regla' => v::stringType()->length(null, 500),
                'mensaje' => 'La descripción debe tener máximo 500 caracteres.',
                'obligatorio' => false
            ],
            'capacidad' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'La capacidad debe ser un entero mayor que cero.',
                'obligatorio' => true
            ],
            'precio_noche' => [
                'regla' => v::numericVal()->min(0),
                'mensaje' => 'El precio por noche debe ser numérico y mayor o igual a cero.',
                'obligatorio' => true
            ],
            'estado' => [
                'regla' => v::stringType()->in(['disponible', 'mantenimiento']),
                'mensaje' => 'El estado debe ser disponible o mantenimiento.',
                'obligatorio' => false
            ]
        ];
    }

    public function validate(array $data, bool $partial = false): array {
        $errores = [];

        foreach ($this->reglas() as $campo => $config) {

            if ($partial && !array_key_exists($campo, $data)) {
                continue;
            }

            $valor = $data[$campo] ?? null;

            if (!$config['obligatorio'] && !array_key_exists($campo, $data)) {
                continue;
            }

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
