<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\Validator as v;

final class ReservasHospedajeValidator
{
    private function reglas(): array
    {
        return [
            'id_usuario' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'El identificador del usuario debe ser un entero positivo.'
            ],

            'id_habitacion' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'El identificador de la habitación debe ser un entero positivo.'
            ],

            'fecha_entrada' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->regex('/^\d{4}-\d{2}-\d{2}$/'),
                'mensaje' => 'La fecha de entrada debe tener el formato YYYY-MM-DD.'
            ],

            'fecha_salida' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->regex('/^\d{4}-\d{2}-\d{2}$/'),
                'mensaje' => 'La fecha de salida debe tener el formato YYYY-MM-DD.'
            ],

            'cantidad_personas' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'La cantidad de personas debe ser un entero mayor que cero.'
            ],

            'precio_total' => [
                'regla' => v::numericVal()->min(0),
                'mensaje' => 'El precio total debe ser un número igual o mayor que cero.'
            ],

            'observaciones' => [
                'regla' => v::stringType(),
                'mensaje' => 'Las observaciones deben ser un texto válido.'
            ]
        ];
    }

    public function validate(array $data, bool $partial = false): array
    {
        $errores = [];

        $obligatorios = [
            'id_usuario',
            'id_habitacion',
            'fecha_entrada',
            'fecha_salida',
            'cantidad_personas',
            'precio_total'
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

            if (
                !in_array($campo, $obligatorios, true)
                && (!array_key_exists($campo, $data) || $valor === null)
            ) {
                continue;
            }

            if (!$config['regla']->validate($valor)) {
                $errores[$campo] = $config['mensaje'];
            }
        }

        foreach (['fecha_entrada', 'fecha_salida'] as $campo) {

            if (
                !isset($data[$campo])
                || isset($errores[$campo])
            ) {
                continue;
            }

            $fecha = \DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $data[$campo]
            );

            if (!$fecha || $fecha->format('Y-m-d') !== $data[$campo]) {
                $errores[$campo] = 'La fecha indicada no es válida.';
            }
        }

        if (
            !$partial
            && isset($data['fecha_entrada'])
            && !isset($errores['fecha_entrada'])
        ) {
            $hoy = new \DateTimeImmutable('today');

            $entrada = \DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $data['fecha_entrada']
            );

            if ($entrada < $hoy) {
                $errores['fecha_entrada'] =
                    'La fecha de entrada no puede ser anterior al día actual.';
            }
        }

        if (
            isset($data['fecha_entrada'], $data['fecha_salida'])
            && !isset($errores['fecha_entrada'])
            && !isset($errores['fecha_salida'])
        ) {
            $entrada = \DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $data['fecha_entrada']
            );

            $salida = \DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $data['fecha_salida']
            );

            if ($salida <= $entrada) {
                $errores['fecha_salida'] =
                    'La fecha de salida debe ser posterior a la fecha de entrada.';
            }
        }

        return $errores;
    }
}
