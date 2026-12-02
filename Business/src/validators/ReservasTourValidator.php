<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\Validator as v;

final class ReservasTourValidator
{
    private function reglas(): array
    {
        return [
            'id_reserva_hospedaje' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'El identificador de la reserva de hospedaje debe ser un entero positivo.'
            ],

            'id_salida' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'El identificador de la salida debe ser un entero positivo.'
            ],

            'cantidad_personas' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'La cantidad de personas debe ser un entero mayor que cero.'
            ]
        ];
    }

    public function validate(array $data, bool $partial = false): array
    {
        $errores = [];

        $obligatorios = [
            'id_reserva_hospedaje',
            'id_salida',
            'cantidad_personas'
        ];

        foreach ($this->reglas() as $campo => $config) {

            if ($partial && !array_key_exists($campo, $data)) {
                continue;
            }

            $valor = $data[$campo] ?? null;

            if (
                !$partial
                && in_array($campo, $obligatorios, true)
                && $valor === null
            ) {
                $errores[$campo] = $config['mensaje'];
                continue;
            }

            if ($valor === null) {
                continue;
            }

            if (!$config['regla']->validate($valor)) {
                $errores[$campo] = $config['mensaje'];
            }
        }

        return $errores;
    }
}
