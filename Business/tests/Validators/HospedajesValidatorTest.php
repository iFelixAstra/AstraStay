<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\HospedajesValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HospedajesValidatorTest extends TestCase
{
    private HospedajesValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new HospedajesValidator();
    }

    public function testAcceptsValidAccommodation(): void
    {
        self::assertSame([], $this->validator->validate($this->validAccommodation()));
    }

    public function testAcceptsValidPartialUpdate(): void
    {
        self::assertSame(
            [],
            $this->validator->validate(['nombre' => 'Hotel actualizado'], true)
        );
    }

    public function testAcceptsAccommodationWithoutOptionalFields(): void
    {
        $data = $this->validAccommodation();

        unset(
            $data['descripcion'],
            $data['canton'],
            $data['telefono'],
            $data['correo'],
            $data['precio_referencia'],
            $data['estado']
        );

        self::assertSame([], $this->validator->validate($data));
    }

    public function testAcceptsEmptyOrNullOptionalEmail(): void
    {
        $data = $this->validAccommodation();
        $data['correo'] = '';

        self::assertSame([], $this->validator->validate($data));

        $data['correo'] = null;

        self::assertSame([], $this->validator->validate($data));
    }

    public function testRejectsMissingRequiredFields(): void
    {
        $errors = $this->validator->validate([]);

        foreach ([
            'nombre',
            'tipo',
            'direccion',
            'provincia',
            'capacidad_maxima'
        ] as $field) {
            self::assertArrayHasKey($field, $errors);
        }
    }

    #[DataProvider('invalidAccommodationProvider')]
    public function testRejectsInvalidAccommodationData(string $field, mixed $value): void
    {
        $data = $this->validAccommodation();
        $data[$field] = $value;

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey($field, $errors);
    }

    public static function invalidAccommodationProvider(): array
    {
        return [
            'nombre vacío' => ['nombre', ''],
            'nombre demasiado largo' => ['nombre', str_repeat('a', 151)],
            'descripción no válida' => ['descripcion', 123],
            'tipo vacío' => ['tipo', ''],
            'tipo demasiado largo' => ['tipo', str_repeat('a', 51)],
            'dirección vacía' => ['direccion', ''],
            'dirección demasiado larga' => ['direccion', str_repeat('a', 256)],
            'provincia vacía' => ['provincia', ''],
            'provincia demasiado larga' => ['provincia', str_repeat('a', 81)],
            'cantón demasiado largo' => ['canton', str_repeat('a', 81)],
            'capacidad cero' => ['capacidad_maxima', 0],
            'capacidad negativa' => ['capacidad_maxima', -1],
            'capacidad no entera' => ['capacidad_maxima', 'abc'],
            'teléfono demasiado largo' => ['telefono', str_repeat('1', 26)],
            'correo inválido' => ['correo', 'correo-invalido'],
            'correo demasiado largo' => ['correo', str_repeat('a', 140) . '@example.com'],
            'precio negativo' => ['precio_referencia', -1],
            'precio demasiado alto' => ['precio_referencia', 100000000],
            'precio no numérico' => ['precio_referencia', 'abc'],
            'estado inválido' => ['estado', 'pendiente'],
        ];
    }

    private function validAccommodation(): array
    {
        return [
            'nombre' => 'Hotel Paraíso',
            'descripcion' => 'Hospedaje cerca de la playa.',
            'tipo' => 'Hotel',
            'direccion' => 'Puerto Viejo, Limón',
            'provincia' => 'Limón',
            'canton' => 'Talamanca',
            'capacidad_maxima' => 30,
            'telefono' => '88888888',
            'correo' => 'hotel@example.com',
            'precio_referencia' => 25000,
            'estado' => 'activo',
        ];
    }
}
