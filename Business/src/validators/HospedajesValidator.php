<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\Validator as v;

final class HospedajesValidator
{
    private function reglas(): array
    {
        return [
            'nombre' => [
                'regla' => v::stringType()->notBlank()->length(1, 150),
                'mensaje' => 'El nombre es obligatorio y debe tener como máximo 150 caracteres.'
            ],

            'descripcion' => [
                'regla' => v::stringType(),
                'mensaje' => 'La descripción debe ser un texto válido.'
            ],

            'tipo' => [
                'regla' => v::stringType()->notBlank()->length(1, 50),
                'mensaje' => 'El tipo es obligatorio y debe tener como máximo 50 caracteres.'
            ],

            'direccion' => [
                'regla' => v::stringType()->notBlank()->length(1, 255),
                'mensaje' => 'La dirección es obligatoria y debe tener como máximo 255 caracteres.'
            ],

            'provincia' => [
                'regla' => v::stringType()->notBlank()->length(1, 80),
                'mensaje' => 'La provincia es obligatoria y debe tener como máximo 80 caracteres.'
            ],

            'canton' => [
                'regla' => v::stringType()->length(null, 80),
                'mensaje' => 'El cantón debe tener como máximo 80 caracteres.'
            ],

            'capacidad_maxima' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'La capacidad máxima debe ser un entero mayor que cero.'
            ],

            'telefono' => [
                'regla' => v::stringType()->length(null, 25),
                'mensaje' => 'El teléfono debe tener como máximo 25 caracteres.'
            ],

            'correo' => [
                'regla' => v::email()->length(null, 150),
                'mensaje' => 'El correo electrónico no tiene un formato válido o supera los 150 caracteres.'
            ],

            'precio_referencia' => [
                'regla' => v::numericVal()
                    ->min(0)
                    ->max(99999999.99),
                'mensaje' => 'El precio debe estar entre 0 y 99 999 999.99.'
            ],

            'estado' => [
                'regla' => v::in(['activo', 'inactivo']),
                'mensaje' => 'El estado debe ser activo o inactivo.'
            ]
        ];
    }

    public function validate(array $data, bool $partial = false): array
    {
        $errores = [];

        $obligatorios = [
            'nombre',
            'tipo',
            'direccion',
            'provincia',
            'capacidad_maxima'
        ];

        foreach ($this->reglas() as $campo => $config) {

            if ($partial && !array_key_exists($campo, $data)) {
                continue;
            }

            if (!$partial && in_array($campo, $obligatorios, true)
                && !array_key_exists($campo, $data)) {
                $errores[$campo] = $config['mensaje'];
                continue;
            }

            if (!array_key_exists($campo, $data)) {
                continue;
            }

            $valor = $data[$campo];

            if (
                !in_array($campo, $obligatorios, true)
                && $valor === null
            ) {
                continue;
            }

            if ($campo === 'correo' && $valor === '') {
                continue;
            }

            if (!$config['regla']->validate($valor)) {
                $errores[$campo] = $config['mensaje'];
            }
        }

        return $errores;
    }
}
