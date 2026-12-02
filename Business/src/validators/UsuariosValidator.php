<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\Validator as v;

final class UsuariosValidator
{
    private function reglas(): array
    {
        return [
            'nombre' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(null, 100),
                'mensaje' => 'El nombre es obligatorio y debe tener máximo 100 caracteres.',
                'obligatorio' => true
            ],

            'apellidos' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(null, 150),
                'mensaje' => 'Los apellidos son obligatorios y deben tener máximo 150 caracteres.',
                'obligatorio' => true
            ],

            'correo' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->email()
                    ->length(null, 120),
                'mensaje' => 'El correo electrónico es obligatorio y debe tener un formato válido.',
                'obligatorio' => true
            ],

            'password' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(8, 255),
                'mensaje' => 'La contraseña es obligatoria y debe tener al menos 8 caracteres.',
                'obligatorio' => true
            ],

            'telefono' => [
                'regla' => v::stringType()
                    ->length(null, 20),
                'mensaje' => 'El teléfono debe tener máximo 20 caracteres.',
                'obligatorio' => false
            ],

            'rol' => [
                'regla' => v::stringType()
                    ->in(['cliente', 'administrador']),
                'mensaje' => 'El rol debe ser cliente o administrador.',
                'obligatorio' => false
            ],

            'estado' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(null, 30),
                'mensaje' => 'El estado debe ser un texto válido de máximo 30 caracteres.',
                'obligatorio' => false
            ]
        ];
    }

    public function validate(array $data, bool $partial = false): array
    {
        $errores = [];

        foreach ($this->reglas() as $campo => $config) {

            // En actualizaciones solo validar los campos enviados.
            if ($partial && !array_key_exists($campo, $data)) {
                continue;
            }

            // Los campos opcionales pueden omitirse.
            if (
                !$config['obligatorio']
                && !array_key_exists($campo, $data)
            ) {
                continue;
            }

            $valor = $data[$campo] ?? null;

            // Permitir teléfono nulo o vacío.
            if (
                $campo === 'telefono'
                && ($valor === null || $valor === '')
            ) {
                continue;
            }

            // En actualización, una contraseña vacía significa no cambiarla.
            if (
                $partial
                && $campo === 'password'
                && $valor === ''
            ) {
                continue;
            }

            if (!$config['regla']->validate($valor)) {
                $errores[$campo] = $config['mensaje'];
            }
        }

        return $errores;
    }
}
