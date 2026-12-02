<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\HabitacionesValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HabitacionesValidatorTest extends TestCase
{
    private HabitacionesValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new HabitacionesValidator();
    }

    public function testAcceptsValidRoom(): void
    {
        self::assertSame([], $this->validator->validate($this->validRoom()));
    }

    public function testAcceptsValidPartialUpdate(): void
    {
        self::assertSame(
            [],
            $this->validator->validate(['precio_noche' => 30000], true)
        );
    }

    public function testAcceptsRoomWithoutOptionalFields(): void
    {
        $data = $this->validRoom();

        unset($data['descripcion'], $data['estado']);

        self::assertSame([], $this->validator->validate($data));
    }

    public function testAcceptsNullDescription(): void
    {
        $data = $this->validRoom();
        $data['descripcion'] = null;

        self::assertSame([], $this->validator->validate($data));
    }

    public function testAcceptsZeroPrice(): void
    {
        $data = $this->validRoom();
        $data['precio_noche'] = 0;

        self::assertSame([], $this->validator->validate($data));
    }

    #[DataProvider('invalidRoomProvider')]
    public function testRejectsInvalidRoomData(string $field, mixed $value): void
    {
        $data = $this->validRoom();
        $data[$field] = $value;

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey($field, $errors);
    }

    public static function invalidRoomProvider(): array
    {
        return [
            'hospedaje cero' => ['id_hospedaje', 0],
            'hospedaje no entero' => ['id_hospedaje', 'abc'],
            'número vacío' => ['numero', ''],
            'número demasiado largo' => ['numero', str_repeat('a', 31)],
            'tipo vacío' => ['tipo', ''],
            'tipo demasiado largo' => ['tipo', str_repeat('a', 51)],
            'descripción demasiado larga' => ['descripcion', str_repeat('a', 501)],
            'capacidad cero' => ['capacidad', 0],
            'capacidad negativa' => ['capacidad', -1],
            'capacidad no entera' => ['capacidad', 'abc'],
            'precio negativo' => ['precio_noche', -1],
            'precio no numérico' => ['precio_noche', 'abc'],
            'estado inválido' => ['estado', 'activo'],
        ];
    }

    private function validRoom(): array
    {
        return [
            'id_hospedaje' => 1,
            'numero' => '101',
            'tipo' => 'Doble',
            'descripcion' => 'Habitación con dos camas.',
            'capacidad' => 2,
            'precio_noche' => 25000,
            'estado' => 'disponible',
        ];
    }
}
