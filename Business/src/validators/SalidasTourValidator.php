<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\Validator as v;

final class SalidasTourValidator
{
    private function reglas(): array
    {
        return [
            'id_tour' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'El identificador del tour debe ser un entero positivo.',
                'obligatorio' => true
            ],

            'fecha_hora_inicio' => [
                'regla' => v::stringType()->notBlank(),
                'mensaje' => 'La fecha y hora de inicio deben tener un formato válido.',
                'obligatorio' => true
            ],

            'fecha_hora_fin' => [
                'regla' => v::stringType()->notBlank(),
                'mensaje' => 'La fecha y hora de finalización deben tener un formato válido.',
                'obligatorio' => true
            ],

            'cupo_total' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'El cupo total debe ser un entero mayor que cero.',
                'obligatorio' => true
            ],

            'estado' => [
                'regla' => v::stringType()->in([
                    'programada',
                    'cancelada',
                    'finalizada'
                ]),
                'mensaje' => 'El estado debe ser programada, cancelada o finalizada.',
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

            if (!$config['regla']->validate($valor)) {
                $errores[$campo] = $config['mensaje'];
                continue;
            }

            if (
                in_array($campo, [
                    'fecha_hora_inicio',
                    'fecha_hora_fin'
                ], true)
                && !$this->fechaValida($valor)
            ) {
                $errores[$campo] = $config['mensaje'];
            }
        }

        // No permitir programar salidas en el pasado al crear
        // ni modificar la fecha de inicio a una fecha pasada.
        if (
            isset($data['fecha_hora_inicio'])
            && !isset($errores['fecha_hora_inicio'])
        ) {
            $ahora = new \DateTimeImmutable('now');
            $inicio = new \DateTimeImmutable(
                $data['fecha_hora_inicio']
            );

            if ($inicio < $ahora) {
                $errores['fecha_hora_inicio'] =
                    'La fecha y hora de inicio no pueden ser anteriores al momento actual.';
            }
        }

        // Comparar inicio y finalización cuando ambas están disponibles.
        if (
            isset($data['fecha_hora_inicio'], $data['fecha_hora_fin'])
            && !isset($errores['fecha_hora_inicio'])
            && !isset($errores['fecha_hora_fin'])
        ) {
            $inicio = new \DateTimeImmutable(
                $data['fecha_hora_inicio']
            );

            $fin = new \DateTimeImmutable(
                $data['fecha_hora_fin']
            );

            if ($fin <= $inicio) {
                $errores['fecha_hora_fin'] =
                    'La fecha y hora de finalización debe ser posterior al inicio.';
            }
        }

        return $errores;
    }

    private function fechaValida(mixed $valor): bool
    {
        if (!is_string($valor) || trim($valor) === '') {
            return false;
        }

        try {
            new \DateTimeImmutable($valor);
            return true;
        } catch (\Exception) {
            return false;
        }
    }
}
